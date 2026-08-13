<?php

namespace App\Controllers;

use App\Models\CashMovementModel;
use App\Models\CashRegisterModel;
use App\Models\WarehouseModel;
use App\Services\CajaService;

class Caja extends BaseController
{
    protected CashRegisterModel $model;

    public function __construct()
    {
        $this->model = new CashRegisterModel();
    }

    public function index()
    {
        if ($denied = require_perm('cash.view')) {
            return $denied;
        }

        $userId  = (int) (current_user()['id'] ?? 0);
        $open    = $this->model->openFor($userId);
        $openReg = null;

        if ($open !== null) {
            $openReg = $this->model->withData((int) $open['id']);
        }

        $this->model->pager = service('pager');
        $filters = [
            'status' => $this->request->getGet('status'),
            'from'   => $this->request->getGet('from'),
            'to'     => $this->request->getGet('to'),
        ];

        $registers = $this->model->paginateWithRelations(15, $filters);
        $ids       = array_map(static fn ($r) => (int) $r['id'], $registers);
        $totals    = (new CashMovementModel())->totalsFor($ids);

        $kpis = [
            'abiertas'      => (new CashRegisterModel())->where('status', 'open')->countAllResults(),
            'ingresos_hoy'  => 0.0,
            'egresos_hoy'   => 0.0,
            'por_arqueo'    => 0,
        ];

        $todayRows = $this->openTotalsToday();
        $kpis['ingresos_hoy'] = $todayRows['ingreso'];
        $kpis['egresos_hoy']  = $todayRows['egreso'];

        return $this->view('caja/index', [
            'title'     => 'Caja',
            'subtitle'  => 'Apertura, movimientos de ingreso/egreso y cierre con arqueo.',
            'open'      => $openReg,
            'registers' => $registers,
            'totals'    => $totals,
            'kpis'      => $kpis,
            'pager'     => $this->model->pager,
            'filters'   => $filters,
            'warehouses'=> (new WarehouseModel())->activeList(),
        ]);
    }

    public function abrir()
    {
        if ($denied = require_perm('cash.open')) {
            return $denied;
        }

        $userId = (int) (current_user()['id'] ?? 0);

        $result = (new CajaService())->abrir(
            $userId,
            $this->request->getPost('warehouse_id') ? (int) $this->request->getPost('warehouse_id') : null,
            (float) $this->request->getPost('initial_amount'),
            $this->request->getPost('note') ?: null
        );

        return $result['ok'] === true
            ? redirect()->to('/caja')->with('flash-success', 'Caja abierta con $' . number_format((float) $this->request->getPost('initial_amount'), 0, ',', '.') . ' de saldo inicial.')
            : redirect()->back()->with('flash-error', $result['error']);
    }

    public function movimiento()
    {
        if ($denied = require_perm('cash.move')) {
            return $denied;
        }

        $userId     = (int) (current_user()['id'] ?? 0);
        $registerId = (int) $this->request->getPost('cash_register_id');
        $type       = $this->request->getPost('type') === 'egreso' ? 'egreso' : 'ingreso';

        $result = (new CajaService())->movimiento(
            $userId,
            $registerId,
            $type,
            trim((string) $this->request->getPost('concept')),
            (float) $this->request->getPost('amount')
        );

        return $result['ok'] === true
            ? redirect()->back()->with('flash-success', 'Movimiento registrado.')
            : redirect()->back()->with('flash-error', $result['error']);
    }

    public function cerrar()
    {
        if ($denied = require_perm('cash.close')) {
            return $denied;
        }

        $userId     = (int) (current_user()['id'] ?? 0);
        $registerId = (int) $this->request->getPost('cash_register_id');

        $result = (new CajaService())->cerrar(
            $userId,
            $registerId,
            (float) $this->request->getPost('real_amount'),
            $this->request->getPost('note') ?: null
        );

        if ($result['ok'] !== true) {
            return redirect()->back()->with('flash-error', $result['error']);
        }

        $diff = (float) $result['difference'];
        $msg  = 'Caja cerrada. Arqueo: esperado $' . number_format((float) $result['expected'], 2, ',', '.')
            . ', diferencia ' . ($diff >= 0 ? '+' : '') . '$' . number_format($diff, 2, ',', '.');

        return redirect()->to('/caja')->with('flash-success', $msg);
    }

    public function detalle(int $id)
    {
        if ($denied = require_perm('cash.view')) {
            return $denied;
        }

        $caja = $this->model->withData($id);
        if ($caja === null) {
            return redirect()->to('/caja')->with('flash-error', 'Caja no encontrada.');
        }

        return $this->view('caja/detalle', [
            'title'    => 'Caja #' . $caja['id'],
            'subtitle' => 'Detalle de movimientos y arqueo de la caja.',
            'caja'     => $caja,
        ]);
    }

    /**
     * Totales de ingreso/egreso de hoy (todas las cajas abiertas hoy).
     */
    protected function openTotalsToday(): array
    {
        $out = ['ingreso' => 0.0, 'egreso' => 0.0];

        $rows = (new CashMovementModel())
            ->where('DATE(created_at)', date('Y-m-d'))
            ->findAll();

        foreach ($rows as $row) {
            $out[$row['type']] += (float) $row['amount'];
        }

        return $out;
    }
}