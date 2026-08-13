<?php

namespace App\Models;

class ProductStockModel extends BaseModel
{
    protected $table        = 'product_stock';
    protected $primaryKey   = 'id';
    protected $allowedFields = ['product_id', 'warehouse_id', 'quantity'];

    public function getOrCreate(int $productId, int $warehouseId): array
    {
        $row = $this->where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->first();

        if ($row === null) {
            $id = (int) $this->insert([
                'product_id'   => $productId,
                'warehouse_id' => $warehouseId,
                'quantity'     => 0,
            ]);

            return ['id' => $id, 'product_id' => $productId, 'warehouse_id' => $warehouseId, 'quantity' => 0];
        }

        return $row;
    }

    public function moveStock(int $productId, int $warehouseId, float $delta): void
    {
        $this->db->table($this->table)
            ->where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->set('quantity', 'quantity + ' . (float) $delta, false)
            ->update();
    }

    public function stockAt(int $productId, int $warehouseId): float
    {
        $row = $this->where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->first();

        return (float) ($row['quantity'] ?? 0);
    }

    public function perWarehouse(int $productId): array
    {
        return $this->select('product_stock.warehouse_id, product_stock.quantity, w.name AS warehouse_name')
            ->join('warehouses w', 'w.id = product_stock.warehouse_id')
            ->where('product_stock.product_id', $productId)
            ->orderBy('w.name', 'ASC')
            ->findAll();
    }

    public function totals(?int $warehouseId = null): array
    {
        $builder = $this->db->table('product_stock')
            ->select('COALESCE(SUM(quantity),0) AS total')
            ->select('COUNT(DISTINCT product_id) AS products');

        if ($warehouseId !== null) {
            $builder->where('warehouse_id', $warehouseId);
        }

        return $builder->get()->getRowArray() ?? ['total' => 0, 'products' => 0];
    }

    public function warehouseTotals(): array
    {
        return $this->select('product_stock.warehouse_id, w.name AS warehouse_name, COALESCE(SUM(product_stock.quantity),0) AS total')
            ->join('warehouses w', 'w.id = product_stock.warehouse_id')
            ->groupBy('product_stock.warehouse_id, w.name')
            ->orderBy('w.name', 'ASC')
            ->findAll();
    }
}