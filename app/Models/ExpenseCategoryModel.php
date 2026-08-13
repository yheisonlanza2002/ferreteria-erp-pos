<?php

namespace App\Models;

class ExpenseCategoryModel extends BaseModel
{
    protected $table        = 'expense_categories';
    protected $primaryKey   = 'id';
    protected $allowedFields = ['name', 'description', 'is_active'];

    public function activeList(): array
    {
        return $this->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
    }
}