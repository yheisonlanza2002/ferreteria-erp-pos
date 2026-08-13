<?php

namespace App\Controllers;

use App\Models\CustomerModel;
use App\Models\ProductUnitModel;
use App\Models\PurchaseItemModel;
use App\Models\PurchaseModel;
use App\Models\ReturnModel;
use App\Models\SaleItemModel;
use App\Models\SaleModel;
use App\Models\SupplierModel;
use App\Models\WarehouseModel;
use App\Services\DevolucionService;

class Devoluciones extends BaseController
{
    protected ReturnModel $model;

    public function __construct()
    {
        $this->model = new ReturnModel();
    }

    public function index()
    {
        if ($denied = require_perm('returns.view')) {
            return $denied;
        }

        $this->model->pager = service('pager');

        $filters = [
            'q'      => trim((string) $this->request->getGet('q')),
            'type'   => $this->request->getGet('type'),
            'status' => $this->request->getGet('status'),
            'from'   => $this->request->getGet('from'),
            'to'     => $this->request->getGet('to'),
        ];

        return $this->view('devoluciones/index', [
            'title'        => 'Devoluciones',
            'subtitle'     => 'Devoluciones de ventas y compras.',
            'devoluciones' => $this->model->paginateWithRelations(15, $filters),
            'pager'        => $this->model->pager,
            'filters'      => $filters,
        ]);
    }

    /**
     * Formulario para registrar una devolución (venta o compra).
     */
    public function nueva()
    {
        if ($denied = require_perm('returns.create')) {
            return $denied;
        }

        $tipo = $this->request->getGet('tipo') === 'purchase' ? 'purchase' : 'sale';

        $ventas   = [];
        $compras  = [];
        $document = null;
        $items    = [];

        if ($tipo === 'purchase') {
            $compras = db_connect()->table('purchases p')
                ->select('p.*, s.company_name AS proveedor')
                ->join('suppliers s', 's.id = p.supplier_id', 'left')
                ->where('p.status', 'received')
                ->orderBy('p.id', 'DESC')
                ->limit(100)
                ->get()
                ->getResultArray();
            $docId   = (int) $this->request->getGet('purchase_id');
            if ($docId > 0) {
                $document = (new PurchaseModel())->withData($docId);
                if ($document !== null) {
                    $items = $this->availableForPurchase($document);
                }
            }
        } else {
            $ventas = db_connect()->table('sales s')
                ->select('s.*, c.name AS cliente')
                ->join('customers c', 'c.id = s.customer_id', 'left')
                ->where('s.status', 'completed')
                ->orderBy('s.id', 'DESC')
                ->limit(100)
                ->get()
                ->getResultArray();
            $docId  = (int) $this->request->getGet('sale_id');
            if ($docId > 0) {
                $document = (new SaleModel())->withData($docId);
                if ($document !== null) {
                    $items = $this->availableForSale($document);
                }
            }
        }

        return $this->view('devoluciones/nueva', [
            'title'    => 'Nueva devolución',
            'subtitle' => $tipo === 'purchase' ? 'Devuelve mercancía de una compra al proveedor.' : 'Devuelve productos de una venta y reingresa el stock.',
            'tipo'     => $tipo,
            'ventas'   => $ventas,
            'compras'  => $compras,
            'document' => $document,
            'items'    => $items,
            'warehouses' => (new WarehouseModel())->activeList(),
        ]);
    }

    public function guardar()
    {
        if ($denied = require_perm('returns.create')) {
            return $denied;
        }

        $user    = (int) (current_user()['id'] ?? 0);
        $tipo    = $this->request->getPost('tipo') === 'purchase' ? 'purchase' : 'sale';
        $reason  = trim((string) $this->request->getPost('reason'));
        $lines   = [];

        $productIds = $this->request->getPost('product_id');
        $unitIds    = $this->request->getPost('unit_id');
        $quantities = $this->request->getPost('quantity');

        if (is_array($productIds)) {
            foreach ($productIds as $i => $pid) {
                $qty = (float) ($quantities[$i] ?? 0);
                if ((int) $pid <= 0 || $qty <= 0) {
                    continue;
                }
                $lines[] = [
                    'product_id' => (int) $pid,
                    'unit_id'    => (int) ($unitIds[$i] ?? 0),
                    'quantity'   => $qty,
                ];
            }
        }

        $service = new DevolucionService();

        $result = $tipo === 'purchase'
            ? $service->devolverCompra($user, (int) $this->request->getPost('purchase_id'), $lines, $reason ?: null)
            : $service->devolverVenta($user, (int) $this->request->getPost('sale_id'), $lines, (int) $this->request->getPost('warehouse_id') ?: null, $reason ?: null);

        if ($result['ok'] !== true) {
            return redirect()->back()->withInput()->with('flash-error', $result['error']);
        }

        return redirect()->to('/devoluciones/' . $result['id'])
            ->with('flash-success', 'Devolución ' . $result['code'] . ' registrada correctamente.');
    }

