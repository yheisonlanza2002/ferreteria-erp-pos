<?php

namespace App\Models;

class UnitModel extends BaseModel
{
    protected $table        = 'units';
    protected $primaryKey   = 'id';
    protected $allowedFields = [
        'name', 'abbreviation', 'type', 'is_base', 'base_unit_id', 'factor', 'is_active',
    ];

    public function activeList(): array
    {
        return $this->where('is_active', 1)->orderBy('type', 'ASC')->orderBy('name', 'ASC')->findAll();
    }

    public function listWithBase(): array
    {
        return $this->select('units.*, b.name AS base, b.abbreviation AS base_abbr')
            ->join('units as b', 'b.id = units.base_unit_id', 'left')
            ->orderBy('units.type', 'ASC')
            ->orderBy('units.name', 'ASC')
            ->findAll();
    }

    public function byAbbreviation(string $abbr): ?array
    {
        return $this->where('abbreviation', $abbr)->first();
    }
}