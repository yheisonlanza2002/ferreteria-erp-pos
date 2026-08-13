<?php

namespace App\Models;

class ProductModel extends BaseModel
{
    protected $table         = 'products';
    protected $primaryKey    = 'id';
    protected $useSoftDeletes = true;
    protected $allowedFields  = [
        'code', 'barcode', 'name', 'description', 'category_id', 'brand_id',
        'base_unit_id', 'tax_id', 'purchase_price', 'sale_price', 'min_stock',
        'max_stock', 'type', 'image', 'is_active',
    ];

    public function paginateWithRelations(int $perPage = 15, array $search = []): array
    {
        $this->select('products.*, c.name AS categoria, b.name AS marca, u.abbreviation AS unidad_base, t.name AS impuesto')
            ->join('categories c', 'c.id = products.category_id', 'left')
            ->join('brands b', 'b.id = products.brand_id', 'left')
            ->join('units u', 'u.id = products.base_unit_id', 'left')
            ->join('taxes t', 't.id = products.tax_id', 'left');

        if (! empty($search['q'])) {
            $q = $search['q'];
            $this->groupStart()
                ->like('products.code', $q)
                ->orLike('products.name', $q)
                ->orLike('products.barcode', $q)
                ->groupEnd();
        }

        if (! empty($search['category_id'])) {
            $this->where('products.category_id', (int) $search['category_id']);
        }

        return $this->orderBy('products.id', 'DESC')->paginate($perPage);
    }

    public function findWithRelations(int $id): ?array
    {
        return $this->select('products.*, c.name AS categoria, b.name AS marca, u.abbreviation AS unidad_base, t.name AS impuesto, t.rate AS impuesto_rate')
            ->join('categories c', 'c.id = products.category_id', 'left')
            ->join('brands b', 'b.id = products.brand_id', 'left')
            ->join('units u', 'u.id = products.base_unit_id', 'left')
            ->join('taxes t', 't.id = products.tax_id', 'left')
            ->where('products.id', $id)
            ->first();
    }

    public function searchForPos(string $q, int $limit = 20): array
    {
        return $this->select('products.*')
            ->where('is_active', 1)
            ->groupStart()
            ->like('code', $q)
            ->orLike('name', $q)
            ->orLike('barcode', $q)
            ->groupEnd()
            ->limit($limit)
            ->findAll();
    }

    public function stock(int $productId): float
    {
        $row = $this->db->table('product_stock')
            ->select('COALESCE(SUM(quantity),0) AS qty')
            ->where('product_id', $productId)
            ->get()
            ->getRowArray();

        return (float) $row['qty'];
    }

    public function lowStockList(float $threshold = 15, ?int $warehouseId = null, int $limit = 50): array
    {
        $this->select('products.id, products.code, products.name, products.min_stock, u.abbreviation AS unidad_base, COALESCE(SUM(ps.quantity),0) AS stock_total')
            ->join('units u', 'u.id = products.base_unit_id', 'left')
            ->join('product_stock ps', 'ps.product_id = products.id', 'left')
            ->where('products.is_active', 1)
            ->where('products.type', 'product');

        if ($warehouseId !== null) {
            $this->where('ps.warehouse_id', (int) $warehouseId);
        }

        $this->groupBy('products.id, products.code, products.name, products.min_stock, u.abbreviation')
            ->having('COALESCE(SUM(ps.quantity),0) <= (CASE WHEN products.min_stock > 0 THEN products.min_stock ELSE ' . (int) $threshold . ' END)')
            ->orderBy('stock_total', 'ASC')
            ->limit($limit);

        return $this->findAll();
    }
}