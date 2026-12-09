<?php

namespace App\Models;

use CodeIgniter\Model;

class TicketCategoryModel extends Model
{
    protected $table            = 'ticket_categories';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'event_id', 'ticket_name', 'description', 'price', 'quota',
        'reserved_qty', 'sold_qty', 'max_per_order', 'sale_start', 'sale_end', 'status',
    ];

    public static function availableQty(array $ticket): int
    {
        return max(0, (int) $ticket['quota'] - (int) $ticket['reserved_qty'] - (int) $ticket['sold_qty']);
    }

    public function getByEvent(int $eventId, bool $activeOnly = false): array
    {
        $builder = $this->where('event_id', $eventId)->orderBy('price', 'ASC');
        if ($activeOnly) {
            $builder->where('status', 'active');
        }
        $rows = $builder->findAll();
        foreach ($rows as &$row) {
            $row['available_qty'] = self::availableQty($row);
        }
        return $rows;
    }

    public function getManagedTickets(?int $organizerId = null, ?int $eventId = null): array
    {
        $builder = $this->select('ticket_categories.*, events.event_name, events.organizer_id, events.event_date')
            ->join('events', 'events.id = ticket_categories.event_id')
            ->orderBy('events.event_date', 'ASC')
            ->orderBy('ticket_categories.price', 'ASC');

        if ($organizerId !== null) {
            $builder->where('events.organizer_id', $organizerId);
        }
        if ($eventId !== null) {
            $builder->where('ticket_categories.event_id', $eventId);
        }

        $rows = $builder->findAll();
        foreach ($rows as &$row) {
            $row['available_qty'] = self::availableQty($row);
        }
        return $rows;
    }
}
