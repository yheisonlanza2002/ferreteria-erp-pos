<?php

namespace App\Controllers;

use App\Models\PaymentMethodModel;
use App\Models\PurchaseModel;
use App\Models\PurchaseOrderModel;
use App\Models\SupplierModel;
use App\Models\WarehouseModel;
use App\Services\CompraService;

class Compras extends BaseController
{
    protected PurchaseModel $model;

    public function __construct()
    {
        $this->model = new PurchaseModel();
    }

    public function index()
    {
        if ($denied = require_perm('purchases.view')) {
            return $denied;
        }

        $this->model->pager = service('pager');
        $filters = [
            'q'              => trim((string) $this->request->getGet('q')),
            'status'         => $this->request->getGet('status'),
            'payment_status' => $this->request->getGet('payment_status'),
            'supplier_id'    => (int) $this->request->getGet('supplier_id'),
            'from'           => $this->request->getGet('from'),
            'to'             => $this->request->getGet('to'),
        ];

        $compras = $this->model->paginateWithRelations(15, $filters);

        return $this->view('compras/index', [
            'title'     => 'Compras',
            'subtitle'  => 'Facturas de compra, recepción de mercancía y cuentas por pagar.',
            'compras'   => $compras,
            'pager'     => $this->model->pager,
            'filters'   => $filters,
            'suppliers' => (new SupplierModel())->activeList(),
        ]);
    }

    /**
     * Formulario de compra directa (sin orden previa).
     */
    public function nueva()
    {
        if ($denied = require_perm('purchases.create')) {
            return $denied;
        }

        return $this->view('compras/form', [
            'title'     => 'Nueva compra directa',
            'compra'    => [],
            'suppliers' => (new SupplierModel())->activeList(),
            'warehouses'=> (new WarehouseModel())->activeList(),
            'methods'   => (new PaymentMethodModel())->activeList(),
            'catalogo'  => $this->catalogo(),
        ]);
    }

    public function guardar()
    {
        if ($denied = require_perm('purchases.create')) {
            return $denied;
        }

        $user = (int) (current_user()['id'] ?? 0);

        $result = (new CompraService())->recibir($user, $this->linesFromPost(), [
            'supplier_id'       => (int) $this->request->getPost('supplier_id'),
            'warehouse_id'      => (int) $this->request->getPost('warehouse_id'),
            'discount_percent'  => (float) $this->request->getPost('discount_percent'),
            'payments'          => $this->paymentsFromPost(),
            'invoice_number'    => trim((string) $this->request->getPost('invoice_number')),
            'notes'             => $this->request->getPost('notes'),
        ]);

        if ($result['ok'] !== true) {
            return redirect()->back()->withInput()->with('flash-error', $result['error']);
        }

        return redirect()->to('/compras/' . $result['id'])
            ->with('flash-success', 'Compra ' . $result['invoice'] . ' registrada con entrada a bodega.');
    }

    /**
     * Formulario de recepción de una orden aprobada.
     */
    public function recibir(int $orderId)
    {
        if ($denied = require_perm('purchases.receive')) {
            return $denied;
        }

        $orden = (new PurchaseOrderModel())->withData($orderId);
        if ($orden === null) {
            return redirect()->to('/ordenes-compra')->with('flash-error', 'Orden no encontrada.');
        }

        if ($orden['status'] !== 'approved') {
            return redirect()->to('/ordenes-compra/' . $orderId)->with('flash-error', 'La orden debe estar aprobada para recibir.');
        }

        return $this->view('compras/recibir', [
            'title'     => 'Recibir orden ' . $orden['order_number'],
            'subtitle'  => 'Registra la entrada de mercancía y el pago inicial.',
            'orden'     => $orden,
            'methods'   => (new PaymentMethodModel())->activeList(),
        ]);
    }

    public function recepcion()
    {
        if ($denied = require_perm('purchases.receive')) {
            return $denied;
        }

        $user  = (int) (current_user()['id'] ?? 0);
        $orderId = (int) $this->request->getPost('order_id');

        $result = (new CompraService())->recibir($user, [], [
            'order_id'          => $orderId,
            'payments'          => $this->paymentsFromPost(),
            'invoice_number'    => trim((string) $this->request->getPost('invoice_number')),
            'notes'             => $this->request->getPost('notes'),
        ]);

        if ($result['ok'] !== true) {
            return redirect()->back()->withInput()->with('flash-error', $result['error']);
        }

        return redirect()->to('/compras/' . $result['id'])
            ->with('flash-success', 'Mercancía recibida — compra ' . $result['invoice'] . ' registrada.');
    }

