<?php

namespace App\Models;

class PurchasePaymentModel extends BaseModel
{
    protected $table        = 'purchase_payments';
    protected $primaryKey   = 'id';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
    protected $allowedFields = ['purchase_id', 'payment_method_id', 'amount', 'reference', 'user_id'];

    public function forPurchase(int $purchaseId): array
    {
        return $this->select('purchase_payments.*, pm.name AS method_name, pm.code AS method_code, pm.is_credit')
            ->join('payment_methods pm', 'pm.id = purchase_payments.payment_method_id')
            ->where('purchase_payments.purchase_id', $purchaseId)
            ->findAll();
    }
}