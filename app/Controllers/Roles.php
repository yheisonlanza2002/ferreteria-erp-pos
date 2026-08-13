<?php

namespace App\Controllers;

use App\Models\AuditModel;
use App\Models\PermissionModel;
use App\Models\RoleModel;

class Roles extends BaseController
{
    protected $model;
    protected $permissionModel;

    public function __construct()
    {
        $this->model          = new RoleModel();
        $this->permissionModel = new PermissionModel();
    }

    public function index()
    {
        if ($denied = require_perm('roles.view')) {
            return $denied;
        }

        $roles = [];
        foreach ($this->model->withDeleted()->orderBy('name', 'ASC')->findAll() as $role) {
            $roles[] = $role + ['count_perms' => $this->countPerms((int) $role['id'])];
        }

        return $this->view('roles/index', [
            'title' => 'Roles y permisos',
            'roles' => $roles,
        ]);
    }

    public function permissions(int $id)
    {
        if ($denied = require_perm('roles.assign')) {
            return $denied;
        }

        $role = $this->model->find($id);
        if ($role === null) {
            return redirect()->to('/roles')->with('flash-error', 'Rol no encontrado.');
        }

        return $this->view('roles/permissions', [
            'title'       => 'Permisos de ' . $role['name'],
            'role'        => $role,
            'grouped'     => $this->permissionModel->groupedByModule(),
            'assigned'    => array_keys($this->model->permissionsOf($id)),
        ]);
    }

    public function updatePermissions(int $id)
    {
        if ($denied = require_perm('roles.assign')) {
            return $denied;
        }

        $role = $this->model->find($id);
        if ($role === null) {
            return redirect()->to('/roles')->with('flash-error', 'Rol no encontrado.');
        }

        $slugs = (array) $this->request->getPost('perms');
        $this->model->replacePermissions($id, $slugs);

        (new AuditService())->record('update', 'roles', 'roles', $id, [], ['perms_count' => count($slugs)]);

        return redirect()->to('/roles')->with('flash-success', 'Permisos del rol "' . $role['name'] . '" actualizados.');
    }

    private function countPerms(int $roleId): int
    {
        return count($this->model->permissionsOf($roleId));
    }
}