<?php

namespace App\Controllers;

use App\Models\InventoryMovementModel;
use App\Models\ProductModel;
use App\Models\ProductStockModel;
use App\Models\WarehouseModel;
use App\Services\InventarioService;

class Inventario extends BaseController
{
    protected $productModel;
    protected $stockModel;
    protected $movementModel;
    protected $warehouseModel;
    protected $service;

    protected const MOVEMENT_LABELS = [
        'entrada_compra'        => 'Entrada compra',
        'salida_venta'          => 'Salida venta',
        'ajuste'                => 'Ajuste',
        'entrada'               => 'Entrada',
        'salida'                => 'Salida',
        'entrada_devolucion'    => 'Entrada devolución',
        'salida_devolucion'     => 'Salida devolución',
        'transferencia_entrada' => 'Transferencia entrada',
        'transferencia_salida'  => 'Transferencia salida',
        'ajuste_inicial'        => 'Ajuste inicial',
    ];

    public function __construct()
    {
        $this->productModel   = new ProductModel();
        $this->stockModel     = new ProductStockModel();
        $this->movementModel  = new InventoryMovementModel();
        $this->warehouseModel = new WarehouseModel();
        $this->service        = new InventarioService();
    }

    public function index()
    {
        if ($denied = require_perm('inventory.view')) {
            return $denied;
        }

        $filters = [
            'q'             => trim((string) $this->request->getGet('q')),
            'product_id'    => (int) $this->request->getGet('product_id'),
            'warehouse_id'  => (int) $this->request->getGet('warehouse_id'),
            'movement_type' => $this->request->getGet('movement_type'),
            'from'          => $this->request->getGet('from'),
            'to'            => $this->request->getGet('to'),
        ];

        $this->movementModel->pager = service('pager');
        $movements = $this->movementModel->allWithRelations(20, $filters);

        $totals   = $this->stockModel->totals();
        $lowStock = (new ProductModel())->lowStockList((float) ($this->settings['low_stock_threshold'] ?? 15));

        return $this->view('inventario/index', [
            'title'          => 'Inventario',
            'subtitle'       => 'Kardex, movimientos y existencias.',
            'movements'      => $movements,
            'pager'          => $this->movementModel->pager,
            'totals'         => $totals,
            'lowStockCount'  => count($lowStock),
            'lowStock'       => $lowStock,
            'warehouses'     => $this->warehouseModel->activeList(),
            'movementLabels' => self::MOVEMENT_LABELS,
            'filters'        => $filters,
        ]);
    }

    public function entradaForm()
    {
        if ($denied = require_perm('inventory.create')) {
            return $denied;
        }

        return $this->view('inventario/movimiento', [
            'title'       => 'Entrada de mercancía',
            'subtitle'    => 'Aumenta la existencia de un producto en una bodega.',
            'tipo'        => 'entrada',
            'productos'   => $this->activeProductList(),
            'warehouses'  => $this->warehouseModel->activeList(),
        ]);
    }

