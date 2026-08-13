<?php

namespace App\Models;

class InventoryMovementModel extends BaseModel
{
    protected $table         = 'inventory_movements';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
    protected $allowedFields  = [
        'product_id', 'warehouse_id', 'user_id', 'movement_type', 'quantity',
        'unit_cost', 'reference_type', 'reference_id', 'note',
    ];

    public function add(array $data): int
    {
        return (int) $this->insert($data);
    }

    public function forProduct(int $productId, int $limit = 100, int $warehouseId = null): array
    {
        $this->where('product_id', $productId);

        if ($warehouseId !== null) {
            $this->where('warehouse_id', $warehouseId);
        }

        return $this->orderBy('id', 'DESC')->limit($limit)->findAll();
    }

    /**
     * Lista paginada de movimientos, con nombres de producto/bodega/usuario.
     */
    public function allWithRelations(int $perPage = 20, array $filters = []): array
    {
        $this->select('inventory_movements.*, p.code AS product_code, p.name AS product_name, u.abbreviation AS unidad_base, w.name AS warehouse_name, us.name AS user_name')
            ->join('products p', 'p.id = inventory_movements.product_id', 'left')
            ->join('units u', 'u.id = p.base_unit_id', 'left')
            ->join('warehouses w', 'w.id = inventory_movements.warehouse_id', 'left')
            ->join('users us', 'us.id = inventory_movements.user_id', 'left');

        if (! empty($filters['q'])) {
            $q = $filters['q'];
            $this->groupStart()
                ->like('p.code', $q)
                ->orLike('p.name', $q)
                ->groupEnd();
        }

        if (! empty($filters['product_id'])) {
            $this->where('inventory_movements.product_id', (int) $filters['product_id']);
        }

        if (! empty($filters['warehouse_id'])) {
            $this->where('inventory_movements.warehouse_id', (int) $filters['warehouse_id']);
        }

        if (! empty($filters['movement_type'])) {
            $this->where('inventory_movements.movement_type', $filters['movement_type']);
        }

        if (! empty($filters['from'])) {
            $this->where('DATE(inventory_movements.created_at) >=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $this->where('DATE(inventory_movements.created_at) <=', $filters['to']);
        }

        return $this->orderBy('inventory_movements.id', 'DESC')->paginate($perPage);
    }

    /**
     * Kardex de un producto (movimientos) con saldo acumulado por bodega.
     */
    public function kardex(int $productId, ?int $warehouseId = null, int $limit = 500): array
    {
        $this->select('inventory_movements.*, w.name AS warehouse_name, us.name AS user_name, u.abbreviation AS unidad_base')
            ->join('products p', 'p.id = inventory_movements.product_id', 'left')
            ->join('units u', 'u.id = p.base_unit_id', 'left')
            ->join('warehouses w', 'w.id = inventory_movements.warehouse_id', 'left')
            ->join('users us', 'us.id = inventory_movements.user_id', 'left')
            ->where('inventory_movements.product_id', $productId);

        if ($warehouseId !== null) {
            $this->where('inventory_movements.warehouse_id', $warehouseId);
        }

        return $this->orderBy('inventory_movements.id', 'DESC')->limit($limit)->findAll();
    }
}