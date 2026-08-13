<?php

namespace App\Controllers;

use App\Services\AuditService;
use App\Models\TaxModel;

class Impuestos extends BaseController
{
    protected $model;

    public function __construct()
    {
        $this->model = new TaxModel();
    }

    public function index()
    {
        if ($denied = require_perm('settings.view')) {
            return $denied;
        }

        return $this->view('impuestos/index', [
            'title'     => 'Impuestos',
            'subtitle'  => 'Impuestos disponibles para asignar a productos.',
            'impuestos' => $this->model->orderBy('name', 'ASC')->findAll(),
        ]);
    }

    public function create()
    {
        if ($denied = require_perm('settings.edit')) {
            return $denied;
        }

        return $this->view('impuestos/form', ['title' => 'Nuevo impuesto', 'impuesto' => []]);
    }

    public function store()
    {
        if ($denied = require_perm('settings.edit')) {
            return $denied;
        }

        if (! $this->validate([
            'name' => 'required|max_length[100]',
            'rate' => 'required|numeric|greater_than_equal_to[0]|less_than_equal_to[100]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $id = (int) $this->model->insert([
            'name'      => $this->request->getPost('name'),
            'rate'      => $this->request->getPost('rate'),
            'is_active' => $this->request->getPost('is_active') ? 1 : 0,
        ]);
        (new AuditService())->recordAction('create', 'taxes', 'taxes', $id);

        return redirect()->to('/impuestos')->with('flash-success', 'Impuesto creado.');
    }

    public function edit(int $id)
    {
        if ($denied = require_perm('settings.edit')) {
            return $denied;
        }

        $impuesto = $this->model->find($id);
        if ($impuesto === null) {
            return redirect()->to('/impuestos')->with('flash-error', 'Impuesto no encontrado.');
        }

        return $this->view('impuestos/form', ['title' => 'Editar impuesto', 'impuesto' => $impuesto]);
    }

    public function update(int $id)
    {
        if ($denied = require_perm('settings.edit')) {
            return $denied;
        }

        if (! $this->model->find($id)) {
            return redirect()->to('/impuestos')->with('flash-error', 'Impuesto no encontrado.');
        }

        if (! $this->validate([
            'name' => 'required|max_length[100]',
            'rate' => 'required|numeric|greater_than_equal_to[0]|less_than_equal_to[100]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->model->update($id, [
            'name'      => $this->request->getPost('name'),
            'rate'      => $this->request->getPost('rate'),
            'is_active' => $this->request->getPost('is_active') ? 1 : 0,
        ]);
        (new AuditService())->recordAction('update', 'taxes', 'taxes', $id);

        return redirect()->to('/impuestos')->with('flash-success', 'Impuesto actualizado.');
    }

    public function delete(int $id)
    {
        if ($denied = require_perm('settings.edit')) {
            return $denied;
        }

        $used = (new \App\Models\ProductModel())->where('tax_id', $id)->countAllResults();
        if ($used > 0) {
            return redirect()->back()->with('flash-error', "No se puede eliminar: $used producto(s) lo usan.");
        }

        $this->model->delete($id);
        (new AuditService())->recordAction('delete', 'taxes', 'taxes', $id);

        return redirect()->to('/impuestos')->with('flash-success', 'Impuesto eliminado.');
    }
}