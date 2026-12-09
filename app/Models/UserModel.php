<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'role_id', 'name', 'email', 'password', 'phone', 'status',
        'reset_token', 'reset_expires_at',
    ];

    public function findWithRoleByEmail(string $email): ?array
    {
        return $this->select('users.*, roles.role_name')
            ->join('roles', 'roles.id = users.role_id')
            ->where('users.email', $email)
            ->first();
    }

    public function findWithRole(int $id): ?array
    {
        return $this->select('users.*, roles.role_name')
            ->join('roles', 'roles.id = users.role_id')
            ->where('users.id', $id)
            ->first();
    }

    public function getAllWithRoles(?string $roleFilter = null, ?string $search = null): array
    {
        $builder = $this->select('users.*, roles.role_name')
            ->join('roles', 'roles.id = users.role_id')
            ->orderBy('users.created_at', 'DESC');

        if ($roleFilter) {
            $builder->where('roles.role_name', $roleFilter);
        }
        if ($search) {
            $builder->groupStart()
                ->like('users.name', $search)
                ->orLike('users.email', $search)
                ->orLike('users.phone', $search)
                ->groupEnd();
        }
        return $builder->findAll();
    }
}
