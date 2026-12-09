<?php

namespace App\Models;

use CodeIgniter\Model;

class CheckInModel extends Model
{
    protected $table            = 'check_ins';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = ['e_ticket_id', 'officer_id', 'checkin_time', 'status', 'notes', 'created_at'];

    public function getHistory(?int $organizerId = null, ?int $officerId = null, ?int $eventId = null, int $limit = 100): array
    {
        $builder = $this->select('check_ins.*, e_tickets.ticket_code, e_tickets.attendee_name, e_tickets.attendee_email, booking_items.ticket_name_snap, bookings.booking_code, events.id as event_id, events.event_name, officers.name as officer_name')
            ->join('e_tickets', 'e_tickets.id = check_ins.e_ticket_id')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->join('users officers', 'officers.id = check_ins.officer_id')
            ->orderBy('check_ins.checkin_time', 'DESC')
            ->limit($limit);

        if ($organizerId !== null) {
            $builder->where('events.organizer_id', $organizerId);
        }
        if ($officerId !== null) {
            $builder->where('check_ins.officer_id', $officerId);
        }
        if ($eventId !== null) {
            $builder->where('events.id', $eventId);
        }
        return $builder->findAll();
    }
}
