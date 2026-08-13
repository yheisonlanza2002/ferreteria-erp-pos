<?php

namespace App\Models;

class ProductUnitModel extends BaseModel
{
    protected $table        = 'product_units';
    protected $primaryKey   = 'id';
    protected $allowedFields = [
        'product_id', 'unit_id', 'factor', 'sale_price', 'purchase_price', 'barcode', 'is_default',
    ];

    public function forProduct(int $productId): array
    {
        return $this->select('product_units.*, u.name AS unit_name, u.abbreviation AS unit_abbr')
            ->join('units u', 'u.id = product_units.unit_id')
            ->where('product_units.product_id', $productId)
            ->orderBy('product_units.is_default', 'DESC')
            ->orderBy('product_units.id', 'ASC')
            ->findAll();
    }

    /**
     * Reemplaza las presentaciones/unidades de un producto.
     * $rows: lista de arrays [unit_id, factor, sale_price, purchase_price, barcode, is_default]
     */
    public function replaceForProduct(int $productId, array $rows): void
    {
        $db = $this->db;
        $db->table($this->table)->where('product_id', $productId)->delete();

        foreach ($rows as $row) {
            $db->table($this->table)->insert([
                'product_id'     => $productId,
                'unit_id'        => (int) $row['unit_id'],
                'factor'         => (float) ($row['factor'] ?? 1) ?: 1,
                'sale_price'     => (float) ($row['sale_price'] ?? 0),
                'purchase_price' => (float) ($row['purchase_price'] ?? 0),
                'barcode'        => ! empty($row['barcode']) ? $row['barcode'] : null,
                'is_default'     => ! empty($row['is_default']) ? 1 : 0,
            ]);
        }
    }
}