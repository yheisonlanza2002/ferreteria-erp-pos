<?php

namespace App\Controllers;

use App\Models\ProductModel;
use App\Models\PurchaseOrderModel;
use App\Models\SupplierModel;
use App\Models\WarehouseModel;
use App\Services\CompraService;

class OrdenesCompra extends BaseController
{
    protected PurchaseOrderModel $model;

    public function __construct()
    {
        $this->model = new PurchaseOrderModel();
    }

    public function index()
    {
        if ($denied = require_perm('purchase_orders.view')) {
            return $denied;
        }

        $this->model->pager = service('pager');
        $filters = [
            'q'           => trim((string) $this->request->getGet('q')),
            'status'      => $this->request->getGet('status'),
            'supplier_id' => (int) $this->request->getGet('supplier_id'),
        ];

        $ordenes = $this->model->paginateWithRelations(15, $filters);

        return $this->view('ordenes-compra/index', [
            'title'      => 'Órdenes de compra',
            'subtitle'   => 'Solicitudes a proveedores, aprobación y recepción.',
            'ordenes'    => $ordenes,
            'pager'      => $this->model->pager,
            'filters'    => $filters,
            'suppliers'  => (new SupplierModel())->activeList(),
        ]);
    }

    public function create()
    {
        if ($denied = require_perm('purchase_orders.create')) {
            return $denied;
        }

        return $this->view('ordenes-compra/form', [
            'title'      => 'Nueva orden de compra',
            'orden'      => [],
            'suppliers'  => (new SupplierModel())->activeList(),
            'warehouses' => (new WarehouseModel())->activeList(),
            'catalogo'   => $this->catalogo(),
        ]);
    }

    public function store()
    {
        if ($denied = require_perm('purchase_orders.create')) {
            return $denied;
        }

        $user = (int) (current_user()['id'] ?? 0);

        $result = (new CompraService())->crearOrden(
            $user,
            (int) $this->request->getPost('supplier_id'),
            (int) $this->request->getPost('warehouse_id'),
            $this->linesFromPost(),
            [
                'discount_percent' => (float) $this->request->getPost('discount_percent'),
                'expected_date'    => $this->request->getPost('expected_date'),
                'notes'            => $this->request->getPost('notes'),
            ]
        );

        if ($result['ok'] !== true) {
            return redirect()->back()->withInput()->with('flash-error', $result['error']);
        }

        return redirect()->to('/ordenes-compra/' . $result['id'])
            ->with('flash-success', 'Orden ' . $result['order_number'] . ' creada.');
    }

    public function edit(int $id)
    {
        if ($denied = require_perm('purchase_orders.edit')) {
            return $denied;
        }

        $orden = $this->model->withData($id);
        if ($orden === null) {
            return redirect()->to('/ordenes-compra')->with('flash-error', 'Orden no encontrada.');
        }

        if ($orden['status'] !== 'pending') {
            return redirect()->to('/ordenes-compra/' . $id)->with('flash-error', 'Solo se editan órdenes pendientes.');
        }

        return $this->view('ordenes-compra/form', [
            'title'      => 'Editar orden ' . $orden['order_number'],
            'orden'      => $orden,
            'suppliers'  => (new SupplierModel())->activeList(),
            'warehouses' => (new WarehouseModel())->activeList(),
            'catalogo'   => $this->catalogo(),
        ]);
    }

    public function update(int $id)
    {
        if ($denied = require_perm('purchase_orders.edit')) {
            return $denied;
        }

        $result = (new CompraService())->editarOrden(
            $id,
            (int) $this->request->getPost('supplier_id'),
            (int) $this->request->getPost('warehouse_id'),
            $this->linesFromPost(),
            [
                'discount_percent' => (float) $this->request->getPost('discount_percent'),
                'expected_date'    => $this->request->getPost('expected_date'),
                'notes'            => $this->request->getPost('notes'),
            ]
        );

        if ($result['ok'] !== true) {
            return redirect()->back()->withInput()->with('flash-error', $result['error']);
        }

        return redirect()->to('/ordenes-compra/' . $id)->with('flash-success', 'Orden actualizada.');
    }

    public function delete(int $id)
    {
        if ($denied = require_perm('purchase_orders.delete')) {
            return $denied;
        }

        $result = (new CompraService())->eliminarOrden($id);

        return $result['ok'] === true
            ? redirect()->to('/ordenes-compra')->with('flash-success', 'Orden eliminada.')
            : redirect()->back()->with('flash-error', $result['error']);
    }

    public function detalle(int $id)
    {
        if ($denied = require_perm('purchase_orders.view')) {
            return $denied;
        }

        $orden = $this->model->withData($id);
        if ($orden === null) {
            return redirect()->to('/ordenes-compra')->with('flash-error', 'Orden no encontrada.');
        }

        return $this->view('ordenes-compra/detalle', [
            'title'    => 'Orden ' . $orden['order_number'],
            'subtitle' => 'Detalle de la orden de compra.',
            'orden'    => $orden,
        ]);
    }

    public function aprobar(int $id)
    {
        if ($denied = require_perm('purchase_orders.approve')) {
            return $denied;
        }

        $result = (new CompraService())->aprobarOrden($id);

        return $result['ok'] === true
            ? redirect()->to('/ordenes-compra/' . $id)->with('flash-success', 'Orden aprobada. Ya puedes recibir la mercancía.')
            : redirect()->back()->with('flash-error', $result['error']);
    }

    /**
     * Catálogo para el selector de productos de los formularios:
     * product_id → unidades, factor y precios de compra.
     */
    protected function catalogo(): array
    {
        $out = [];
        $products = (new ProductModel())
            ->where('is_active', 1)
            ->where('type', 'product')
            ->orderBy('name', 'ASC')
            ->findAll();

        foreach ($products as $p) {
            $units = [];
            foreach ((new \App\Models\ProductUnitModel())->forProduct((int) $p['id']) as $u) {
                $units[] = [
                    'unit_id'       => (int) $u['unit_id'],
                    'abbr'          => $u['unit_abbr'],
                    'factor'        => (float) $u['factor'],
                    'purchase_price'=> (float) ($u['purchase_price'] > 0 ? $u['purchase_price'] : $p['purchase_price']),
                ];
            }

            $out[(int) $p['id']] = [
                'id'            => (int) $p['id'],
                'code'          => $p['code'],
                'name'          => $p['name'],
                'tax_rate'      => (float) ($p['impuesto_rate'] ?? 0),
                'purchase_price'=> (float) $p['purchase_price'],
                'units'         => $units,
            ];
        }

        return $out;
    }

    /**
     * Líneas enviadas por los formularios (name="" o filas dinámicas).
     */
    protected function linesFromPost(): array
    {
        $lines = [];
        $productIds = $this->request->getPost('product_id');
        $unitIds    = $this->request->getPost('unit_id');
        $quantities = $this->request->getPost('quantity');
        $prices     = $this->request->getPost('unit_price');

        if (! is_array($productIds)) {
            return $lines;
        }

        foreach ($productIds as $i => $pid) {
            if ((int) $pid <= 0) {
                continue;
            }

            $lines[] = [
                'product_id' => (int) $pid,
                'unit_id'    => (int) ($unitIds[$i] ?? 0),
                'quantity'   => (float) ($quantities[$i] ?? 0),
                'unit_price' => (float) ($prices[$i] ?? 0),
            ];
        }

        return $lines;
    }
}