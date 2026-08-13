<?php

namespace App\Models;

class UserModel extends BaseModel
{
    protected $table         = 'users';
    protected $primaryKey    = 'id';
    protected $useSoftDeletes = true;
    protected $allowedFields  = [
        'role_id', 'name', 'email', 'username', 'password',
        'phone', 'image', 'last_login_at', 'is_active', 'remember_token',
        'reset_token', 'reset_expires_at',
    ];

    public function findByUsernameOrEmail(string $value): ?array
    {
        return $this->where('is_active', 1)
            ->groupStart()
            ->where('username', $value)
            ->orWhere('email', $value)
            ->groupEnd()
            ->first();
    }

    public function findWithRole(?int $id = null)
    {
        $this->select('users.*, roles.name AS role_name, roles.is_system AS role_system')
            ->join('roles', 'roles.id = users.role_id', 'left');

        return $id === null ? $this->findAll() : $this->find($id);
    }

    public function permissionsFor(int $userId): array
    {
        $rows = $this->db->table('permissions')
            ->select('permissions.slug')
            ->join('role_permissions', 'role_permissions.permission_id = permissions.id')
            ->join('users', 'users.role_id = role_permissions.role_id')
            ->where('users.id', $userId)
            ->get()
            ->getResultArray();

        return array_column($rows, 'slug');
    }

    public function updateLastLogin(int $userId): void
    {
        $this->update($userId, ['last_login_at' => date('Y-m-d H:i:s')]);
    }

    public function findActiveByEmail(string $email): ?array
    {
        return $this->where('is_active', 1)
            ->where('email', $email)
            ->first();
    }

    public function findByResetToken(string $token): ?array
    {
        return $this->where('reset_token', $token)
            ->where('reset_expires_at >=', date('Y-m-d H:i:s'))
            ->first();
    }
}