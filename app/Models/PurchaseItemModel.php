<?php

namespace App\Models;

class PurchaseItemModel extends BaseModel
{
    protected $table        = 'purchase_items';
    protected $primaryKey   = 'id';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
    protected $allowedFields = [
        'purchase_id', 'product_id', 'unit_id', 'quantity',
        'base_quantity', 'unit_price', 'subtotal',
    ];

    public function forPurchase(int $purchaseId): array
    {
        return $this->select('purchase_items.*, p.code AS product_code, p.name AS product_name, u.abbreviation AS unit_abbr')
            ->join('products p', 'p.id = purchase_items.product_id')
            ->join('units u', 'u.id = purchase_items.unit_id')
            ->where('purchase_items.purchase_id', $purchaseId)
            ->findAll();
    }
}