<?php

namespace App\Models;

class SalePaymentModel extends BaseModel
{
    protected $table        = 'sale_payments';
    protected $primaryKey   = 'id';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
    protected $allowedFields = ['sale_id', 'payment_method_id', 'amount', 'reference', 'user_id'];

    public function forSale(int $saleId): array
    {
        return $this->select('sale_payments.*, pm.name AS method_name, pm.code AS method_code, pm.is_credit')
            ->join('payment_methods pm', 'pm.id = sale_payments.payment_method_id')
            ->where('sale_payments.sale_id', $saleId)
            ->findAll();
    }
}