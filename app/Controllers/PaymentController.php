<?php

namespace App\Controllers;

use App\Models\BookingModel;
use App\Models\PaymentLogModel;
use App\Models\PaymentModel;
use App\Services\BookingService;
use App\Services\PaymentService;

class PaymentController extends BaseController
{
    /**
     * Customer creates a payment transaction (PRD FR-037)
     */
    public function store()
    {
        $bookingId = (int) $this->request->getPost('booking_id');
        $method    = (string) $this->request->getPost('payment_method');

        $booking = (new BookingModel())->find($bookingId);
        if (! $booking || ((int) $booking['user_id'] !== $this->currentUserId() && ! $this->isSuperAdmin())) {
            return redirect()->back()->with('error', 'Booking tidak ditemukan.');
        }

        // Optional proof upload for manual transfer
        $proofPath = null;
        $file = $this->request->getFile('proof_file');
        if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $file->isValid() || ! in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true)) {
                return redirect()->back()->with('error', 'Bukti transfer harus berformat JPG, PNG, WEBP, atau PDF.');
            }
            $dir = FCPATH . 'uploads/proofs';
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $rand = $file->getRandomName();
            $file->move($dir, $rand);
            $proofPath = 'uploads/proofs/' . $rand;
        }

        try {
            $payment = (new PaymentService())->createPayment($bookingId, $method, $proofPath);
            return redirect()->to('/customer/bookings/' . $booking['booking_code'])
                ->with('success', "Transaksi pembayaran {$payment['payment_reference']} berhasil dibuat via {$method}.");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Payment Gateway Sandbox Simulator for Customer Demo (triggers real signed webhook logic)
     */
    public function simulateGatewayCallback()
    {
        $paymentId = (int) $this->request->getPost('payment_id');
        $status    = (string) ($this->request->getPost('status') ?: 'Paid');

        $payment = (new PaymentModel())->find($paymentId);
        if (! $payment) {
            return redirect()->back()->with('error', 'Data pembayaran tidak ditemukan.');
        }

        $booking = (new BookingModel())->find($payment['booking_id']);
        $isOwner = $booking && (int) $booking['user_id'] === $this->currentUserId();
        if (! $isOwner && ! $this->isSuperAdmin() && ! $this->isOrganizer()) {
            return redirect()->back()->with('error', 'Akses ditolak.');
        }

        $service = new PaymentService();
        $payload = json_encode([
            'gateway_event_id'  => 'GW-SIM-' . strtoupper(bin2hex(random_bytes(5))),
            'payment_reference' => $payment['payment_reference'],
            'status'            => $status,
            'amount'            => (float) $payment['amount'],
            'paid_at'           => date('Y-m-d H:i:s'),
        ]);
        $signature = $service->generateSignature($payload);

        $result = $service->handleWebhook($payload, $signature);

        if ($result['ok']) {
            return redirect()->to('/customer/bookings/' . $booking['booking_code'])
                ->with('success', $status === 'Paid'
                    ? 'Pembayaran terverifikasi via Payment Gateway! E-Ticket & QR Code Anda telah diterbitkan.'
                    : "Status pembayaran diperbarui menjadi {$status}.");
        }

        return redirect()->back()->with('error', 'Simulasi callback gagal: ' . $result['message']);
    }

    /**
     * External Payment Gateway Webhook Endpoint: POST /webhooks/payment (PRD Section 10 & 11.5)
     * Exempt from CSRF; protected by HMAC-SHA256 X-TIKETIN-SIGNATURE header + idempotency.
     */
    public function webhook()
    {
        $rawBody   = (string) $this->request->getBody();
        $signature = $this->request->getHeaderLine('X-TIKETIN-SIGNATURE')
            ?: $this->request->getHeaderLine('X-Webhook-Signature');

        $result = (new PaymentService())->handleWebhook($rawBody, $signature);

        return $this->response
            ->setStatusCode($result['code'])
            ->setJSON($result);
    }

    /**
     * Admin / Organizer Payments List (PRD Section 9.3)
     */
    public function index()
    {
        (new BookingService())->expireOverdueBookings();
        $status   = $this->request->getGet('status') ?: null;
        $payments = (new PaymentModel())->getManagedPayments($this->organizerScopeId(), $status);
        $logs     = (new PaymentLogModel())->orderBy('processed_at', 'DESC')->limit(25)->findAll();

        return view('admin/payments/index', [
            'title'          => 'Data Pembayaran — TIKETIN',
            'payments'       => $payments,
            'logs'           => $logs,
            'selectedStatus' => $status,
        ]);
    }

    /**
     * Admin / Organizer Manual Verification of Payment
     */
    public function verify(int $id)
    {
        $payment = (new PaymentModel())->find($id);
        if (! $payment) {
            return redirect()->back()->with('error', 'Data pembayaran tidak ditemukan.');
        }

        $booking = (new BookingModel())->findByCodeWithDetails(
            (new BookingModel())->find($payment['booking_id'])['booking_code']
        );
        if ($this->isOrganizer() && (int) $booking['organizer_id'] !== $this->currentUserId()) {
            return redirect()->back()->with('error', 'Akses ditolak.');
        }

        try {
            (new PaymentService())->markPaymentAsPaid($id, $this->currentUserId(), 'Verifikasi manual oleh ' . role_label($this->currentRole()));
            return redirect()->back()->with('success', "Pembayaran {$payment['payment_reference']} berhasil diverifikasi dan e-ticket diterbitkan.");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Admin / Organizer Refund Paid Payment
     */
    public function refund(int $id)
    {
        $payment = (new PaymentModel())->find($id);
        if (! $payment) {
            return redirect()->back()->with('error', 'Data pembayaran tidak ditemukan.');
        }

        $bookingRow = (new BookingModel())->find($payment['booking_id']);
        $booking    = (new BookingModel())->findByCodeWithDetails($bookingRow['booking_code']);
        if ($this->isOrganizer() && (int) $booking['organizer_id'] !== $this->currentUserId()) {
            return redirect()->back()->with('error', 'Akses ditolak.');
        }

        try {
            (new PaymentService())->refundPayment($id, $this->currentUserId());
            return redirect()->back()->with('success', "Pembayaran {$payment['payment_reference']} berhasil di-refund, e-ticket dibatalkan, dan stok dikembalikan.");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
