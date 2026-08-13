<?php

namespace App\Models;

class SupplierPaymentModel extends BaseModel
{
    protected $table        = 'supplier_payments';
    protected $primaryKey   = 'id';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
    protected $allowedFields = [
        'supplier_account_id', 'supplier_id', 'purchase_id',
        'payment_method_id', 'amount', 'reference', 'user_id', 'note',
    ];

    /**
     * Pagos asociados a un proveedor (últimos primero).
     */
    public function forSupplier(int $supplierId, int $limit = 50): array
    {
        return $this->select('supplier_payments.*, pm.name AS method_name, p.invoice_number, u.name AS usuario')
            ->join('payment_methods pm', 'pm.id = supplier_payments.payment_method_id', 'left')
            ->join('purchases p', 'p.id = supplier_payments.purchase_id', 'left')
            ->join('users u', 'u.id = supplier_payments.user_id', 'left')
            ->where('supplier_payments.supplier_id', $supplierId)
            ->orderBy('supplier_payments.id', 'DESC')
            ->limit($limit)
            ->findAll();
    }

    /**
     * Pagos asociados a una compra.
     */
    public function forPurchase(int $purchaseId): array
    {
        return $this->select('supplier_payments.*, pm.name AS method_name')
            ->join('payment_methods pm', 'pm.id = supplier_payments.payment_method_id', 'left')
            ->where('supplier_payments.purchase_id', $purchaseId)
            ->orderBy('supplier_payments.id', 'ASC')
            ->findAll();
    }
}