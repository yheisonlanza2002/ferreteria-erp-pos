<?php

namespace App\Models;

class PurchaseOrderItemModel extends BaseModel
{
    protected $table        = 'purchase_order_items';
    protected $primaryKey   = 'id';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
    protected $allowedFields = [
        'purchase_order_id', 'product_id', 'unit_id', 'quantity',
        'base_quantity', 'unit_price', 'subtotal',
    ];

    public function forOrder(int $orderId): array
    {
        return $this->select('purchase_order_items.*, p.code AS product_code, p.name AS product_name, u.abbreviation AS unit_abbr')
            ->join('products p', 'p.id = purchase_order_items.product_id')
            ->join('units u', 'u.id = purchase_order_items.unit_id')
            ->where('purchase_order_items.purchase_order_id', $orderId)
            ->findAll();
    }
}