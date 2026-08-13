<?php

namespace App\Models;

class PurchaseOrderModel extends BaseModel
{
    protected $table         = 'purchase_orders';
    protected $primaryKey    = 'id';
    protected $useSoftDeletes = false;
    protected $allowedFields  = [
        'order_number', 'supplier_id', 'user_id', 'warehouse_id', 'status',
        'expected_date', 'subtotal', 'discount', 'tax', 'total', 'notes',
    ];

    public function paginateWithRelations(int $perPage = 15, array $filters = []): array
    {
        $this->select('purchase_orders.*, s.company_name AS proveedor, u.name AS usuario')
            ->join('suppliers s', 's.id = purchase_orders.supplier_id', 'left')
            ->join('users u', 'u.id = purchase_orders.user_id', 'left');

        if (! empty($filters['q'])) {
            $this->like('purchase_orders.order_number', $filters['q']);
        }

        if (! empty($filters['status'])) {
            $this->where('purchase_orders.status', $filters['status']);
        }

        if (! empty($filters['supplier_id'])) {
            $this->where('purchase_orders.supplier_id', (int) $filters['supplier_id']);
        }

        return $this->orderBy('purchase_orders.id', 'DESC')->paginate($perPage);
    }

    public function withData(int $id): ?array
    {
        $order = $this->select('purchase_orders.*, s.company_name AS proveedor, s.document_type, s.document_number, u.name AS usuario, w.name AS warehouse_name')
            ->join('suppliers s', 's.id = purchase_orders.supplier_id', 'left')
            ->join('users u', 'u.id = purchase_orders.user_id', 'left')
            ->join('warehouses w', 'w.id = purchase_orders.warehouse_id', 'left')
            ->where('purchase_orders.id', $id)
            ->first();

        if ($order === null) {
            return null;
        }

        $order['items'] = (new PurchaseOrderItemModel())->forOrder($id);

        return $order;
    }
}