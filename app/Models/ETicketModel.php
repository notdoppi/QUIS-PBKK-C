<?php

namespace App\Models;

use CodeIgniter\Model;

class ETicketModel extends Model
{
    protected $table            = 'e_tickets';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'booking_item_id', 'ticket_code', 'attendee_name', 'attendee_email',
        'qr_token', 'status', 'issued_at',
    ];

    public function getCustomerTickets(int $userId): array
    {
        return $this->select('e_tickets.*, booking_items.ticket_name_snap, booking_items.unit_price, bookings.booking_code, bookings.status as booking_status, events.event_name, events.event_date, events.start_time, events.end_time, events.venue, events.address, events.poster')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->where('bookings.user_id', $userId)
            ->orderBy('e_tickets.issued_at', 'DESC')
            ->findAll();
    }

    public function findFullByCode(string $code): ?array
    {
        return $this->select('e_tickets.*, booking_items.ticket_name_snap, booking_items.unit_price, bookings.booking_code, bookings.user_id, bookings.status as booking_status, events.id as event_id, events.event_name, events.event_date, events.start_time, events.end_time, events.venue, events.address, events.poster, events.organizer_id')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->where('e_tickets.ticket_code', $code)
            ->first();
    }

    public function findFullByQrOrCode(string $input): ?array
    {
        return $this->select('e_tickets.*, booking_items.ticket_name_snap, booking_items.unit_price, bookings.booking_code, bookings.user_id, bookings.status as booking_status, events.id as event_id, events.event_name, events.event_date, events.start_time, events.end_time, events.venue, events.organizer_id')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->groupStart()
                ->where('e_tickets.qr_token', $input)
                ->orWhere('e_tickets.ticket_code', $input)
            ->groupEnd()
            ->first();
    }

    public function getManagedTickets(?int $organizerId = null, ?int $eventId = null): array
    {
        $builder = $this->select('e_tickets.*, booking_items.ticket_name_snap, bookings.booking_code, bookings.status as booking_status, events.id as event_id, events.event_name, events.event_date, events.organizer_id')
            ->select('(SELECT MAX(checkin_time) FROM check_ins ci WHERE ci.e_ticket_id = e_tickets.id AND ci.status = "success") as checkin_time', false)
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->orderBy('e_tickets.issued_at', 'DESC');

        if ($organizerId !== null) {
            $builder->where('events.organizer_id', $organizerId);
        }
        if ($eventId !== null) {
            $builder->where('events.id', $eventId);
        }
        return $builder->findAll();
    }
}