    public function detalle(int $id)
    {
        if ($denied = require_perm('purchases.view')) {
            return $denied;
        }

        $compra = $this->model->withData($id);
        if ($compra === null) {
            return redirect()->to('/compras')->with('flash-error', 'Compra no encontrada.');
        }

        return $this->view('compras/detalle', [
            'title'       => 'Compra ' . $compra['invoice_number'],
            'subtitle'    => 'Detalle de la compra, pagos y estado.',
            'compra'      => $compra,
            'methods'     => (new PaymentMethodModel())->activeList(),
        ]);
    }

    /**
     * Genera el PDF de la factura/registro de la compra.
     */
    public function imprimir(int $id)
    {
        if ($denied = require_perm('purchases.view')) {
            return $denied;
        }

        $compra = $this->model->withData($id);
        if ($compra === null) {
            return redirect()->to('/compras')->with('flash-error', 'Compra no encontrada.');
        }

        return (new \App\Services\PdfService())->stream('compras/print', [
            'compra' => $compra,
        ], 'compra-' . $compra['invoice_number'] . '.pdf');
    }

    public function registrarPago()
    {
        if ($denied = require_perm('purchases.edit')) {
            return $denied;
        }

        $user = (int) (current_user()['id'] ?? 0);

        $result = (new CompraService())->registrarPago(
            $user,
            (int) $this->request->getPost('purchase_id'),
            (int) $this->request->getPost('payment_method_id'),
            (float) $this->request->getPost('amount'),
            $this->request->getPost('reference') ?: null
        );

        return $result['ok'] === true
            ? redirect()->back()->with('flash-success', 'Pago registrado.')
            : redirect()->back()->with('flash-error', $result['error']);
    }

    public function anular(int $id)
    {
        if ($denied = require_perm('purchases.annul')) {
            return $denied;
        }

        $result = (new CompraService())->anular($id, $this->request->getPost('motivo') ?: null);

        return $result['ok'] === true
            ? redirect()->back()->with('flash-success', 'Compra anulada — stock, pagos y cuentas por pagar revertidos.')
            : redirect()->back()->with('flash-error', $result['error']);
    }

    protected function catalogo(): array
    {
        $out = [];
        $products = (new \App\Models\ProductModel())
            ->where('is_active', 1)
            ->where('type', 'product')
            ->orderBy('name', 'ASC')
            ->findAll();

        foreach ($products as $p) {
            $units = [];
            foreach ((new \App\Models\ProductUnitModel())->forProduct((int) $p['id']) as $u) {
                $units[] = [
                    'unit_id'        => (int) $u['unit_id'],
                    'abbr'           => $u['unit_abbr'],
                    'factor'         => (float) $u['factor'],
                    'purchase_price' => (float) ($u['purchase_price'] > 0 ? $u['purchase_price'] : $p['purchase_price']),
                ];
            }

            $out[(int) $p['id']] = [
                'id'             => (int) $p['id'],
                'code'           => $p['code'],
                'name'           => $p['name'],
                'tax_rate'       => (float) ($p['impuesto_rate'] ?? 0),
                'purchase_price' => (float) $p['purchase_price'],
                'units'          => $units,
            ];
        }

        return $out;
    }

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

    protected function paymentsFromPost(): array
    {
        $payments = [];
        $methodIds = $this->request->getPost('payment_method_id');
        $amounts   = $this->request->getPost('amount');

        if (! is_array($methodIds)) {
            return $payments;
        }

        foreach ($methodIds as $i => $methodId) {
            $amount = (float) ($amounts[$i] ?? 0);
            if ((int) $methodId <= 0 || $amount <= 0) {
                continue;
            }

            $payments[] = [
                'method_id' => (int) $methodId,
                'amount'    => $amount,
                'reference' => null,
            ];
        }

        return $payments;
    }
}