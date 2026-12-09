<?php

namespace App\Models;

use CodeIgniter\Model;

class EventCategoryModel extends Model
{
    protected $table            = 'event_categories';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $allowedFields    = ['category_name', 'slug', 'icon', 'description'];

    public function getWithEventCount(): array
    {
        return $this->select('event_categories.*, COUNT(events.id) as event_count')
            ->join('events', 'events.category_id = event_categories.id AND events.deleted_at IS NULL AND events.status = "published"', 'left')
            ->groupBy('event_categories.id')
            ->orderBy('event_categories.id', 'ASC')
            ->findAll();
    }
}
