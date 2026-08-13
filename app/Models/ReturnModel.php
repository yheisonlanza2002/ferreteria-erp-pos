<?php

namespace App\Models;

class ReturnModel extends BaseModel
{
    protected $table        = 'returns';
    protected $primaryKey   = 'id';
    protected $allowedFields = [
        'code', 'type', 'sale_id', 'purchase_id', 'warehouse_id', 'user_id',
        'cash_register_id', 'subtotal', 'tax', 'total', 'reason', 'status',
    ];

    public function paginateWithRelations(int $perPage = 15, array $filters = []): array
    {
        $this->select('returns.*, s.invoice_number AS sale_number, c.name AS cliente, p.invoice_number AS purchase_number, sp.company_name AS proveedor, u.name AS usuario, w.name AS bodega')
            ->join('sales s', 's.id = returns.sale_id', 'left')
            ->join('customers c', 'c.id = s.customer_id', 'left')
            ->join('purchases p', 'p.id = returns.purchase_id', 'left')
            ->join('suppliers sp', 'sp.id = p.supplier_id', 'left')
            ->join('users u', 'u.id = returns.user_id', 'left')
            ->join('warehouses w', 'w.id = returns.warehouse_id', 'left');

        if (! empty($filters['q'])) {
            $this->groupStart()
                ->like('returns.code', $filters['q'])
                ->orLike('s.invoice_number', $filters['q'])
                ->orLike('p.invoice_number', $filters['q'])
                ->groupEnd();
        }

        if (! empty($filters['type'])) {
            $this->where('returns.type', $filters['type']);
        }

        if (! empty($filters['status'])) {
            $this->where('returns.status', $filters['status']);
        }

        if (! empty($filters['from'])) {
            $this->where('DATE(returns.created_at) >=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $this->where('DATE(returns.created_at) <=', $filters['to']);
        }

        return $this->orderBy('returns.id', 'DESC')->paginate($perPage);
    }

    public function withData(int $id): ?array
    {
        $return = $this->select('returns.*, s.invoice_number AS sale_number, s.total AS sale_total, c.name AS cliente, c.document_type, c.document_number, u.name AS usuario, p.invoice_number AS purchase_number, p.total AS purchase_total, sp.company_name AS proveedor, w.name AS bodega')
            ->join('sales s', 's.id = returns.sale_id', 'left')
            ->join('customers c', 'c.id = s.customer_id', 'left')
            ->join('users u', 'u.id = returns.user_id', 'left')
            ->join('purchases p', 'p.id = returns.purchase_id', 'left')
            ->join('suppliers sp', 'sp.id = p.supplier_id', 'left')
            ->join('warehouses w', 'w.id = returns.warehouse_id', 'left')
            ->where('returns.id', $id)
            ->first();

        if ($return === null) {
            return null;
        }

        $return['items'] = (new ReturnItemModel())->forReturn($id);

        return $return;
    }
}
