<?php

namespace App\Models;

use CodeIgniter\Model;

class ActivityLogModel extends Model
{
    protected $table            = 'activity_logs';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = ['user_id', 'activity', 'description', 'ip_address', 'created_at'];

    public function getRecent(?int $userId = null, int $limit = 50): array
    {
        $builder = $this->select('activity_logs.*, users.name as user_name, users.email as user_email')
            ->join('users', 'users.id = activity_logs.user_id', 'left')
            ->orderBy('activity_logs.created_at', 'DESC')
            ->limit($limit);

        if ($userId !== null) {
            $builder->where('activity_logs.user_id', $userId);
        }
        return $builder->findAll();
    }
}
