<?php

namespace App\Controllers;

use App\Services\AuditService;
use App\Models\RoleModel;
use App\Models\UserModel;

class Usuarios extends BaseController
{
    protected $model;
    protected $roleModel;

    public function __construct()
    {
        $this->model     = new UserModel();
        $this->roleModel = new RoleModel();
    }

    public function index()
    {
        if ($denied = require_perm('users.view')) {
            return $denied;
        }

        $data = [
            'title'   => 'Usuarios',
            'usuarios' => $this->model->findWithRole(),
        ];

        return $this->view('usuarios/index', $data);
    }

    public function create()
    {
        if ($denied = require_perm('users.create')) {
            return $denied;
        }

        return $this->view('usuarios/form', [
            'title' => 'Nuevo usuario',
            'usuario' => [],
            'roles'   => $this->roleModel->activeRoles(),
        ]);
    }

    public function store()
    {
        if ($denied = require_perm('users.create')) {
            return $denied;
        }

        $rules = [
            'name'     => 'required|max_length[150]',
            'username' => 'required|is_unique[users.username]|max_length[50]',
            'email'    => 'required|valid_email|is_unique[users.email]|max_length[150]',
            'role_id'  => 'required|numeric',
            'password' => 'required|min_length[6]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->model->insert([
            'role_id'    => (int) $this->request->getPost('role_id'),
            'name'       => $this->request->getPost('name'),
            'username'   => $this->request->getPost('username'),
            'email'      => $this->request->getPost('email'),
            'phone'      => $this->request->getPost('phone'),
            'password'   => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'is_active'  => $this->request->getPost('is_active') ? 1 : 0,
        ]);

        $id = (int) $this->model->insertID();
        (new AuditService())->recordAction('create', 'users', 'users', $id);

        return redirect()->to('/usuarios')->with('flash-success', 'Usuario creado correctamente.');
    }

    public function edit(int $id)
    {
        if ($denied = require_perm('users.edit')) {
            return $denied;
        }

        $usuario = $this->model->find($id);
        if ($usuario === null) {
            return redirect()->to('/usuarios')->with('flash-error', 'Usuario no encontrado.');
        }

        return $this->view('usuarios/form', [
            'title'   => 'Editar usuario',
            'usuario' => $usuario,
            'roles'   => $this->roleModel->activeRoles(),
        ]);
    }

    public function update(int $id)
    {
        if ($denied = require_perm('users.edit')) {
            return $denied;
        }

        if (! $this->model->find($id)) {
            return redirect()->to('/usuarios')->with('flash-error', 'Usuario no encontrado.');
        }

        $rules = [
            'name'     => 'required|max_length[150]',
            'username' => 'required|max_length[50]|is_unique[users.username,id,' . $id . ']',
            'email'    => 'required|valid_email|max_length[150]|is_unique[users.email,id,' . $id . ']',
            'role_id'  => 'required|numeric',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'role_id'   => (int) $this->request->getPost('role_id'),
            'name'      => $this->request->getPost('name'),
            'username'  => $this->request->getPost('username'),
            'email'     => $this->request->getPost('email'),
            'phone'     => $this->request->getPost('phone'),
            'is_active' => $this->request->getPost('is_active') ? 1 : 0,
        ];

        $password = $this->request->getPost('password');
        if (! empty($password)) {
            $data['password'] = password_hash((string) $password, PASSWORD_DEFAULT);
        }

        $this->model->update($id, $data);
        (new AuditService())->recordAction('update', 'users', 'users', $id);

        return redirect()->to('/usuarios')->with('flash-success', 'Usuario actualizado correctamente.');
    }

    public function delete(int $id)
    {
        if ($denied = require_perm('users.delete')) {
            return $denied;
        }

        if ($id === (int) session()->get('user_id')) {
            return redirect()->back()->with('flash-error', 'No puedes eliminar tu propio usuario.');
        }

        $this->model->delete($id);
        (new AuditService())->recordAction('delete', 'users', 'users', $id);

        return redirect()->to('/usuarios')->with('flash-success', 'Usuario eliminado.');
    }
}