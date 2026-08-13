<?php

namespace App\Models;

class ReturnItemModel extends BaseModel
{
    protected $table        = 'return_items';
    protected $primaryKey   = 'id';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
    protected $allowedFields = [
        'return_id', 'product_id', 'unit_id', 'quantity',
        'base_quantity', 'unit_price', 'subtotal',
    ];

    public function forReturn(int $returnId): array
    {
        return $this->select('return_items.*, p.code AS product_code, p.name AS product_name, u.abbreviation AS unit_abbr')
            ->join('products p', 'p.id = return_items.product_id')
            ->join('units u', 'u.id = return_items.unit_id')
            ->where('return_items.return_id', $returnId)
            ->findAll();
    }
}
