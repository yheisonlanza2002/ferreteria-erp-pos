<?php

namespace App\Models;

class CategoryModel extends BaseModel
{
    protected $table         = 'categories';
    protected $primaryKey    = 'id';
    protected $useSoftDeletes = true;
    protected $allowedFields  = ['name', 'description', 'parent_id', 'is_active'];

    public function listWithParent(): array
    {
        return $this->select('categories.*, p.name AS padre')
            ->join('categories as p', 'p.id = categories.parent_id', 'left')
            ->orderBy('categories.name', 'ASC')
            ->findAll();
    }

    public function activeList(): array
    {
        return $this->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
    }
}