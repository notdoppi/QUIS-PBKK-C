<?php

namespace App\Controllers;

use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\ETicketModel;
use App\Models\PaymentModel;
use App\Services\BookingService;

class BookingController extends BaseController
{
    /**
     * Customer Booking History (PRD FR-035)
     */
    public function index()
    {
        (new BookingService())->expireOverdueBookings();
        $bookings = (new BookingModel())->getCustomerBookings($this->currentUserId());

        return view('customer/bookings/index', [
            'title'    => 'Riwayat Pemesanan — TIKETIN',
            'bookings' => $bookings,
        ]);
    }

    /**
     * Create Booking & Reserve Stock atomically (PRD FR-027..FR-033)
     */
    public function store()
    {
        $rules = [
            'event_id'       => 'required|integer',
            'customer_name'  => 'required|min_length[3]|max_length[120]',
            'customer_email' => 'required|valid_email',
            'customer_phone' => 'permit_empty|max_length[30]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $quantities = (array) $this->request->getPost('qty');
        $items      = [];
        foreach ($quantities as $ticketCategoryId => $qty) {
            $qtyInt = (int) $qty;
            if ($qtyInt > 0) {
                $items[] = [
                    'ticket_category_id' => (int) $ticketCategoryId,
                    'quantity'           => $qtyInt,
                ];
            }
        }

        try {
            $booking = (new BookingService())->createBooking(
                $this->currentUserId(),
                (int) $this->request->getPost('event_id'),
                $items,
                [
                    'customer_name'  => (string) $this->request->getPost('customer_name'),
                    'customer_email' => (string) $this->request->getPost('customer_email'),
                    'customer_phone' => (string) $this->request->getPost('customer_phone'),
                    'notes'          => (string) $this->request->getPost('notes'),
                ]
            );

            return redirect()->to('/customer/bookings/' . $booking['booking_code'])
                ->with('success', "Booking {$booking['booking_code']} berhasil dibuat! Selesaikan pembayaran sebelum batas waktu habis.");
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Customer Booking Detail & Checkout / Payment summary (PRD FR-036)
     */
    public function show(string $code)
    {
        (new BookingService())->expireOverdueBookings();

        $booking = (new BookingModel())->findByCodeWithDetails($code);
        if (! $booking) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Booking tidak ditemukan.');
        }

        // Authorization: owner, super_admin, or owning organizer
        $isOwner     = (int) $booking['user_id'] === $this->currentUserId();
        $isOrganizer = $this->isOrganizer() && (int) $booking['organizer_id'] === $this->currentUserId();
        if (! $isOwner && ! $this->isSuperAdmin() && ! $isOrganizer) {
            return redirect()->to('/customer/bookings')->with('error', 'Anda tidak memiliki akses ke booking ini.');
        }

        $items   = (new BookingItemModel())->getByBooking((int) $booking['id']);
        $payment = (new PaymentModel())->getLatestByBooking((int) $booking['id']);

        $tickets = [];
        if ($booking['status'] === 'Paid') {
            $itemIds = array_column($items, 'id');
            if (! empty($itemIds)) {
                $tickets = (new ETicketModel())->whereIn('booking_item_id', $itemIds)->findAll();
            }
        }

        return view('customer/bookings/show', [
            'title'   => 'Detail Booking ' . $booking['booking_code'] . ' — TIKETIN',
            'booking' => $booking,
            'items'   => $items,
            'payment' => $payment,
            'tickets' => $tickets,
        ]);
    }

    /**
     * Cancel Pending Booking by Customer or Admin/Organizer
     */
    public function cancel(string $code)
    {
        $booking = (new BookingModel())->findByCodeWithDetails($code);
        if (! $booking) {
            return redirect()->back()->with('error', 'Booking tidak ditemukan.');
        }

        $isOwner     = (int) $booking['user_id'] === $this->currentUserId();
        $isOrganizer = $this->isOrganizer() && (int) $booking['organizer_id'] === $this->currentUserId();
        if (! $isOwner && ! $this->isSuperAdmin() && ! $isOrganizer) {
            return redirect()->back()->with('error', 'Akses ditolak.');
        }

        try {
            $ok = (new BookingService())->releaseBooking((int) $booking['id'], 'Cancelled', $this->currentUserId());
            if ($ok) {
                return redirect()->back()->with('success', "Booking {$code} dibatalkan dan stok tiket telah dikembalikan.");
            }
            return redirect()->back()->with('error', 'Booking hanya dapat dibatalkan jika masih berstatus Pending.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Admin / Organizer Bookings List (PRD Section 9.3)
     */
    public function adminIndex()
    {
        $expiredCount = (new BookingService())->expireOverdueBookings();
        $status       = $this->request->getGet('status') ?: null;
        $bookings     = (new BookingModel())->getManagedBookings($this->organizerScopeId(), $status);

        return view('admin/bookings/index', [
            'title'          => 'Data Pemesanan (Bookings) — TIKETIN',
            'bookings'       => $bookings,
            'selectedStatus' => $status,
            'expiredCount'   => $expiredCount,
        ]);
    }

    /**
     * Manual trigger to release all expired bookings
     */
    public function expireOverdue()
    {
        $count = (new BookingService())->expireOverdueBookings();
        return redirect()->back()->with('success', "{$count} booking kedaluwarsa telah dibatalkan dan stok dikembalikan.");
    }
}