    public function detalle(int $id)
    {
        if ($denied = require_perm('returns.view')) {
            return $denied;
        }

        $devolucion = $this->model->withData($id);
        if ($devolucion === null) {
            return redirect()->to('/devoluciones')->with('flash-error', 'Devolución no encontrada.');
        }

        return $this->view('devoluciones/detalle', [
            'title'      => 'Devolución ' . $devolucion['code'],
            'subtitle'   => 'Detalle de la devolución.',
            'devolucion' => $devolucion,
        ]);
    }

    /**
     * Ítems de una venta con la cantidad disponible para devolver.
     */
    protected function availableForSale(array $sale): array
    {
        $items          = $sale['items'];
        $alreadyReturned = $this->returnedBase('sale', (int) $sale['id']);
        $out            = [];

        foreach ($items as $it) {
            $soldBase = (float) $it['base_quantity'];
            $soldQty  = (float) $it['quantity'];
            $key      = (int) $it['product_id'] . ':' . (int) $it['unit_id'];
            $returned = (float) ($alreadyReturned[$key] ?? 0);
            $availBase = max(0, $soldBase - $returned);
            $factor    = $soldQty > 0 ? $soldBase / $soldQty : 1;
            $availQty  = $factor > 0 ? $availBase / $factor : 0;

            $out[] = [
                'product_id'   => (int) $it['product_id'],
                'unit_id'      => (int) $it['unit_id'],
                'product_name' => $it['product_name'],
                'product_code' => $it['product_code'],
                'unit_abbr'    => $it['unit_abbr'],
                'sold_qty'     => $soldQty,
                'avail_qty'    => round($availQty, 4),
                'avail_base'   => round($availBase, 4),
                'unit_price'   => (float) $it['unit_price'],
                'warehouse_id' => (int) $it['warehouse_id'],
            ];
        }

        return $out;
    }

    /**
     * Ítems de una compra con la cantidad disponible para devolver.
     */
    protected function availableForPurchase(array $purchase): array
    {
        $items           = $purchase['items'];
        $alreadyReturned = $this->returnedBase('purchase', (int) $purchase['id']);
        $out             = [];

        foreach ($items as $it) {
            $boughtBase = (float) $it['base_quantity'];
            $boughtQty  = (float) $it['quantity'];
            $key        = (int) $it['product_id'] . ':' . (int) $it['unit_id'];
            $returned   = (float) ($alreadyReturned[$key] ?? 0);
            $availBase  = max(0, $boughtBase - $returned);
            $factor     = $boughtQty > 0 ? $boughtBase / $boughtQty : 1;
            $availQty   = $factor > 0 ? $availBase / $factor : 0;

            $out[] = [
                'product_id'   => (int) $it['product_id'],
                'unit_id'      => (int) $it['unit_id'],
                'product_name' => $it['product_name'],
                'product_code' => $it['product_code'],
                'unit_abbr'    => $it['unit_abbr'],
                'sold_qty'     => $boughtQty,
                'avail_qty'    => round($availQty, 4),
                'avail_base'   => round($availBase, 4),
                'unit_price'   => (float) $it['unit_price'],
                'warehouse_id' => (int) $purchase['warehouse_id'],
            ];
        }

        return $out;
    }

    /**
     * Cantidades base ya devueltas por producto+unit de un documento.
     */
    protected function returnedBase(string $type, int $docId): array
    {
        $rows = db_connect()->table('return_items ri')
            ->select('ri.product_id, ri.unit_id, COALESCE(SUM(ri.base_quantity),0) AS total')
            ->join('returns r', 'r.id = ri.return_id')
            ->where('r.type', $type)
            ->where($type === 'sale' ? 'r.sale_id' : 'r.purchase_id', $docId)
            ->where('r.status', 'completed')
            ->groupBy('ri.product_id, ri.unit_id')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[$row['product_id'] . ':' . $row['unit_id']] = (float) $row['total'];
        }

        return $map;
    }
}
