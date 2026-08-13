<?php

namespace App\Models;

class CustomerModel extends BaseModel
{
    protected $table         = 'customers';
    protected $primaryKey    = 'id';
    protected $useSoftDeletes = true;
    protected $allowedFields  = [
        'document_type', 'document_number', 'name', 'phone', 'email',
        'address', 'city', 'is_credit', 'credit_limit', 'balance', 'notes', 'is_active',
    ];

    public function activeList(int $limit = 500, string $q = ''): array
    {
        if ($q !== '') {
            $this->groupStart()
                ->like('name', $q)
                ->orLike('document_number', $q)
                ->orLike('phone', $q)
                ->groupEnd();
        }

        return $this->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->limit($limit)
            ->findAll();
    }

    public function creditList(): array
    {
        return $this->where('is_active', 1)
            ->where('is_credit', 1)
            ->orderBy('name', 'ASC')
            ->findAll();
    }

    /**
     * Busca por documento (nit/cc) o nombre. Devuelve el primero que coincida.
     */
    public function findByIdentifier(string $identifier): ?array
    {
        return $this->where('is_active', 1)
            ->groupStart()
            ->like('document_number', $identifier)
            ->orLike('name', $identifier)
            ->groupEnd()
            ->first();
    }

    /**
     * Autenticación del portal: solo documento (cédula/NIT).
     */
    public function findForPortal(string $documentNumber): ?array
    {
        return $this->where('is_active', 1)
            ->where('document_number', $documentNumber)
            ->first();
    }
}