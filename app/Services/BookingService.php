<?php

namespace App\Services;

use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\EventModel;
use App\Models\TicketCategoryModel;
use Config\Database;
use RuntimeException;

class BookingService
{
    use LocksDatabaseRows;

    protected $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    /**
     * Create a new booking with transactional stock reservation
     * to prevent overselling per PRD Section 8.3, 8.4, and 11.1.
     *
     * @param int   $userId
     * @param int   $eventId
     * @param array $items Array of ['ticket_category_id' => int, 'quantity' => int]
     * @param array $customerData ['customer_name', 'customer_email', 'customer_phone', 'notes']
     * @return array Created booking record
     */
    public function createBooking(int $userId, int $eventId, array $items, array $customerData): array
    {
        // First release any expired bookings so stock is accurate
        $this->expireOverdueBookings();

        // Filter valid items with quantity > 0
        $selectedItems = array_values(array_filter($items, static fn($i) => (int) ($i['quantity'] ?? 0) > 0));
        if (empty($selectedItems)) {
            throw new RuntimeException('Silakan pilih minimal 1 tiket untuk melanjutkan pemesanan.');
        }

        $event = (new EventModel())->find($eventId);
        if (! $event || $event['status'] !== 'published') {
            throw new RuntimeException('Acara tidak ditemukan atau belum dipublikasikan.');
        }

        $adminFee      = (float) (app_setting('admin_fee', env('tiketin.adminFee', 5000)));
        $expiryMinutes = max(5, (int) (app_setting('booking_expiry_minutes', env('tiketin.bookingExpiryMinutes', 15))));
        $now           = date('Y-m-d H:i:s');
        $expiredAt     = date('Y-m-d H:i:s', strtotime("+{$expiryMinutes} minutes"));

        $this->beginWriteTransaction();

        try {
            $subtotal       = 0.0;
            $preparedItems  = [];

            foreach ($selectedItems as $item) {
                $catId = (int) $item['ticket_category_id'];
                $qty   = (int) $item['quantity'];

                // Row-level lock on ticket_categories to enforce atomic stock reservation
                $ticket = $this->lockRows(
                    'SELECT * FROM ticket_categories WHERE id = ? AND event_id = ? AND deleted_at IS NULL',
                    [$catId, $eventId]
                )->getRowArray();

                if (! $ticket) {
                    throw new RuntimeException('Kategori tiket tidak valid untuk acara ini.');
                }
                if ($ticket['status'] !== 'active') {
                    throw new RuntimeException("Kategori tiket '{$ticket['ticket_name']}' sedang tidak aktif.");
                }
                if (! empty($ticket['sale_start']) && $now < $ticket['sale_start']) {
                    throw new RuntimeException("Penjualan tiket '{$ticket['ticket_name']}' belum dibuka.");
                }
                if (! empty($ticket['sale_end']) && $now > $ticket['sale_end']) {
                    throw new RuntimeException("Periode penjualan tiket '{$ticket['ticket_name']}' telah berakhir.");
                }
                if ($qty > (int) $ticket['max_per_order']) {
                    throw new RuntimeException("Maksimal pembelian untuk '{$ticket['ticket_name']}' adalah {$ticket['max_per_order']} tiket per transaksi.");
                }

                $available = (int) $ticket['quota'] - (int) $ticket['reserved_qty'] - (int) $ticket['sold_qty'];
                if ($qty > $available) {
                    throw new RuntimeException("Stok tiket '{$ticket['ticket_name']}' tidak mencukupi (tersisa {$available}).");
                }

                // Reserve stock atomically
                $this->db->query(
                    'UPDATE ticket_categories SET reserved_qty = reserved_qty + ?, updated_at = ? WHERE id = ?',
                    [$qty, $now, $catId]
                );

                $unitPrice    = (float) $ticket['price'];
                $itemSubtotal = $unitPrice * $qty;
                $subtotal    += $itemSubtotal;

                $preparedItems[] = [
                    'ticket_category_id' => $catId,
                    'ticket_name_snap'   => $ticket['ticket_name'],
                    'quantity'           => $qty,
                    'unit_price'         => $unitPrice,
                    'subtotal'           => $itemSubtotal,
                    'created_at'         => $now,
                    'updated_at'         => $now,
                ];
            }

            $discount    = 0.0;
            $totalAmount = max(0, $subtotal + $adminFee - $discount);
            $bookingCode = $this->generateBookingCode();

            $bookingData = [
                'booking_code'   => $bookingCode,
                'user_id'        => $userId,
                'event_id'       => $eventId,
                'customer_name'  => trim($customerData['customer_name']),
                'customer_email' => trim($customerData['customer_email']),
                'customer_phone' => trim($customerData['customer_phone'] ?? ''),
                'booking_date'   => $now,
                'subtotal'       => $subtotal,
                'admin_fee'      => $adminFee,
                'discount'       => $discount,
                'total_amount'   => $totalAmount,
                'status'         => 'Pending',
                'expired_at'     => $expiredAt,
                'notes'          => trim($customerData['notes'] ?? ''),
                'created_at'     => $now,
                'updated_at'     => $now,
            ];

            $this->db->table('bookings')->insert($bookingData);
            $bookingId = (int) $this->db->insertID();

            foreach ($preparedItems as &$pi) {
                $pi['booking_id'] = $bookingId;
            }
            $this->db->table('booking_items')->insertBatch($preparedItems);

            $this->db->transComplete();

            $bookingData['id'] = $bookingId;
            ActivityLogService::log($userId, 'booking.create', "Membuat booking {$bookingCode} untuk {$event['event_name']} (" . rupiah($totalAmount) . ')');

            return $bookingData;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Automatically expire Pending bookings past expired_at and release reserved_qty atomically.
     */
    public function expireOverdueBookings(): int
    {
        $now = date('Y-m-d H:i:s');
        $overdue = $this->db->table('bookings')
            ->where('status', 'Pending')
            ->where('expired_at <', $now)
            ->get()
            ->getResultArray();

        $count = 0;
        foreach ($overdue as $booking) {
            if ($this->releaseBooking((int) $booking['id'], 'Expired', null)) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * Cancel or Expire a Pending booking and release reserved_qty back to available stock.
     */
    public function releaseBooking(int $bookingId, string $newStatus = 'Cancelled', ?int $actorId = null): bool
    {
        if (! in_array($newStatus, ['Expired', 'Cancelled'], true)) {
            throw new RuntimeException('Status pelepasan booking tidak valid.');
        }

        $now = date('Y-m-d H:i:s');
        $this->beginWriteTransaction();

        try {
            $booking = $this->lockRows(
                'SELECT * FROM bookings WHERE id = ?',
                [$bookingId]
            )->getRowArray();

            if (! $booking || $booking['status'] !== 'Pending') {
                $this->db->transRollback();
                return false;
            }

            $items = $this->db->table('booking_items')->where('booking_id', $bookingId)->get()->getResultArray();
            foreach ($items as $item) {
                $this->db->query(
                    'UPDATE ticket_categories SET reserved_qty = CASE WHEN reserved_qty >= ? THEN reserved_qty - ? ELSE 0 END, updated_at = ? WHERE id = ?',
                    [(int) $item['quantity'], (int) $item['quantity'], $now, (int) $item['ticket_category_id']]
                );
            }

            $this->db->table('bookings')->where('id', $bookingId)->update([
                'status'     => $newStatus,
                'updated_at' => $now,
            ]);

            $this->db->table('payments')
                ->where('booking_id', $bookingId)
                ->where('payment_status', 'Pending')
                ->update([
                    'payment_status' => $newStatus === 'Expired' ? 'Expired' : 'Failed',
                    'updated_at'     => $now,
                ]);

            $this->db->transComplete();

            ActivityLogService::log(
                $actorId ?? (int) $booking['user_id'],
                'booking.' . strtolower($newStatus),
                "Booking {$booking['booking_code']} diubah menjadi {$newStatus} dan stok dilepas."
            );

            return true;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    protected function generateBookingCode(): string
    {
        return 'TKT-' . date('Ym') . '-' . strtoupper(bin2hex(random_bytes(3)));
    }
}
