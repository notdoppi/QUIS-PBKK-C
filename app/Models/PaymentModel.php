<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentModel extends Model
{
    protected $table            = 'payments';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'booking_id', 'payment_reference', 'payment_method', 'amount',
        'payment_status', 'proof_file', 'paid_at',
    ];

    public function getLatestByBooking(int $bookingId): ?array
    {
        return $this->where('booking_id', $bookingId)
            ->orderBy('id', 'DESC')
            ->first();
    }

    public function getManagedPayments(?int $organizerId = null, ?string $status = null): array
    {
        $builder = $this->select('payments.*, bookings.booking_code, bookings.customer_name, bookings.customer_email, events.event_name, events.organizer_id')
            ->join('bookings', 'bookings.id = payments.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->orderBy('payments.created_at', 'DESC');

        if ($organizerId !== null) {
            $builder->where('events.organizer_id', $organizerId);
        }
        if ($status) {
            $builder->where('payments.payment_status', $status);
        }
        return $builder->findAll();
    }
}
