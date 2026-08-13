<?php

namespace App\Controllers;

use App\Services\AuditService;
use App\Models\CustomerAccountModel;
use App\Models\CustomerModel;
use App\Models\SaleModel;

class Clientes extends BaseController
{
    protected CustomerModel $model;

    public function __construct()
    {
        $this->model = new CustomerModel();
    }

    public function index()
    {
        if ($denied = require_perm('customers.view')) {
            return $denied;
        }

        $this->model->pager = service('pager');
        $q = trim((string) $this->request->getGet('q'));

        if ($q !== '') {
            $this->model->groupStart()
                ->like('name', $q)
                ->orLike('document_number', $q)
                ->orLike('phone', $q)
                ->groupEnd();
        }

        $clientes = $this->model->orderBy('balance', 'DESC')->orderBy('name', 'ASC')->paginate(15);

        return $this->view('clientes/index', [
            'title'    => 'Clientes',
            'subtitle' => 'Directorio de clientes y cuentas por cobrar.',
            'clientes' => $clientes,
            'pager'    => $this->model->pager,
            'q'        => $q,
        ]);
    }

    public function create()
    {
        if ($denied = require_perm('customers.create')) {
            return $denied;
        }

        return $this->view('clientes/form', ['title' => 'Nuevo cliente', 'cliente' => []]);
    }

    public function store()
    {
        if ($denied = require_perm('customers.create')) {
            return $denied;
        }

        if (! $this->validate([
            'name'          => 'required|max_length[200]',
            'document_type' => 'required',
            'document_number' => 'permit_empty|max_length[30]',
            'credit_limit'  => 'permit_empty|decimal',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $isCredit = $this->request->getPost('is_credit') ? 1 : 0;
        $limit    = $isCredit ? (float) ($this->request->getPost('credit_limit') ?? 0) : 0;

        $id = (int) $this->model->insert([
            'document_type'   => $this->request->getPost('document_type'),
            'document_number' => $this->request->getPost('document_number') ?: null,
            'name'            => $this->request->getPost('name'),
            'phone'           => $this->request->getPost('phone') ?: null,
            'email'           => $this->request->getPost('email') ?: null,
            'address'         => $this->request->getPost('address') ?: null,
            'city'            => $this->request->getPost('city') ?: null,
            'is_credit'       => $isCredit,
            'credit_limit'    => $limit,
            'balance'         => 0,
            'notes'           => $this->request->getPost('notes') ?: null,
            'is_active'       => 1,
        ]);

        (new CustomerAccountModel())->accountFor($id);
        (new AuditService())->recordAction('create', 'customers', 'customers', $id);

        return redirect()->to('/clientes')->with('flash-success', 'Cliente creado.');
    }

    public function edit(int $id)
    {
        if ($denied = require_perm('customers.edit')) {
            return $denied;
        }

        $cliente = $this->model->find($id);
        if ($cliente === null) {
            return redirect()->to('/clientes')->with('flash-error', 'Cliente no encontrado.');
        }

        return $this->view('clientes/form', ['title' => 'Editar cliente', 'cliente' => $cliente]);
    }

    public function update(int $id)
    {
        if ($denied = require_perm('customers.edit')) {
            return $denied;
        }

        if (! $this->model->find($id)) {
            return redirect()->to('/clientes')->with('flash-error', 'Cliente no encontrado.');
        }

        if (! $this->validate([
            'name'            => 'required|max_length[200]',
            'document_type'   => 'required',
            'document_number' => 'permit_empty|max_length[30]',
            'credit_limit'    => 'permit_empty|decimal',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $isCredit = $this->request->getPost('is_credit') ? 1 : 0;
        $limit    = $isCredit ? (float) ($this->request->getPost('credit_limit') ?? 0) : 0;

        $this->model->update($id, [
            'document_type'   => $this->request->getPost('document_type'),
            'document_number' => $this->request->getPost('document_number') ?: null,
            'name'            => $this->request->getPost('name'),
            'phone'           => $this->request->getPost('phone') ?: null,
            'email'           => $this->request->getPost('email') ?: null,
            'address'         => $this->request->getPost('address') ?: null,
            'city'            => $this->request->getPost('city') ?: null,
            'is_credit'       => $isCredit,
            'credit_limit'    => $limit,
            'notes'           => $this->request->getPost('notes') ?: null,
        ]);

        $account = (new CustomerAccountModel())->accountFor($id);
        if ($account !== null) {
            (new CustomerAccountModel())->update((int) $account['id'], ['credit_limit' => $limit]);
        }

        (new AuditService())->recordAction('update', 'customers', 'customers', $id);

        return redirect()->to('/clientes')->with('flash-success', 'Cliente actualizado.');
    }

    public function delete(int $id)
    {
        if ($denied = require_perm('customers.delete')) {
            return $denied;
        }

        $used = (new SaleModel())->where('customer_id', $id)->countAllResults();
        if ($used > 0) {
            return redirect()->back()->with('flash-error', 'No se puede eliminar: el cliente tiene ventas asociadas.');
        }

        $this->model->delete($id);
        (new AuditService())->recordAction('delete', 'customers', 'customers', $id);

        return redirect()->to('/clientes')->with('flash-success', 'Cliente eliminado.');
    }
}