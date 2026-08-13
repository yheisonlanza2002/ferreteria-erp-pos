<?php

namespace App\Models;

class SupplierAccountModel extends BaseModel
{
    protected $table        = 'supplier_accounts';
    protected $primaryKey   = 'id';
    protected $allowedFields = ['supplier_id', 'opening_balance', 'credit_limit', 'current_balance', 'is_active'];

    /**
     * Cuenta del proveedor; la crea con el límite configurado si no existe.
     */
    public function accountFor(int $supplierId): ?array
    {
        $account = $this->where('supplier_id', $supplierId)->first();
        if ($account !== null) {
            return $account;
        }

        $supplier = (new SupplierModel())->find($supplierId);
        if ($supplier === null) {
            return null;
        }

        $id = (int) $this->insert([
            'supplier_id'     => $supplierId,
            'opening_balance' => 0,
            'credit_limit'    => 0,
            'current_balance' => 0,
            'is_active'       => 1,
        ]);

        return $this->find($id);
    }

    /**
     * Aplica un incremento (+ o −) al saldo por pagar del proveedor.
     * Se permite valor negativo (anticipo al proveedor) cuando se revierte
     * un pago al anular una compra.
     */
    public function addBalance(int $supplierId, float $delta): void
    {
        $account = $this->accountFor($supplierId);
        if ($account === null) {
            return;
        }

        $this->db->table($this->table)
            ->where('id', (int) $account['id'])
            ->set('current_balance', 'current_balance + ' . (float) $delta, false)
            ->update();

        $this->db->table('suppliers')
            ->where('id', $supplierId)
            ->set('balance', 'balance + ' . (float) $delta, false)
            ->update();
    }
}