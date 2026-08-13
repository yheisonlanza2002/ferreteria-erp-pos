<?php

namespace App\Controllers;

use App\Models\SupplierModel;
use App\Models\WarehouseModel;
use App\Services\CompraService;

class Reaprovisionar extends BaseController
{
    /**
     * Lista de productos con stock por debajo del mínimo y sugiere cantidades
     * de compra (max_stock − actual, usando la unidad base).
     */
    public function index()
    {
        if ($denied = require_perm('purchases.create')) {
            return $denied;
        }

        $warehouseId = (int) $this->request->getGet('warehouse_id');
        $rows        = $this->stockBajo($warehouseId);

        $bajoStock = [];
        foreach ($rows as $r) {
            $stock = (float) $r['stock'];
            $min   = (float) ($r['min_stock'] ?? 0);
            $max   = (float) ($r['max_stock'] ?? 0);

            // Cantidad sugerida: llenar hasta max_stock; si no hay tope, 2× el mínimo.
            if ($max > 0 && $max > $stock) {
                $sugerido = ceil($max - $stock);
            } else {
                $sugerido = max(0, ceil(max($min * 2, $min + 1) - $stock));
            }

            $bajoStock[] = [
                'id'           => (int) $r['id'],
                'code'         => $r['code'],
                'name'         => $r['name'],
                'unidad'       => $r['unidad'],
                'stock'        => $stock,
                'min_stock'    => $min,
                'max_stock'    => $max,
                'sugerido'     => $sugerido,
                'proveedor_sugerido' => $this->proveedorSugerido((int) $r['id']),
            ];
        }

        return $this->view('reaprovisionar/index', [
            'title'      => 'Reaprovisionamiento',
            'subtitle'   => 'Sugerencia de compra a partir del stock mínimo.',
            'bajoStock'  => $bajoStock,
            'warehouses' => (new WarehouseModel())->activeList(),
            'suppliers'  => (new SupplierModel())->activeList(),
            'warehouse_id' => $warehouseId,
        ]);
    }

    /**
     * Genera una orden de compra con los productos seleccionados.
     */
    public function generar()
    {
        if ($denied = require_perm('purchases.create')) {
            return $denied;
        }

        $user       = (int) (current_user()['id'] ?? 0);
        $supplierId = (int) $this->request->getPost('supplier_id');
        $warehouseId = (int) $this->request->getPost('warehouse_id');
        $productIds = (array) $this->request->getPost('product_id');
        $quantities = (array) $this->request->getPost('quantity');

        $lines = [];
        foreach ($productIds as $i => $pid) {
            $pid = (int) $pid;
            if ($pid <= 0) {
                continue;
            }
            $qty = $quantities[$pid] ?? $quantities[$i] ?? 0;
            $lines[] = [
                'product_id' => $pid,
                'unit_id'    => (int) ($this->baseUnitId($pid) ?: 0),
                'quantity'   => (float) $qty,
            ];
        }

        if (empty($lines)) {
            return redirect()->back()->withInput()
                ->with('flash-error', 'Selecciona al menos un producto a reaprovisionar.');
        }

        $result = (new CompraService())->crearOrden($user, $supplierId, $warehouseId, $lines, [
            'expected_date'    => $this->request->getPost('expected_date') ?: null,
            'discount_percent' => (float) $this->request->getPost('discount_percent'),
            'notes'            => $this->request->getPost('notes') ?: null,
        ]);

        if ($result['ok'] !== true) {
            return redirect()->back()->withInput()
                ->with('flash-error', $result['error']);
        }

        return redirect()->to('/ordenes-compra/' . $result['id'])
            ->with('flash-success', 'Orden ' . $result['order_number'] . ' generada desde la sugerencia de compra.');
    }

    /**
     * Productos con stock < min_stock (unidad base), opcional por bodega.
     */
    protected function stockBajo(int $warehouseId): array
    {
        $qb = db_connect()->table('products p')
            ->select('p.id, p.code, p.name, p.min_stock, p.max_stock, u.abbreviation AS unidad,
                      COALESCE(SUM(ps.quantity),0) AS stock')
            ->join('units u', 'u.id = p.base_unit_id', 'left')
            ->join('product_stock ps', 'ps.product_id = p.id', 'left')
            ->where('p.type', 'product')
            ->where('p.is_active', 1);

        if ($warehouseId > 0) {
            $qb->where('ps.warehouse_id', $warehouseId);
        }

        return $qb->groupBy('p.id, p.code, p.name, p.min_stock, p.max_stock, u.abbreviation')
            ->having('stock < p.min_stock', null, false)
            ->orderBy('(p.min_stock - COALESCE(SUM(ps.quantity),0))', 'DESC', false)
            ->get()
            ->getResultArray();
    }

    /**
     * Unidad base del producto (factor 1) para la línea de orden de compra.
     */
    protected function baseUnitId(int $productId): int
    {
        $row = db_connect()->table('products')->select('base_unit_id')->where('id', $productId)->get()->getRowArray();

        return $row ? (int) $row['base_unit_id'] : 0;
    }

    /**
     * Proveedor que más ha surtido ese producto según el historial de compras.
     */
    protected function proveedorSugerido(int $productId): ?int
    {
        $row = db_connect()->table('purchase_items pi')
            ->select('p.supplier_id AS proveedor_id, COUNT(*) AS n')
            ->join('purchases p', 'p.id = pi.purchase_id')
            ->where('pi.product_id', $productId)
            ->where('p.status', 'received')
            ->groupBy('p.supplier_id')
            ->orderBy('n', 'DESC')
            ->get(1)
            ->getRowArray();

        return $row ? (int) $row['proveedor_id'] : null;
    }
}