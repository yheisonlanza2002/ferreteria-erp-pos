<?php

namespace App\Models;

class PaymentMethodModel extends BaseModel
{
    protected $table        = 'payment_methods';
    protected $primaryKey   = 'id';
    protected $allowedFields = ['name', 'code', 'description', 'is_credit', 'is_active'];

    public function activeList(): array
    {
        return $this->where('is_active', 1)->orderBy('id', 'ASC')->findAll();
    }

    public function findByCode(string $code): ?array
    {
        return $this->where('code', $code)->first();
    }
}