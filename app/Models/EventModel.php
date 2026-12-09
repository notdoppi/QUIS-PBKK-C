<?php

namespace App\Models;

use CodeIgniter\Model;

class EventModel extends Model
{
    protected $table            = 'events';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'organizer_id', 'category_id', 'event_name', 'slug', 'description',
        'poster', 'event_date', 'start_time', 'end_time', 'venue', 'address',
        'is_featured', 'status',
    ];

    public function getPublishedEvents(?string $search = null, ?int $categoryId = null, ?string $sort = 'upcoming', ?int $limit = null, bool $featuredOnly = false): array
    {
        $builder = $this->select('events.*, event_categories.category_name, event_categories.slug as category_slug, event_categories.icon as category_icon, users.name as organizer_name')
            ->select('(SELECT MIN(price) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.deleted_at IS NULL AND tc.status = "active") as min_price', false)
            ->select('(SELECT COALESCE(SUM(quota - reserved_qty - sold_qty), 0) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.deleted_at IS NULL AND tc.status = "active") as available_tickets', false)
            ->select('(SELECT COALESCE(SUM(sold_qty), 0) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.deleted_at IS NULL) as total_sold', false)
            ->join('event_categories', 'event_categories.id = events.category_id')
            ->join('users', 'users.id = events.organizer_id')
            ->where('events.status', 'published');

        if ($featuredOnly) {
            $builder->where('events.is_featured', 1);
        }
        if ($categoryId) {
            $builder->where('events.category_id', $categoryId);
        }
        if ($search) {
            $builder->groupStart()
                ->like('events.event_name', $search)
                ->orLike('events.venue', $search)
                ->orLike('events.description', $search)
                ->orLike('event_categories.category_name', $search)
                ->groupEnd();
        }

        switch ($sort) {
            case 'popular':
                $builder->orderBy('total_sold', 'DESC')->orderBy('events.event_date', 'ASC');
                break;
            case 'latest':
                $builder->orderBy('events.created_at', 'DESC');
                break;
            case 'price_asc':
                $builder->orderBy('min_price', 'ASC');
                break;
            default:
                $builder->orderBy('events.event_date', 'ASC');
                break;
        }

        if ($limit) {
            $builder->limit($limit);
        }

        return $builder->findAll();
    }

    public function findBySlugWithDetails(string $slug): ?array
    {
        return $this->select('events.*, event_categories.category_name, event_categories.icon as category_icon, users.name as organizer_name, users.email as organizer_email')
            ->join('event_categories', 'event_categories.id = events.category_id')
            ->join('users', 'users.id = events.organizer_id')
            ->where('events.slug', $slug)
            ->first();
    }

    public function getManagedEvents(?int $organizerId = null): array
    {
        $builder = $this->select('events.*, event_categories.category_name, users.name as organizer_name')
            ->select('(SELECT COALESCE(SUM(quota), 0) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.deleted_at IS NULL) as total_quota', false)
            ->select('(SELECT COALESCE(SUM(sold_qty), 0) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.deleted_at IS NULL) as total_sold', false)
            ->select('(SELECT COALESCE(SUM(reserved_qty), 0) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.deleted_at IS NULL) as total_reserved', false)
            ->join('event_categories', 'event_categories.id = events.category_id')
            ->join('users', 'users.id = events.organizer_id')
            ->orderBy('events.created_at', 'DESC');

        if ($organizerId !== null) {
            $builder->where('events.organizer_id', $organizerId);
        }

        return $builder->findAll();
    }
}
