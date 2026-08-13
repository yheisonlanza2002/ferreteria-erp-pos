<?php

namespace App\Services;

use App\Services\AuditService;
use App\Models\InventoryMovementModel;
use App\Models\ProductStockModel;

/**
 * Servicio central de inventario. Todas las modificaciones de stock pasan por aquí:
 * un movimiento de inventario SIEMPRE va acompañado de su fila en product_stock,
 * dentro de la misma transacción.
 */
class InventarioService
{
    protected ProductStockModel $stock;
    protected InventoryMovementModel $movements;
    protected AuditService $audit;

    public function __construct()
    {
        $this->stock     = new ProductStockModel();
        $this->movements = new InventoryMovementModel();
        $this->audit     = new AuditService();
    }

    /**
     * Registra un movimiento (positivo o negativo) con su fila de stock.
     * $quantity siempre se guarda como valor absoluto; $delta lleva el signo.
     * NO abre transacción: la controla el llamador (para ventas/compras/ajustes atómicos).
     */
    public function registrar(int $productId, int $warehouseId, float $delta, string $type, float $unitCost = 0, array $ref = [], ?string $note = null, int $moduleEntityId = null): int
    {
        $this->stock->getOrCreate($productId, $warehouseId);
        $this->stock->moveStock($productId, $warehouseId, $delta);

        $movementId = $this->movements->add([
            'product_id'     => $productId,
            'warehouse_id'   => $warehouseId,
            'user_id'        => session()->get('user_id') ? (int) session()->get('user_id') : null,
            'movement_type'  => $type,
            'quantity'       => abs($delta),
            'unit_cost'      => $unitCost,
            'reference_type' => $ref['type'] ?? null,
            'reference_id'   => $ref['id'] ?? null,
            'note'           => mb_substr((string) $note, 0, 255) ?: null,
        ]);

        $this->audit->recordAction(
            'create',
            'inventory_movements',
            'inventory_movements',
            $moduleEntityId ?? $movementId
        );

        return $movementId;
    }

    public function entrada(int $productId, int $warehouseId, float $quantity, float $unitCost = 0, ?string $note = null, array $ref = []): void
    {
        $db = db_connect();
        $db->transStart();
        $this->registrar($productId, $warehouseId, abs($quantity), 'entrada', $unitCost, $ref, $note);
        $db->transComplete();
    }

    public function salida(int $productId, int $warehouseId, float $quantity, float $unitCost = 0, ?string $note = null, array $ref = []): void
    {
        $db = db_connect();
        $db->transStart();
        $this->registrar($productId, $warehouseId, -abs($quantity), 'salida', $unitCost, $ref, $note);
        $db->transComplete();
    }

    /**
     * Ajuste: deja la existencia de la bodega exactamente en $newQuantity.
     * Devuelve el delta aplicado.
     */
    public function ajuste(int $productId, int $warehouseId, float $newQuantity, ?string $note = null): float
    {
        $current = $this->stock->stockAt($productId, $warehouseId);
        $delta   = $newQuantity - $current;

        if (abs($delta) < 0.0001) {
            return 0;
        }

        $db = db_connect();
        $db->transStart();
        $this->registrar($productId, $warehouseId, $delta, 'ajuste', 0, [], $note);
        $db->transComplete();

        return $delta;
    }

    /**
     * Transferencia entre bodegas: sale de $from y entra a $to.
     * Devuelve false si el stock de origen es insuficiente.
     */
    public function transferencia(int $productId, int $fromWarehouseId, int $toWarehouseId, float $quantity, ?string $note = null): bool
    {
        if ($fromWarehouseId === $toWarehouseId) {
            return false;
        }

        $available = $this->stock->stockAt($productId, $fromWarehouseId);
        if ($available < $quantity - 0.0001) {
            return false;
        }

        $quantity = abs($quantity);

        $db = db_connect();
        $db->transStart();

        $this->stock->getOrCreate($productId, $toWarehouseId);
        $this->stock->moveStock($productId, $fromWarehouseId, -$quantity);
        $this->stock->moveStock($productId, $toWarehouseId, $quantity);

        $this->movements->add([
            'product_id'    => $productId,
            'warehouse_id'  => $fromWarehouseId,
            'user_id'       => session()->get('user_id') ? (int) session()->get('user_id') : null,
            'movement_type' => 'transferencia_salida',
            'quantity'      => $quantity,
            'unit_cost'     => 0,
            'note'          => mb_substr((string) $note, 0, 255) ?: null,
        ]);

        $this->movements->add([
            'product_id'    => $productId,
            'warehouse_id'  => $toWarehouseId,
            'user_id'       => session()->get('user_id') ? (int) session()->get('user_id') : null,
            'movement_type' => 'transferencia_entrada',
            'quantity'      => $quantity,
            'unit_cost'     => 0,
            'note'          => mb_substr((string) $note, 0, 255) ?: null,
        ]);

        $this->audit->recordAction('create', 'inventory_movements', 'transferencias', null);

        $db->transComplete();

        return true;
    }
}