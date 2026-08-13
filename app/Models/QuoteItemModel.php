<?php

namespace App\Models;

class QuoteItemModel extends BaseModel
{
    protected $table        = 'quote_items';
    protected $primaryKey   = 'id';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
    protected $allowedFields = [
        'quote_id', 'product_id', 'unit_id', 'warehouse_id', 'quantity',
        'base_quantity', 'unit_price', 'discount', 'tax', 'subtotal',
    ];

    public function forQuote(int $quoteId): array
    {
        return $this->select('quote_items.*, p.code AS product_code, p.name AS product_name, u.abbreviation AS unit_abbr, w.name AS warehouse_name')
            ->join('products p', 'p.id = quote_items.product_id')
            ->join('units u', 'u.id = quote_items.unit_id')
            ->join('warehouses w', 'w.id = quote_items.warehouse_id', 'left')
            ->where('quote_items.quote_id', $quoteId)
            ->findAll();
    }
}