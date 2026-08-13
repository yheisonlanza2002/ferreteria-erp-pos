<?php

namespace App\Models;

class TaxModel extends BaseModel
{
    protected $table        = 'taxes';
    protected $primaryKey   = 'id';
    protected $allowedFields = ['name', 'rate', 'is_active'];

    public function activeList(): array
    {
        return $this->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
    }
}