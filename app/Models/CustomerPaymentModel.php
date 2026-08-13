<?php

namespace App\Models;

class CustomerPaymentModel extends BaseModel
{
    protected $table        = 'customer_payments';
    protected $primaryKey   = 'id';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
    protected $allowedFields = [
        'customer_account_id', 'customer_id', 'sale_id', 'payment_method_id',
        'amount', 'reference', 'user_id', 'note',
    ];

    /**
     * Abonos de un cliente (todo el histórico) con método y usuario.
     */
    public function forCustomer(int $customerId): array
    {
        return $this->select('customer_payments.*, pm.name AS method_name, u.name AS usuario')
            ->join('payment_methods pm', 'pm.id = customer_payments.payment_method_id', 'left')
            ->join('users u', 'u.id = customer_payments.user_id', 'left')
            ->where('customer_payments.customer_id', $customerId)
            ->orderBy('customer_payments.id', 'DESC')
            ->findAll();
    }
}