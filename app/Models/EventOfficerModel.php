<?php

namespace App\Models;

use CodeIgniter\Model;

class EventOfficerModel extends Model
{
    protected $table            = 'event_officers';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = ['event_id', 'officer_id', 'assigned_at'];

    public function getAssignedEventIds(int $officerId): array
    {
        $rows = $this->where('officer_id', $officerId)->findAll();
        return array_map(static fn($r) => (int) $r['event_id'], $rows);
    }

    public function getOfficersForEvent(int $eventId): array
    {
        return $this->select('event_officers.*, users.name, users.email')
            ->join('users', 'users.id = event_officers.officer_id')
            ->where('event_officers.event_id', $eventId)
            ->findAll();
    }
}
