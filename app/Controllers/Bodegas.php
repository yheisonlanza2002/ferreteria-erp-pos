<?php

namespace App\Controllers;

use App\Services\AuditService;
use App\Models\ProductStockModel;
use App\Models\WarehouseModel;

class Bodegas extends BaseController
{
    protected $model;

    public function __construct()
    {
        $this->model = new WarehouseModel();
    }

    public function index()
    {
        if ($denied = require_perm('warehouses.view')) {
            return $denied;
        }

        $bodegas    = $this->model->orderBy('is_main', 'DESC')->orderBy('name', 'ASC')->findAll();
        $stockModel = new ProductStockModel();

        foreach ($bodegas as &$b) {
            $b['total_units'] = $stockModel->totals((int) $b['id'])['total'];
        }
        unset($b);

        return $this->view('bodegas/index', [
            'title'    => 'Bodegas',
            'subtitle' => 'Lugares físicos donde se almacena el inventario.',
            'bodegas'  => $bodegas,
        ]);
    }

    public function create()
    {
        if ($denied = require_perm('warehouses.create')) {
            return $denied;
        }

        return $this->view('bodegas/form', ['title' => 'Nueva bodega', 'bodega' => []]);
    }

    public function store()
    {
        if ($denied = require_perm('warehouses.create')) {
            return $denied;
        }

        if (! $this->validate([
            'name' => 'required|max_length[150]',
            'code' => 'required|max_length[30]|is_unique[warehouses.code]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $isMain = $this->request->getPost('is_main') ? 1 : 0;
        if ($isMain) {
            $this->model->where('is_main', 1)->set('is_main', 0)->update();
        }

        $id = (int) $this->model->insert([
            'name'      => $this->request->getPost('name'),
            'code'      => $this->request->getPost('code'),
            'address'   => $this->request->getPost('address') ?: null,
            'phone'     => $this->request->getPost('phone') ?: null,
            'is_main'   => $isMain,
            'is_active' => $this->request->getPost('is_active') ? 1 : 0,
            'notes'     => $this->request->getPost('notes') ?: null,
        ]);

        (new AuditService())->recordAction('create', 'warehouses', 'warehouses', $id);

        return redirect()->to('/bodegas')->with('flash-success', 'Bodega creada.');
    }

    public function edit(int $id)
    {
        if ($denied = require_perm('warehouses.edit')) {
            return $denied;
        }

        $bodega = $this->model->find($id);
        if ($bodega === null) {
            return redirect()->to('/bodegas')->with('flash-error', 'Bodega no encontrada.');
        }

        return $this->view('bodegas/form', ['title' => 'Editar bodega', 'bodega' => $bodega]);
    }

    public function update(int $id)
    {
        if ($denied = require_perm('warehouses.edit')) {
            return $denied;
        }

        if (! $this->model->find($id)) {
            return redirect()->to('/bodegas')->with('flash-error', 'Bodega no encontrada.');
        }

        if (! $this->validate([
            'name' => 'required|max_length[150]',
            'code' => 'required|max_length[30]|is_unique[warehouses.code,id,' . $id . ']',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $isMain = $this->request->getPost('is_main') ? 1 : 0;
        if ($isMain) {
            $this->model->where('is_main', 1)->set('is_main', 0)->update();
        }

        $this->model->update($id, [
            'name'      => $this->request->getPost('name'),
            'code'      => $this->request->getPost('code'),
            'address'   => $this->request->getPost('address') ?: null,
            'phone'     => $this->request->getPost('phone') ?: null,
            'is_main'   => $isMain,
            'is_active' => $this->request->getPost('is_active') ? 1 : 0,
            'notes'     => $this->request->getPost('notes') ?: null,
        ]);
        (new AuditService())->recordAction('update', 'warehouses', 'warehouses', $id);

        return redirect()->to('/bodegas')->with('flash-success', 'Bodega actualizada.');
    }

    public function delete(int $id)
    {
        if ($denied = require_perm('warehouses.delete')) {
            return $denied;
        }

        $used = (new ProductStockModel())->where('warehouse_id', $id)->countAllResults();
        if ($used > 0) {
            return redirect()->back()->with('flash-error', 'No se puede eliminar: la bodega tiene existencias de productos.');
        }

        $this->model->delete($id);
        (new AuditService())->recordAction('delete', 'warehouses', 'warehouses', $id);

        return redirect()->to('/bodegas')->with('flash-success', 'Bodega eliminada.');
    }
}