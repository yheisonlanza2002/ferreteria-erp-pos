<?php

namespace App\Models;

class EnterpriseModel extends BaseModel
{
    protected $table        = 'enterprises';
    protected $primaryKey   = 'id';
    protected $allowedFields = [
        'name', 'document_type', 'document_number', 'address', 'phone',
        'email', 'city', 'country', 'currency', 'tax_regime',
        'resolution', 'logo', 'is_active',
    ];

    public function firstCompany(): ?array
    {
        return $this->where('is_active', 1)->orderBy('id', 'ASC')->first() ?? $this->first();
    }
}