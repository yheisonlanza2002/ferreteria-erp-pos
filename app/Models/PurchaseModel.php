<?php

namespace App\Models;

class PurchaseModel extends BaseModel
{
    protected $table         = 'purchases';
    protected $primaryKey    = 'id';
    protected $useSoftDeletes = true;
    protected $allowedFields  = [
        'invoice_number', 'purchase_order_id', 'supplier_id', 'user_id',
        'warehouse_id', 'cash_register_id', 'subtotal', 'discount', 'tax', 'total',
        'payment_status', 'status', 'notes',
    ];

    public function paginateWithRelations(int $perPage = 15, array $filters = []): array
    {
        $this->select('purchases.*, s.company_name AS proveedor, u.name AS usuario')
            ->join('suppliers s', 's.id = purchases.supplier_id', 'left')
            ->join('users u', 'u.id = purchases.user_id', 'left');

        if (! empty($filters['q'])) {
            $this->like('purchases.invoice_number', $filters['q']);
        }

        if (! empty($filters['status'])) {
            $this->where('purchases.status', $filters['status']);
        }

        if (! empty($filters['payment_status'])) {
            $this->where('purchases.payment_status', $filters['payment_status']);
        }

        if (! empty($filters['supplier_id'])) {
            $this->where('purchases.supplier_id', (int) $filters['supplier_id']);
        }

        if (! empty($filters['from'])) {
            $this->where('DATE(purchases.created_at) >=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $this->where('DATE(purchases.created_at) <=', $filters['to']);
        }

        return $this->orderBy('purchases.id', 'DESC')->paginate($perPage);
    }

    public function withData(int $id): ?array
    {
        $purchase = $this->select('purchases.*, s.company_name AS proveedor, s.document_type, s.document_number, u.name AS usuario, w.name AS warehouse_name, po.order_number')
            ->join('suppliers s', 's.id = purchases.supplier_id', 'left')
            ->join('users u', 'u.id = purchases.user_id', 'left')
            ->join('warehouses w', 'w.id = purchases.warehouse_id', 'left')
            ->join('purchase_orders po', 'po.id = purchases.purchase_order_id', 'left')
            ->where('purchases.id', $id)
            ->first();

        if ($purchase === null) {
            return null;
        }

        $purchase['items']    = (new PurchaseItemModel())->forPurchase($id);
        $purchase['payments'] = (new PurchasePaymentModel())->forPurchase($id);

        return $purchase;
    }
}