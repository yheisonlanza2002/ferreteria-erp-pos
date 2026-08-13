<?php

namespace App\Models;

class WarehouseModel extends BaseModel
{
    protected $table         = 'warehouses';
    protected $primaryKey    = 'id';
    protected $useSoftDeletes = true;
    protected $allowedFields  = ['name', 'code', 'address', 'phone', 'is_main', 'is_active', 'notes'];

    public function main(): ?array
    {
        return $this->where('is_main', 1)->where('is_active', 1)->first()
            ?? $this->where('is_active', 1)->orderBy('id', 'ASC')->first();
    }

    public function activeList(): array
    {
        return $this->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
    }
}