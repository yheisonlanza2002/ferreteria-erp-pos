<?php

namespace App\Controllers;

use App\Services\AuditService;
use App\Models\UnitModel;

class Unidades extends BaseController
{
    protected $model;

    public function __construct()
    {
        $this->model = new UnitModel();
    }

    public function index()
    {
        if ($denied = require_perm('units.view')) {
            return $denied;
        }

        return $this->view('unidades/index', [
            'title'   => 'Unidades de medida',
            'subtitle' => 'Unidades y conversiones (metro, kilo, caja…)',
            'unidades' => $this->model->listWithBase(),
        ]);
    }

    public function create()
    {
        if ($denied = require_perm('units.create')) {
            return $denied;
        }

        return $this->view('unidades/form', [
            'title'   => 'Nueva unidad',
            'unidad'  => [],
            'todas'   => $this->model->activeList(),
        ]);
    }

    public function store()
    {
        if ($denied = require_perm('units.create')) {
            return $denied;
        }

        if (! $this->validate([
            'name'         => 'required|max_length[100]',
            'abbreviation' => 'required|max_length[20]|is_unique[units.abbreviation]',
            'type'         => 'required',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $isBase = (bool) $this->request->getPost('is_base');

        $id = (int) $this->model->insert([
            'name'         => $this->request->getPost('name'),
            'abbreviation' => $this->request->getPost('abbreviation'),
            'type'         => $this->request->getPost('type'),
            'is_base'      => $isBase ? 1 : 0,
            'base_unit_id' => $isBase ? null : ($this->request->getPost('base_unit_id') ?: null),
            'factor'       => $isBase ? 1 : (float) ($this->request->getPost('factor') ?: 1),
            'is_active'    => $this->request->getPost('is_active') ? 1 : 0,
        ]);
        (new AuditService())->recordAction('create', 'units', 'units', $id);

        return redirect()->to('/unidades')->with('flash-success', 'Unidad creada.');
    }

    public function edit(int $id)
    {
        if ($denied = require_perm('units.edit')) {
            return $denied;
        }

        $unidad = $this->model->find($id);
        if ($unidad === null) {
            return redirect()->to('/unidades')->with('flash-error', 'Unidad no encontrada.');
        }

        return $this->view('unidades/form', [
            'title'  => 'Editar unidad',
            'unidad' => $unidad,
            'todas'  => $this->model->activeList(),
        ]);
    }

    public function update(int $id)
    {
        if ($denied = require_perm('units.edit')) {
            return $denied;
        }

        if (! $this->model->find($id)) {
            return redirect()->to('/unidades')->with('flash-error', 'Unidad no encontrada.');
        }

        if (! $this->validate([
            'name'         => 'required|max_length[100]',
            'abbreviation' => 'required|max_length[20]|is_unique[units.abbreviation,id,' . $id . ']',
            'type'         => 'required',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $isBase = (bool) $this->request->getPost('is_base');

        $this->model->update($id, [
            'name'         => $this->request->getPost('name'),
            'abbreviation' => $this->request->getPost('abbreviation'),
            'type'         => $this->request->getPost('type'),
            'is_base'      => $isBase ? 1 : 0,
            'base_unit_id' => $isBase ? null : ($this->request->getPost('base_unit_id') ?: null),
            'factor'       => $isBase ? 1 : (float) ($this->request->getPost('factor') ?: 1),
            'is_active'    => $this->request->getPost('is_active') ? 1 : 0,
        ]);
        (new AuditService())->recordAction('update', 'units', 'units', $id);

        return redirect()->to('/unidades')->with('flash-success', 'Unidad actualizada.');
    }

    public function delete(int $id)
    {
        if ($denied = require_perm('units.delete')) {
            return $denied;
        }

        $db = db_connect();
        $used = (int) $db->table('products')->where('base_unit_id', $id)->countAllResults()
              + (int) $db->table('product_units')->where('unit_id', $id)->countAllResults();

        if ($used > 0) {
            return redirect()->back()->with('flash-error', 'No se puede eliminar: está en uso por productos.');
        }

        $this->model->delete($id);
        (new AuditService())->recordAction('delete', 'units', 'units', $id);

        return redirect()->to('/unidades')->with('flash-success', 'Unidad eliminada.');
    }
}