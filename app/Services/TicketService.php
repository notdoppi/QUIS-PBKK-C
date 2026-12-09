<?php

namespace App\Services;

use App\Models\EventOfficerModel;
use Config\Database;
use RuntimeException;

class TicketService
{
    protected $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    /**
     * Issue unique e-tickets with cryptographically secure random QR tokens
     * for every ticket unit in a Paid booking. Idempotent per booking_item.
     */
    public function issueTicketsForBooking(int $bookingId): array
    {
        $booking = $this->db->table('bookings')->where('id', $bookingId)->get()->getRowArray();
        if (! $booking || $booking['status'] !== 'Paid') {
            throw new RuntimeException('E-Ticket hanya dapat diterbitkan untuk booking dengan status Paid.');
        }

        $items  = $this->db->table('booking_items')->where('booking_id', $bookingId)->get()->getResultArray();
        $now    = date('Y-m-d H:i:s');
        $issued = [];

        foreach ($items as $item) {
            // Idempotency: check if e-tickets already exist for this booking_item
            $existing = $this->db->table('e_tickets')
                ->where('booking_item_id', $item['id'])
                ->get()
                ->getResultArray();

            if (count($existing) >= (int) $item['quantity']) {
                $issued = array_merge($issued, $existing);
                continue;
            }

            $toCreate = (int) $item['quantity'] - count($existing);
            for ($i = 0; $i < $toCreate; $i++) {
                $ticketCode = 'ETK-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
                $qrToken    = 'qr_' . bin2hex(random_bytes(20));

                $record = [
                    'booking_item_id' => $item['id'],
                    'ticket_code'     => $ticketCode,
                    'attendee_name'   => $booking['customer_name'],
                    'attendee_email'  => $booking['customer_email'],
                    'qr_token'        => $qrToken,
                    'status'          => 'Valid',
                    'issued_at'       => $now,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ];
                $this->db->table('e_tickets')->insert($record);
                $record['id'] = (int) $this->db->insertID();
                $issued[]     = $record;
            }
        }

        return $issued;
    }

    /**
     * Atomically validate QR token or ticket code for check-in (PRD Section 4.7 & 11.4).
     * Uses SELECT ... FOR UPDATE to prevent concurrent double check-in.
     *
     * @return array ['valid' => bool, 'message' => string, 'ticket' => ?array, 'checkin_time' => ?string]
     */
    public function validateAndCheckIn(string $input, int $officerId, string $officerRole, ?int $selectedEventId = null): array
    {
        $code = trim($input);
        if ($code === '') {
            return ['valid' => false, 'message' => 'Kode QR atau nomor tiket tidak boleh kosong.', 'ticket' => null];
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transException(true)->transStart();

        try {
            // Lock target e_ticket row atomically
            $ticket = $this->db->query(
                "SELECT et.*, bi.ticket_name_snap, b.booking_code, b.status AS booking_status,
                        e.id AS event_id, e.event_name, e.event_date, e.venue, e.organizer_id
                 FROM e_tickets et
                 JOIN booking_items bi ON bi.id = et.booking_item_id
                 JOIN bookings b ON b.id = bi.booking_id
                 JOIN events e ON e.id = b.event_id
                 WHERE et.qr_token = ? OR et.ticket_code = ?
                 FOR UPDATE",
                [$code, $code]
            )->getRowArray();

            if (! $ticket) {
                $this->db->transRollback();
                return ['valid' => false, 'message' => 'Tiket tidak ditemukan atau kode QR tidak valid.', 'ticket' => null];
            }

            // Check selected event filter if provided
            if ($selectedEventId !== null && $selectedEventId > 0 && (int) $ticket['event_id'] !== $selectedEventId) {
                $this->recordCheckIn((int) $ticket['id'], $officerId, 'rejected', 'Tiket bukan untuk acara yang dipilih.');
                $this->db->transComplete();
                return [
                    'valid'   => false,
                    'message' => "Tiket ini terdaftar untuk acara '{$ticket['event_name']}', bukan acara yang sedang dipilih.",
                    'ticket'  => $ticket,
                ];
            }

            // Verify officer/organizer authorization for this event
            if ($officerRole === 'event_organizer' && (int) $ticket['organizer_id'] !== $officerId) {
                $this->db->transRollback();
                return ['valid' => false, 'message' => 'Anda tidak memiliki otorisasi untuk memvalidasi acara ini.', 'ticket' => null];
            }
            if ($officerRole === 'ticket_officer') {
                $assignedEvents = (new EventOfficerModel())->getAssignedEventIds($officerId);
                if (! in_array((int) $ticket['event_id'], $assignedEvents, true)) {
                    $this->db->transRollback();
                    return ['valid' => false, 'message' => 'Petugas tidak ditugaskan pada acara ini.', 'ticket' => null];
                }
            }

            // Check payment status
            if ($ticket['booking_status'] !== 'Paid') {
                $this->recordCheckIn((int) $ticket['id'], $officerId, 'rejected', "Status booking: {$ticket['booking_status']}");
                $this->db->transComplete();
                return [
                    'valid'   => false,
                    'message' => "Tiket ditolak karena status pembayaran booking adalah {$ticket['booking_status']}.",
                    'ticket'  => $ticket,
                ];
            }

            // Check ticket usage status
            if ($ticket['status'] === 'Used') {
                $lastCheckIn = $this->db->table('check_ins')
                    ->where('e_ticket_id', $ticket['id'])
                    ->where('status', 'success')
                    ->orderBy('checkin_time', 'DESC')
                    ->get()
                    ->getRowArray();

                $usedAt = $lastCheckIn ? indo_date($lastCheckIn['checkin_time'], true) : '-';
                $this->recordCheckIn((int) $ticket['id'], $officerId, 'rejected', 'Percobaan scan ulang tiket yang sudah digunakan.');
                $this->db->transComplete();
                return [
                    'valid'   => false,
                    'message' => "DITOLAK! Tiket sudah pernah digunakan untuk check-in pada {$usedAt}.",
                    'ticket'  => $ticket,
                ];
            }

            if ($ticket['status'] === 'Cancelled') {
                $this->recordCheckIn((int) $ticket['id'], $officerId, 'rejected', 'Tiket sudah dibatalkan/refund.');
                $this->db->transComplete();
                return [
                    'valid'   => false,
                    'message' => 'DITOLAK! Tiket ini telah dibatalkan (Cancelled).',
                    'ticket'  => $ticket,
                ];
            }

            // Mark ticket as Used atomically
            $this->db->table('e_tickets')->where('id', $ticket['id'])->update([
                'status'     => 'Used',
                'updated_at' => $now,
            ]);

            $this->recordCheckIn((int) $ticket['id'], $officerId, 'success', 'Check-in berhasil diverifikasi.');
            $this->db->transComplete();

            $ticket['status'] = 'Used';
            ActivityLogService::log($officerId, 'ticket.checkin', "Check-in sukses untuk tiket {$ticket['ticket_code']} ({$ticket['attendee_name']})");

            return [
                'valid'        => true,
                'message'      => "CHECK-IN BERHASIL! Selamat datang, {$ticket['attendee_name']}.",
                'ticket'       => $ticket,
                'checkin_time' => $now,
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    protected function recordCheckIn(int $eTicketId, int $officerId, string $status, string $notes): void
    {
        $now = date('Y-m-d H:i:s');
        $this->db->table('check_ins')->insert([
            'e_ticket_id'  => $eTicketId,
            'officer_id'   => $officerId,
            'checkin_time' => $now,
            'status'       => $status,
            'notes'        => $notes,
            'created_at'   => $now,
        ]);
    }
}
