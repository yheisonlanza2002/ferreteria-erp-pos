<?php

namespace App\Models;

class RoleModel extends BaseModel
{
    protected $table         = 'roles';
    protected $primaryKey    = 'id';
    protected $useSoftDeletes = true;
    protected $allowedFields  = ['name', 'description', 'is_system', 'is_active'];

    public function permissionsOf(int $roleId): array
    {
        $rows = $this->db->table('permissions')
            ->select('permissions.*')
            ->join('role_permissions', 'role_permissions.permission_id = permissions.id')
            ->where('role_permissions.role_id', $roleId)
            ->orderBy('permissions.module', 'ASC')
            ->orderBy('permissions.action', 'ASC')
            ->get()
            ->getResultArray();

        return array_column($rows, null, 'slug');
    }

    public function replacePermissions(int $roleId, array $slugList): void
    {
        $perms = $this->db->table('permissions')
            ->select('id')
            ->whereIn('slug', $slugList)
            ->get()
            ->getResultArray();

        $this->db->table('role_permissions')->where('role_id', $roleId)->delete();

        foreach ($perms as $p) {
            $this->db->table('role_permissions')->insert([
                'role_id'       => $roleId,
                'permission_id' => $p['id'],
            ]);
        }
    }

    public function activeRoles(): array
    {
        return $this->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
    }
}