<?php

namespace App\Models;

class PermissionModel extends BaseModel
{
    protected $table        = 'permissions';
    protected $primaryKey   = 'id';
    protected $allowedFields = ['module', 'action', 'slug', 'description'];

    public function groupedByModule(): array
    {
        $rows = $this->orderBy('module', 'ASC')
            ->orderBy('action', 'ASC')
            ->findAll();

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[$row['module']][] = $row;
        }

        return $grouped;
    }

    public function moduleList(): array
    {
        return $this->distinct()
            ->select('module')
            ->orderBy('module', 'ASC')
            ->findAll();
    }
}