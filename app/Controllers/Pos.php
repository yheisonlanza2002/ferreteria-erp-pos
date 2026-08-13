<?php

namespace App\Controllers;

use App\Models\AuditModel;
use App\Models\CashRegisterModel;
use App\Models\CustomerModel;
use App\Models\PaymentMethodModel;
use App\Models\ProductModel;
use App\Models\ProductStockModel;
use App\Models\ProductUnitModel;
use App\Models\WarehouseModel;
use App\Services\VentaService;

class Pos extends BaseController
{
    protected ProductModel $products;
    protected ProductStockModel $stock;
    protected ProductUnitModel $productUnits;
    protected WarehouseModel $warehouses;
    protected CustomerModel $customers;
    protected PaymentMethodModel $paymentMethods;
    protected CashRegisterModel $cashRegisters;

    public function __construct()
    {
        $this->products       = new ProductModel();
        $this->stock          = new ProductStockModel();
        $this->productUnits   = new ProductUnitModel();
        $this->warehouses     = new WarehouseModel();
        $this->customers      = new CustomerModel();
        $this->paymentMethods = new PaymentMethodModel();
        $this->cashRegisters  = new CashRegisterModel();
    }

    public function index()
    {
        if ($denied = require_perm('pos.access')) {
            return $denied;
        }

        $user    = (int) (current_user()['id'] ?? 0);
        $register = $this->cashRegisters->openFor($user);

        return $this->view('pos/index', [
            'title'         => 'Punto de venta (POS)',
            'subtitle'      => 'Registra ventas con carrito en tiempo real.',
            'warehouses'    => $this->warehouses->activeList(),
            'customers'     => $this->customers->activeList(300),
            'methods'       => $this->paymentMethods->activeList(),
            'register'      => $register,
        ]);
    }

    /**
     * Búsqueda de productos para el POS (JSON): por código, código de barras o nombre.
     */
    public function buscar()
    {
        if (! current_user()) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'No autorizado']);
        }

        $q        = trim((string) $this->request->getGet('q'));
        $warehouse = (int) $this->request->getGet('warehouse_id');
        $rows = $q === '' ? [] : $this->products->searchForPos($q, 25);

        $out = [];
        foreach ($rows as $p) {
            $units     = $this->productUnits->forProduct((int) $p['id']);
            $baseStock = $warehouse > 0
                ? $this->stock->stockAt((int) $p['id'], $warehouse)
                : 0.0;

            $presentations = [];
            foreach ($units as $u) {
                $presentations[] = [
                    'unit_id'     => (int) $u['unit_id'],
                    'abbr'        => $u['unit_abbr'],
                    'factor'      => (float) $u['factor'],
                    'sale_price'  => (float) ($u['sale_price'] > 0 ? $u['sale_price'] : $p['sale_price']),
                    'stock_units' => $baseStock / (float) $u['factor'],
                ];
            }

            $out[] = [
                'id'           => (int) $p['id'],
                'code'         => $p['code'],
                'name'         => $p['name'],
                'sale_price'   => (float) $p['sale_price'],
                'base_unit_id' => (int) $p['base_unit_id'],
                'tax_rate'     => (float) ($p['impuesto_rate'] ?? 0),
                'stock_base'   => $baseStock,
                'image'        => ! empty($p['image']) ? base_url($p['image']) : '',
                'presentations'=> $presentations,
            ];
        }

        return $this->response->setJSON($out);
    }

    /**
     * Alta rápida de cliente desde el POS (JSON).
     */
    public function altaCliente()
    {
        if (! user_can('customers.create')) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Sin permiso']);
        }

        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'El nombre es obligatorio']);
        }

        $id = (int) $this->customers->insert([
            'document_type'   => $this->request->getPost('document_type') ?: 'OTRO',
            'document_number' => $this->request->getPost('document_number') ?: null,
            'name'            => mb_substr($name, 0, 200),
            'phone'           => $this->request->getPost('phone') ?: null,
            'is_credit'       => $this->request->getPost('is_credit') ? 1 : 0,
            'credit_limit'    => (float) ($this->request->getPost('credit_limit') ?? 0),
            'is_active'       => 1,
            'balance'         => 0,
        ]);

        (new AuditService())->recordAction('create', 'customers', 'customers', $id);

        return $this->response->setJSON(['ok' => true, 'id' => $id, 'name' => $name]);
    }

    /**
     * Procesa la venta desde el POS.
     */
    public function cobrar()
    {
        if ($denied = require_perm('pos.charge')) {
            return $denied;
        }

        $user = (int) (current_user()['id'] ?? 0);

        $lines = [];
        foreach ((array) $this->request->getPost('items') as $item) {
            $lines[] = [
                'product_id'   => (int) ($item['product_id'] ?? 0),
                'unit_id'      => (int) ($item['unit_id'] ?? 0),
                'warehouse_id' => (int) ($item['warehouse_id'] ?? 0),
                'quantity'     => (float) ($item['quantity'] ?? 0),
            ];
        }

        $payments = [];
        foreach ((array) $this->request->getPost('payments') as $payment) {
            $payments[] = [
                'method_id' => (int) ($payment['method_id'] ?? 0),
                'amount'    => (float) ($payment['amount'] ?? 0),
                'reference' => $payment['reference'] ?? null,
            ];
        }

        $service = new VentaService();
        $result  = $service->crear($user, $lines, [
            'customer_id'       => (int) $this->request->getPost('customer_id'),
            'discount_percent'  => (float) $this->request->getPost('discount_percent'),
            'payments'          => $payments,
            'notes'             => $this->request->getPost('notes'),
            'register_id'       => (int) $this->request->getPost('register_id'),
        ]);

        if ($result['ok'] === false) {
            return $this->response->setStatusCode(422)
                ->setJSON(['ok' => false, 'error' => $result['error']]);
        }

        return $this->response->setJSON([
            'ok'     => true,
            'sale_id' => $result['sale_id'],
            'invoice' => $result['invoice'],
            'url'     => base_url('ventas/' . $result['sale_id']),
        ]);
    }
}