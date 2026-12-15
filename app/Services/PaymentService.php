<?php

namespace App\Services;

use App\Models\BookingModel;
use App\Models\PaymentModel;
use Config\Database;
use RuntimeException;

class PaymentService
{
    use LocksDatabaseRows;

    protected $db;
    protected BookingService $bookingService;
    protected TicketService $ticketService;

    public function __construct()
    {
        $this->db             = Database::connect();
        $this->bookingService = new BookingService();
        $this->ticketService  = new TicketService();
    }

    public function getWebhookSecret(): string
    {
        if (ENVIRONMENT === 'production') {
            $secret = env('TIKETIN_WEBHOOK_SECRET');
            if (! is_string($secret) || strlen($secret) < 32) {
                throw new RuntimeException('Secret webhook produksi belum dikonfigurasi.');
            }

            return $secret;
        }

        return (string) env('tiketin.webhookSecret', 'tiketin_whsec_2026_pbkk_secure_key');
    }

    public function generateSignature(string $payload): string
    {
        return hash_hmac('sha256', $payload, $this->getWebhookSecret());
    }

    public function verifySignature(string $payload, ?string $signature): bool
    {
        if (! $signature) {
            return false;
        }
        $expected = $this->generateSignature($payload);
        return hash_equals($expected, $signature);
    }

    /**
     * Create a payment attempt for a Pending booking.
     */
    public function createPayment(int $bookingId, string $method, ?string $proofFile = null): array
    {
        $this->bookingService->expireOverdueBookings();

        $booking = (new BookingModel())->find($bookingId);
        if (! $booking) {
            throw new RuntimeException('Booking tidak ditemukan.');
        }
        if ($booking['status'] !== 'Pending') {
            throw new RuntimeException("Booking sudah berstatus {$booking['status']} dan tidak dapat dibayar.");
        }

        $allowedMethods = ['QRIS', 'Virtual Account', 'E-Wallet', 'Transfer Bank', 'Konfirmasi Manual'];
        if (! in_array($method, $allowedMethods, true)) {
            throw new RuntimeException('Metode pembayaran tidak valid.');
        }

        $now       = date('Y-m-d H:i:s');
        $reference = 'PAY-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

        $data = [
            'booking_id'        => $bookingId,
            'payment_reference' => $reference,
            'payment_method'    => $method,
            'amount'            => $booking['total_amount'],
            'payment_status'    => 'Pending',
            'proof_file'        => $proofFile,
            'paid_at'           => null,
            'created_at'        => $now,
            'updated_at'        => $now,
        ];

        $model = new PaymentModel();
        $model->insert($data);
        $data['id'] = (int) $model->getInsertID();

        ActivityLogService::log((int) $booking['user_id'], 'payment.create', "Membuat pembayaran {$reference} ({$method}) untuk {$booking['booking_code']}");

        return $data;
    }

    /**
     * Handle incoming Payment Gateway Webhook with HMAC signature verification,
     * idempotency check, amount verification, and atomic stock transition (reserved -> sold).
     */
    public function handleWebhook(string $rawPayload, ?string $signature): array
    {
        $now            = date('Y-m-d H:i:s');
        $signatureValid = $this->verifySignature($rawPayload, $signature);
        $decoded        = json_decode($rawPayload, true);

        if (! is_array($decoded)) {
            $this->logWebhook(null, null, $rawPayload, false);
            return ['ok' => false, 'code' => 400, 'message' => 'Invalid JSON payload'];
        }

        $gatewayEventId = $decoded['gateway_event_id'] ?? ('EVT-' . bin2hex(random_bytes(6)));
        $reference      = $decoded['payment_reference'] ?? '';
        $status         = $decoded['status'] ?? '';
        $amount         = (float) ($decoded['amount'] ?? 0);

        $payment = $this->db->table('payments')->where('payment_reference', $reference)->get()->getRowArray();
        $paymentId = $payment ? (int) $payment['id'] : null;

        if (! $signatureValid) {
            $this->logWebhook($paymentId, null, $rawPayload, false);
            return ['ok' => false, 'code' => 401, 'message' => 'Invalid webhook signature'];
        }

        // Idempotency check by gateway_event_id
        $existingLog = $this->db->table('payment_logs')
            ->where('gateway_event_id', $gatewayEventId)
            ->get()
            ->getRowArray();

        if ($existingLog) {
            return ['ok' => true, 'code' => 200, 'message' => 'Callback already processed (idempotent)', 'idempotent' => true];
        }

        if (! $payment) {
            $this->logWebhook(null, $gatewayEventId, $rawPayload, true);
            return ['ok' => false, 'code' => 404, 'message' => 'Payment reference not found'];
        }

        // Amount mismatch protection
        if (abs((float) $payment['amount'] - $amount) > 0.01) {
            $this->logWebhook($paymentId, $gatewayEventId, $rawPayload, true);
            return ['ok' => false, 'code' => 422, 'message' => 'Payment amount mismatch'];
        }

        $this->logWebhook($paymentId, $gatewayEventId, $rawPayload, true);

        if ($status === 'Paid') {
            $this->markPaymentAsPaid($paymentId, null, 'Webhook gateway terverifikasi');
            return ['ok' => true, 'code' => 200, 'message' => 'Payment verified and e-tickets issued'];
        }

        if (in_array($status, ['Failed', 'Expired'], true)) {
            $this->db->table('payments')->where('id', $paymentId)->update([
                'payment_status' => $status,
                'updated_at'     => $now,
            ]);
            if ($status === 'Expired') {
                $this->bookingService->releaseBooking((int) $payment['booking_id'], 'Expired', null);
            }
            return ['ok' => true, 'code' => 200, 'message' => "Payment updated to {$status}"];
        }

        return ['ok' => false, 'code' => 422, 'message' => 'Unsupported payment status transition'];
    }

