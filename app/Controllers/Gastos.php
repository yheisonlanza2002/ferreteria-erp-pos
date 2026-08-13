<?php

namespace App\Controllers;

use App\Models\ExpenseCategoryModel;
use App\Models\ExpenseModel;
use App\Models\CashRegisterModel;
use App\Models\SupplierModel;
use App\Services\AuditService;

class Gastos extends BaseController
{
    protected ExpenseModel $model;

    public function __construct()
    {
        $this->model = new ExpenseModel();
    }

    public function index()
    {
        if ($denied = require_perm('expenses.view')) {
            return $denied;
        }

        $userId = (int) (current_user()['id'] ?? 0);

        $this->model->pager = service('pager');
        $filters = [
            'category_id' => $this->request->getGet('category_id') ? (int) $this->request->getGet('category_id') : null,
            'from'        => $this->request->getGet('from'),
            'to'          => $this->request->getGet('to'),
        ];

        $gastos = $this->model->paginateWithRelations(15, $filters);
        $ids    = array_map(static fn ($g) => (int) $g['id'], $gastos);
        $totals = $this->model->totalsFor($ids);

        $today  = (float) $this->model->selectSum('amount', 't')
            ->where('expense_date', date('Y-m-d'))->get()->getRowArray()['t'] ?? 0;

        $kpis = [
            'hoy'   => $this->todayTotal(),
            'mes'   => $this->model->monthTotal(),
            'total' => $this->modelTotal(),
        ];

        return $this->view('gastos/index', [
            'title'      => 'Gastos',
            'subtitle'   => 'Registro de egresos operativos: luz, agua, nómina, mantenimiento y más.',
            'gastos'     => $gastos,
            'totals'     => $totals,
            'kpis'       => $kpis,
            'pager'      => $this->model->pager,
            'filters'    => $filters,
            'categories' => (new ExpenseCategoryModel())->activeList(),
            'open'       => (new CashRegisterModel())->openFor($userId),
            'suppliers'  => (new SupplierModel())->activeList(),
        ]);
    }

    public function create()
    {
        if ($denied = require_perm('expenses.create')) {
            return $denied;
        }

        $userId = (int) (current_user()['id'] ?? 0);

        return $this->view('gastos/form', [
            'title'      => 'Nuevo gasto',
            'gasto'      => [],
            'categories' => (new ExpenseCategoryModel())->activeList(),
            'suppliers'  => (new SupplierModel())->activeList(),
            'open'       => (new CashRegisterModel())->openFor($userId),
        ]);
    }

