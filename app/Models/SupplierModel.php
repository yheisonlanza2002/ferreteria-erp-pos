<?php

namespace App\Models;

class SupplierModel extends BaseModel
{
    protected $table         = 'suppliers';
    protected $primaryKey    = 'id';
    protected $useSoftDeletes = true;
    protected $allowedFields  = [
        'document_type', 'document_number', 'company_name', 'contact_name',
        'phone', 'email', 'address', 'city', 'balance', 'notes', 'is_active',
    ];

    public function activeList(int $limit = 500, string $q = ''): array
    {
        if ($q !== '') {
            $this->groupStart()
                ->like('company_name', $q)
                ->orLike('contact_name', $q)
                ->orLike('document_number', $q)
                ->orLike('phone', $q)
                ->groupEnd();
        }

        return $this->where('is_active', 1)
            ->orderBy('company_name', 'ASC')
            ->limit($limit)
            ->findAll();
    }

    public function withAccount(int $id): ?array
    {
        $supplier = $this->find($id);
        if ($supplier === null) {
            return null;
        }

        $supplier['account'] = (new SupplierAccountModel())->accountFor($id);

        return $supplier;
    }
}