    /**
     * Atomically mark a payment & booking as Paid, move stock reserved_qty -> sold_qty,
     * and issue e-tickets. Enforces "only one successful payment can complete a booking".
     */
    public function markPaymentAsPaid(int $paymentId, ?int $actorId = null, string $reason = 'Verifikasi pembayaran'): array
    {
        $now = date('Y-m-d H:i:s');
        $this->beginWriteTransaction();

        try {
            $payment = $this->lockRows('SELECT * FROM payments WHERE id = ?', [$paymentId])->getRowArray();
            if (! $payment) {
                throw new RuntimeException('Data pembayaran tidak ditemukan.');
            }

            $booking = $this->lockRows('SELECT * FROM bookings WHERE id = ?', [$payment['booking_id']])->getRowArray();
            if (! $booking) {
                throw new RuntimeException('Booking terkait tidak ditemukan.');
            }

            // Idempotency guard: if already Paid, return existing e-tickets without duplicating stock movement
            if ($booking['status'] === 'Paid') {
                if ($payment['payment_status'] !== 'Paid') {
                    $this->db->table('payments')->where('id', $paymentId)->update([
                        'payment_status' => 'Failed',
                        'updated_at'     => $now,
                    ]);
                }
                $this->db->transComplete();
                return $this->ticketService->issueTicketsForBooking((int) $booking['id']);
            }

            if ($booking['status'] !== 'Pending') {
                throw new RuntimeException("Booking berstatus {$booking['status']}, tidak dapat dikonfirmasi lunas.");
            }

            // Move stock atomically from reserved_qty to sold_qty
            $items = $this->db->table('booking_items')->where('booking_id', $booking['id'])->get()->getResultArray();
            foreach ($items as $item) {
                $this->db->query(
                    'UPDATE ticket_categories
                     SET reserved_qty = CASE WHEN reserved_qty >= ? THEN reserved_qty - ? ELSE 0 END,
                         sold_qty = sold_qty + ?,
                         updated_at = ?
                     WHERE id = ?',
                    [(int) $item['quantity'], (int) $item['quantity'], (int) $item['quantity'], $now, (int) $item['ticket_category_id']]
                );
            }

            // Update booking & payment
            $this->db->table('bookings')->where('id', $booking['id'])->update([
                'status'     => 'Paid',
                'updated_at' => $now,
            ]);

            $this->db->table('payments')->where('id', $paymentId)->update([
                'payment_status' => 'Paid',
                'paid_at'        => $now,
                'updated_at'     => $now,
            ]);

            // Cancel any other pending attempts on the same booking
            $this->db->table('payments')
                ->where('booking_id', $booking['id'])
                ->where('id !=', $paymentId)
                ->where('payment_status', 'Pending')
                ->update(['payment_status' => 'Failed', 'updated_at' => $now]);

            // Issue e-tickets inside the same atomic transaction
            $tickets = $this->ticketService->issueTicketsForBooking((int) $booking['id']);

            $this->db->transComplete();

            ActivityLogService::log(
                $actorId ?? (int) $booking['user_id'],
                'payment.paid',
                "Pembayaran {$payment['payment_reference']} ({$booking['booking_code']}) lunas ({$reason}). " . count($tickets) . ' e-ticket diterbitkan.'
            );

            return $tickets;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Refund a Paid payment, cancel its e-tickets, and release sold_qty.
     */
    public function refundPayment(int $paymentId, int $actorId): void
    {
        $now = date('Y-m-d H:i:s');
        $this->beginWriteTransaction();

        try {
            $payment = $this->lockRows('SELECT * FROM payments WHERE id = ?', [$paymentId])->getRowArray();
            if (! $payment || $payment['payment_status'] !== 'Paid') {
                throw new RuntimeException('Hanya pembayaran berstatus Paid yang dapat di-refund.');
            }

            $booking = $this->lockRows('SELECT * FROM bookings WHERE id = ?', [$payment['booking_id']])->getRowArray();
            $items   = $this->db->table('booking_items')->where('booking_id', $booking['id'])->get()->getResultArray();

            foreach ($items as $item) {
                $this->db->query(
                    'UPDATE ticket_categories SET sold_qty = CASE WHEN sold_qty >= ? THEN sold_qty - ? ELSE 0 END, updated_at = ? WHERE id = ?',
                    [(int) $item['quantity'], (int) $item['quantity'], $now, (int) $item['ticket_category_id']]
                );

                $this->db->table('e_tickets')
                    ->where('booking_item_id', $item['id'])
                    ->update(['status' => 'Cancelled', 'updated_at' => $now]);
            }

            $this->db->table('bookings')->where('id', $booking['id'])->update([
                'status'     => 'Refunded',
                'updated_at' => $now,
            ]);

            $this->db->table('payments')->where('id', $paymentId)->update([
                'payment_status' => 'Refunded',
                'updated_at'     => $now,
            ]);

            $this->db->transComplete();

            ActivityLogService::log($actorId, 'payment.refund', "Refund pembayaran {$payment['payment_reference']} ({$booking['booking_code']}) berhasil.");
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    protected function logWebhook(?int $paymentId, ?string $gatewayEventId, string $payload, bool $signatureValid): void
    {
        $this->db->table('payment_logs')->insert([
            'payment_id'       => $paymentId,
            'gateway_event_id' => $gatewayEventId,
            'payload'          => $payload,
            'signature_valid'  => $signatureValid ? 1 : 0,
            'processed_at'     => date('Y-m-d H:i:s'),
        ]);
    }
}
