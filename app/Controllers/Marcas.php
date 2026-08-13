<?php

namespace App\Controllers;

use App\Services\AuditService;
use App\Models\BrandModel;

class Marcas extends BaseController
{
    protected $model;

    public function __construct()
    {
        $this->model = new BrandModel();
    }

    public function index()
    {
        if ($denied = require_perm('brands.view')) {
            return $denied;
        }

        return $this->view('marcas/index', [
            'title'  => 'Marcas',
            'subtitle' => 'Marcas de los productos.',
            'marcas' => $this->model->orderBy('name', 'ASC')->findAll(),
        ]);
    }

    public function create()
    {
        if ($denied = require_perm('brands.create')) {
            return $denied;
        }

        return $this->view('marcas/form', ['title' => 'Nueva marca', 'marca' => []]);
    }

    public function store()
    {
        if ($denied = require_perm('brands.create')) {
            return $denied;
        }

        if (! $this->validate(['name' => 'required|max_length[150]|is_unique[brands.name]'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $id = (int) $this->model->insert([
            'name'        => $this->request->getPost('name'),
            'description' => $this->request->getPost('description'),
            'is_active'   => $this->request->getPost('is_active') ? 1 : 0,
        ]);
        (new AuditService())->recordAction('create', 'brands', 'brands', $id);

        return redirect()->to('/marcas')->with('flash-success', 'Marca creada.');
    }

    public function edit(int $id)
    {
        if ($denied = require_perm('brands.edit')) {
            return $denied;
        }

        $marca = $this->model->find($id);
        if ($marca === null) {
            return redirect()->to('/marcas')->with('flash-error', 'Marca no encontrada.');
        }

        return $this->view('marcas/form', ['title' => 'Editar marca', 'marca' => $marca]);
    }

    public function update(int $id)
    {
        if ($denied = require_perm('brands.edit')) {
            return $denied;
        }

        if (! $this->model->find($id)) {
            return redirect()->to('/marcas')->with('flash-error', 'Marca no encontrada.');
        }

        if (! $this->validate(['name' => 'required|max_length[150]|is_unique[brands.name,id,' . $id . ']'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->model->update($id, [
            'name'        => $this->request->getPost('name'),
            'description' => $this->request->getPost('description'),
            'is_active'   => $this->request->getPost('is_active') ? 1 : 0,
        ]);
        (new AuditService())->recordAction('update', 'brands', 'brands', $id);

        return redirect()->to('/marcas')->with('flash-success', 'Marca actualizada.');
    }

    public function delete(int $id)
    {
        if ($denied = require_perm('brands.delete')) {
            return $denied;
        }

        $used = (new \App\Models\ProductModel())->where('brand_id', $id)->countAllResults();
        if ($used > 0) {
            return redirect()->back()->with('flash-error', "No se puede eliminar: $used producto(s) la usan.");
        }

        $this->model->delete($id);
        (new AuditService())->recordAction('delete', 'brands', 'brands', $id);

        return redirect()->to('/marcas')->with('flash-success', 'Marca eliminada.');
    }
}