<?php

namespace App\Controllers;

use App\Services\AuditService;
use App\Models\CategoryModel;

class Categorias extends BaseController
{
    protected $model;

    public function __construct()
    {
        $this->model = new CategoryModel();
    }

    public function index()
    {
        if ($denied = require_perm('categories.view')) {
            return $denied;
        }

        return $this->view('categorias/index', [
            'title'      => 'Categorías',
            'subtitle'   => 'Clasifica tus productos por familias.',
            'categorias' => $this->model->listWithParent(),
        ]);
    }

    public function create()
    {
        if ($denied = require_perm('categories.create')) {
            return $denied;
        }

        return $this->view('categorias/form', [
            'title'       => 'Nueva categoría',
            'categoria'   => [],
            'categorias'  => $this->model->activeList(),
        ]);
    }

    public function store()
    {
        if ($denied = require_perm('categories.create')) {
            return $denied;
        }

        if (! $this->validate([
            'name'  => 'required|max_length[150]|is_unique[categories.name]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $id = (int) $this->model->insert([
            'name'        => $this->request->getPost('name'),
            'description' => $this->request->getPost('description'),
            'parent_id'   => $this->request->getPost('parent_id') ?: null,
            'is_active'   => $this->request->getPost('is_active') ? 1 : 0,
        ]);

        (new AuditService())->recordAction('create', 'categories', 'categories', $id);

        return redirect()->to('/categorias')->with('flash-success', 'Categoría creada.');
    }

    public function edit(int $id)
    {
        if ($denied = require_perm('categories.edit')) {
            return $denied;
        }

        $categoria = $this->model->find($id);
        if ($categoria === null) {
            return redirect()->to('/categorias')->with('flash-error', 'Categoría no encontrada.');
        }

        return $this->view('categorias/form', [
            'title'      => 'Editar categoría',
            'categoria'  => $categoria,
            'categorias' => $this->model->activeList(),
        ]);
    }

    public function update(int $id)
    {
        if ($denied = require_perm('categories.edit')) {
            return $denied;
        }

        if (! $this->model->find($id)) {
            return redirect()->to('/categorias')->with('flash-error', 'Categoría no encontrada.');
        }

        if (! $this->validate([
            'name' => 'required|max_length[150]|is_unique[categories.name,id,' . $id . ']',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->model->update($id, [
            'name'        => $this->request->getPost('name'),
            'description' => $this->request->getPost('description'),
            'parent_id'   => $this->request->getPost('parent_id') ?: null,
            'is_active'   => $this->request->getPost('is_active') ? 1 : 0,
        ]);
        (new AuditService())->recordAction('update', 'categories', 'categories', $id);

        return redirect()->to('/categorias')->with('flash-success', 'Categoría actualizada.');
    }

    public function delete(int $id)
    {
        if ($denied = require_perm('categories.delete')) {
            return $denied;
        }

        $used = (new \App\Models\ProductModel())->where('category_id', $id)->countAllResults();
        if ($used > 0) {
            return redirect()->back()->with('flash-error', "No se puede eliminar: $used producto(s) la usan.");
        }

        $this->model->delete($id);
        (new AuditService())->recordAction('delete', 'categories', 'categories', $id);

        return redirect()->to('/categorias')->with('flash-success', 'Categoría eliminada.');
    }
}