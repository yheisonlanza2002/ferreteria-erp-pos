<?php

namespace App\Models;

class SaleItemModel extends BaseModel
{
    protected $table        = 'sale_items';
    protected $primaryKey   = 'id';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
    protected $allowedFields = [
        'sale_id', 'product_id', 'unit_id', 'warehouse_id', 'quantity',
        'base_quantity', 'unit_price', 'cost_price', 'discount', 'tax', 'subtotal',
    ];

    public function forSale(int $saleId): array
    {
        return $this->select('sale_items.*, p.code AS product_code, p.name AS product_name, u.abbreviation AS unit_abbr, w.name AS warehouse_name')
            ->join('products p', 'p.id = sale_items.product_id')
            ->join('units u', 'u.id = sale_items.unit_id')
            ->join('warehouses w', 'w.id = sale_items.warehouse_id', 'left')
            ->where('sale_items.sale_id', $saleId)
            ->findAll();
    }
}