    public function store()
    {
        if ($denied = require_perm('expenses.create')) {
            return $denied;
        }

        if (! $this->validate([
            'category_id'  => 'required|is_natural_no_zero',
            'description'  => 'required|max_length[255]',
            'amount'       => 'required|decimal|greater_than[0]',
            'expense_date' => 'required|valid_date',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $userId   = (int) (current_user()['id'] ?? 0);
        $amount   = round((float) $this->request->getPost('amount'), 2);
        $concept  = trim((string) $this->request->getPost('description'));

        $db = \Config\Database::connect();
        $db->transStart();

        $expenseId = (int) $this->model->insert([
            'category_id'  => (int) $this->request->getPost('category_id'),
            'user_id'      => $userId,
            'supplier_id'  => $this->request->getPost('supplier_id') ? (int) $this->request->getPost('supplier_id') : null,
            'description'  => $concept,
            'amount'       => $amount,
            'expense_date' => $this->request->getPost('expense_date'),
            'note'         => $this->request->getPost('note') ?: null,
        ]);

        if ($expenseId > 0) {
            $movementId = $this->registerInCash($userId, $concept, $amount, $expenseId);
            if ($movementId > 0) {
                $this->model->update($expenseId, ['cash_movement_id' => $movementId]);
            }
        }

        $db->transComplete();

        if ($db->transStatus() === false || $expenseId <= 0) {
            return redirect()->back()->withInput()->with('flash-error', 'No se pudo registrar el gasto.');
        }

        (new AuditService())->recordAction('create', 'expenses', 'expenses', $expenseId);

        return redirect()->to('/gastos')->with('flash-success', 'Gasto registrado' . ($movementId > 0 ? ' y aplicado a tu caja abierta.' : '. No hay caja abierta; no se afectó el efectivo.'));
    }

    public function edit(int $id)
    {
        if ($denied = require_perm('expenses.edit')) {
            return $denied;
        }

        $gasto = $this->model->find($id);
        if ($gasto === null) {
            return redirect()->to('/gastos')->with('flash-error', 'Gasto no encontrado.');
        }

        $userId = (int) (current_user()['id'] ?? 0);

        return $this->view('gastos/form', [
            'title'      => 'Editar gasto',
            'gasto'      => $gasto,
            'categories' => (new ExpenseCategoryModel())->activeList(),
            'suppliers'  => (new SupplierModel())->activeList(),
            'open'       => (new CashRegisterModel())->openFor($userId),
        ]);
    }

    public function update(int $id)
    {
        if ($denied = require_perm('expenses.edit')) {
            return $denied;
        }

        $gasto = $this->model->find($id);
        if ($gasto === null) {
            return redirect()->to('/gastos')->with('flash-error', 'Gasto no encontrado.');
        }

        if (! $this->validate([
            'category_id'  => 'required|is_natural_no_zero',
            'description'  => 'required|max_length[255]',
            'amount'       => 'required|decimal|greater_than[0]',
            'expense_date' => 'required|valid_date',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $amount  = round((float) $this->request->getPost('amount'), 2);
        $concept = trim((string) $this->request->getPost('description'));

        $db = \Config\Database::connect();
        $db->transStart();

        $ok = $this->model->update($id, [
            'category_id'  => (int) $this->request->getPost('category_id'),
            'supplier_id'  => $this->request->getPost('supplier_id') ? (int) $this->request->getPost('supplier_id') : null,
            'description'  => $concept,
            'amount'       => $amount,
            'expense_date' => $this->request->getPost('expense_date'),
            'note'         => $this->request->getPost('note') ?: null,
        ]);

        if ($ok && ! empty($gasto['cash_movement_id'])) {
            $db->table('cash_movements')->where('id', (int) $gasto['cash_movement_id'])->update([
                'concept' => mb_substr('Gasto: ' . $concept, 0, 255),
                'amount'  => $amount,
            ]);
        }

        $db->transComplete();

        if (! $ok || $db->transStatus() === false) {
            return redirect()->back()->withInput()->with('flash-error', 'No se pudo actualizar el gasto.');
        }

        (new AuditService())->recordAction('update', 'expenses', 'expenses', $id);

        return redirect()->to('/gastos')->with('flash-success', 'Gasto actualizado.');
    }

    public function delete(int $id)
    {
        if ($denied = require_perm('expenses.delete')) {
            return $denied;
        }

        $gasto = $this->model->find($id);
        if ($gasto === null) {
            return redirect()->to('/gastos')->with('flash-error', 'Gasto no encontrado.');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $ok = $this->model->delete($id);

        if ($ok && ! empty($gasto['cash_movement_id'])) {
            $db->table('cash_movements')->where('id', (int) $gasto['cash_movement_id'])->delete();
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->to('/gastos')->with('flash-error', 'No se pudo eliminar el gasto.');
        }

        (new AuditService())->recordAction('delete', 'expenses', 'expenses', $id);

        return redirect()->to('/gastos')->with('flash-success', 'Gasto eliminado.');
    }

    /**
     * Registra el egreso en la caja abierta del usuario (si existe).
     * Devuelve el id del movimiento creado o 0.
     */
    protected function registerInCash(int $userId, string $concept, float $amount, int $expenseId): int
    {
        $register = (new CashRegisterModel())->openFor($userId);
        if ($register === null) {
            return 0;
        }

        (new CashRegisterModel())->addMovement(
            (int) $register['id'],
            $userId,
            'egreso',
            'Gasto: ' . $concept,
            $amount,
            'expense',
            $expenseId
        );

        return (int) \Config\Database::connect()->insertID();
    }

    protected function todayTotal(): float
    {
        $row = $this->model->selectSum('amount', 't')
            ->where('expense_date', date('Y-m-d'))
            ->get()->getRowArray();

        return (float) ($row['t'] ?? 0);
    }

    protected function modelTotal(): float
    {
        $row = $this->model->selectSum('amount', 't')->get()->getRowArray();

        return (float) ($row['t'] ?? 0);
    }
}