    public function storeEntrada()
    {
        if ($denied = require_perm('inventory.create')) {
            return $denied;
        }

        $productId   = (int) $this->request->getPost('product_id');
        $warehouseId = (int) $this->request->getPost('warehouse_id');
        $quantity    = (float) $this->request->getPost('quantity');

        if ($this->validateMovement($productId, $warehouseId, $quantity)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->service->entrada(
            $productId,
            $warehouseId,
            $quantity,
            (float) ($this->request->getPost('unit_cost') ?? 0),
            $this->request->getPost('note')
        );

        return redirect()->to('/inventario')->with('flash-success', 'Entrada registrada correctamente.');
    }

    public function salidaForm()
    {
        if ($denied = require_perm('inventory.edit')) {
            return $denied;
        }

        return $this->view('inventario/movimiento', [
            'title'      => 'Salida de mercancía',
            'subtitle'   => 'Disminuye la existencia de un producto en una bodega.',
            'tipo'       => 'salida',
            'productos'  => $this->activeProductList(),
            'warehouses' => $this->warehouseModel->activeList(),
        ]);
    }

    public function storeSalida()
    {
        if ($denied = require_perm('inventory.edit')) {
            return $denied;
        }

        $productId   = (int) $this->request->getPost('product_id');
        $warehouseId = (int) $this->request->getPost('warehouse_id');
        $quantity    = (float) $this->request->getPost('quantity');

        if ($this->validateMovement($productId, $warehouseId, $quantity)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if ($this->stockModel->stockAt($productId, $warehouseId) < $quantity) {
            return redirect()->back()->withInput()->with('flash-error', 'Stock insuficiente para esa salida.');
        }

        $this->service->salida(
            $productId,
            $warehouseId,
            $quantity,
            (float) ($this->request->getPost('unit_cost') ?? 0),
            $this->request->getPost('note')
        );

        return redirect()->to('/inventario')->with('flash-success', 'Salida registrada correctamente.');
    }

    public function ajusteForm()
    {
        if ($denied = require_perm('inventory.adjust')) {
            return $denied;
        }

        return $this->view('inventario/movimiento', [
            'title'       => 'Ajuste de inventario',
            'subtitle'    => 'Corrige la existencia real de un producto en una bodega.',
            'tipo'        => 'ajuste',
            'productos'   => $this->activeProductList(),
            'warehouses'  => $this->warehouseModel->activeList(),
        ]);
    }

    public function storeAjuste()
    {
        if ($denied = require_perm('inventory.adjust')) {
            return $denied;
        }

        $productId   = (int) $this->request->getPost('product_id');
        $warehouseId = (int) $this->request->getPost('warehouse_id');
        $newQuantity = (float) $this->request->getPost('quantity');

        if ($this->validateMovement($productId, $warehouseId, $newQuantity)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $delta = $this->service->ajuste($productId, $warehouseId, $newQuantity, $this->request->getPost('note'));

        if (abs($delta) < 0.0001) {
            return redirect()->back()->with('flash-error', 'La existencia ya es igual al valor indicado.');
        }

        return redirect()->to('/inventario')->with('flash-success', 'Ajuste aplicado (' . number_format($delta, 2) . ' uds.).');
    }

    public function transferenciaForm()
    {
        if ($denied = require_perm('inventory.transfer')) {
            return $denied;
        }

        return $this->view('inventario/transferencia', [
            'title'      => 'Transferencia entre bodegas',
            'subtitle'   => 'Mueve existencias de una bodega a otra.',
            'productos'  => $this->activeProductList(),
            'warehouses' => $this->warehouseModel->activeList(),
        ]);
    }

    public function storeTransferencia()
    {
        if ($denied = require_perm('inventory.transfer')) {
            return $denied;
        }

        $productId = (int) $this->request->getPost('product_id');
        $fromId    = (int) $this->request->getPost('from_warehouse_id');
        $toId      = (int) $this->request->getPost('to_warehouse_id');
        $quantity  = (float) $this->request->getPost('quantity');

        if ($this->validateMovement($productId, $fromId, $quantity, 'from_warehouse_id')) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if ($fromId === $toId) {
            return redirect()->back()->with('flash-error', 'La bodega de origen y destino deben ser diferentes.');
        }

        $ok = $this->service->transferencia($productId, $fromId, $toId, $quantity, $this->request->getPost('note'));

        if ($ok === false) {
            return redirect()->back()->withInput()->with('flash-error', 'Stock insuficiente en la bodega de origen.');
        }

        return redirect()->to('/inventario')->with('flash-success', 'Transferencia registrada.');
    }

    public function kardex(int $productId)
    {
        if ($denied = require_perm('inventory.view')) {
            return $denied;
        }

        $product = $this->productModel->findWithRelations($productId);
        if ($product === null) {
            return redirect()->to('/inventario')->with('flash-error', 'Producto no encontrado.');
        }

        return $this->view('inventario/kardex', [
            'title'          => 'Kardex de ' . $product['name'],
            'producto'       => $product,
            'stockTotal'     => $this->productModel->stock($productId),
            'porBodega'      => $this->stockModel->perWarehouse($productId),
            'movements'      => $this->movementModel->kardex($productId),
            'movementLabels' => self::MOVEMENT_LABELS,
        ]);
    }

    /**
     * Existencia actual de un producto en una bodega, en JSON (usado por los formularios).
     */
    public function stockJson(int $productId, int $warehouseId)
    {
        $product = $this->productModel->findWithRelations($productId);
        if ($product === null) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Producto no encontrado']);
        }

        return $this->response->setJSON([
            'product_id' => $productId,
            'warehouse_id' => $warehouseId,
            'quantity'   => (float) $this->stockModel->stockAt($productId, $warehouseId),
            'unidad'     => $product['unidad_base'] ?? 'U',
        ]);
    }

    // ---------- Helpers ----------

    private function activeProductList(): array
    {
        return $this->productModel->where('is_active', 1)->where('type', 'product')
            ->orderBy('name', 'ASC')->findAll(1000);
    }

    private function validateMovement(int $productId, int $warehouseId, float $quantity, string $warehouseField = 'warehouse_id'): bool
    {
        return ! $this->validate([
            'product_id' => "required|numeric|is_not_unique[products.id]",
            $warehouseField => "required|numeric|is_not_unique[warehouses.id]",
            'quantity'   => "required|numeric|greater_than[0]",
        ]);
    }
}