<?php

namespace App\Models;

use CodeIgniter\Model;

class BookingModel extends Model
{
    protected $table            = 'bookings';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'booking_code', 'user_id', 'event_id', 'customer_name', 'customer_email',
        'customer_phone', 'booking_date', 'subtotal', 'admin_fee', 'discount',
        'total_amount', 'status', 'expired_at', 'notes',
    ];

    public function findByCodeWithDetails(string $code): ?array
    {
        return $this->select('bookings.*, events.event_name, events.slug as event_slug, events.event_date, events.start_time, events.end_time, events.venue, events.address, events.poster, events.organizer_id, users.name as account_name')
            ->join('events', 'events.id = bookings.event_id')
            ->join('users', 'users.id = bookings.user_id')
            ->where('bookings.booking_code', $code)
            ->first();
    }

    public function getCustomerBookings(int $userId): array
    {
        return $this->select('bookings.*, events.event_name, events.slug as event_slug, events.event_date, events.venue, events.poster')
            ->select('(SELECT COALESCE(SUM(quantity), 0) FROM booking_items bi WHERE bi.booking_id = bookings.id) as total_tickets', false)
            ->join('events', 'events.id = bookings.event_id')
            ->where('bookings.user_id', $userId)
            ->orderBy('bookings.created_at', 'DESC')
            ->findAll();
    }

    public function getManagedBookings(?int $organizerId = null, ?string $status = null): array
    {
        $builder = $this->select('bookings.*, events.event_name, events.organizer_id, users.name as account_name')
            ->select('(SELECT COALESCE(SUM(quantity), 0) FROM booking_items bi WHERE bi.booking_id = bookings.id) as total_tickets', false)
            ->join('events', 'events.id = bookings.event_id')
            ->join('users', 'users.id = bookings.user_id')
            ->orderBy('bookings.created_at', 'DESC');

        if ($organizerId !== null) {
            $builder->where('events.organizer_id', $organizerId);
        }
        if ($status) {
            $builder->where('bookings.status', $status);
        }
        return $builder->findAll();
    }
}
