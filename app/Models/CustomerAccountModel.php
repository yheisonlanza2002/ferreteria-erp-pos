<?php

namespace App\Models;

class CustomerAccountModel extends BaseModel
{
    protected $table        = 'customer_accounts';
    protected $primaryKey   = 'id';
    protected $allowedFields = ['customer_id', 'opening_balance', 'credit_limit', 'current_balance', 'is_active'];

    /**
     * Cuenta del cliente; la crea con el límite del cliente si no existe.
     */
    public function accountFor(int $customerId): ?array
    {
        $account = $this->where('customer_id', $customerId)->first();
        if ($account !== null) {
            return $account;
        }

        $customer = (new CustomerModel())->find($customerId);
        if ($customer === null) {
            return null;
        }

        $id = (int) $this->insert([
            'customer_id'     => $customerId,
            'opening_balance' => 0,
            'credit_limit'    => (float) $customer['credit_limit'],
            'current_balance' => 0,
            'is_active'       => 1,
        ]);

        return $this->find($id);
    }

    /**
     * Aplica un incremento (+ o −) al saldo de la cuenta y del cliente.
     */
    public function addBalance(int $customerId, float $delta): void
    {
        $account = $this->accountFor($customerId);
        if ($account === null) {
            return;
        }

        $this->update((int) $account['id'], [
            'current_balance' => max(0, (float) $account['current_balance'] + $delta),
        ]);

        $customer = (new CustomerModel())->find($customerId);
        if ($customer !== null) {
            (new CustomerModel())->update($customerId, [
                'balance' => max(0, (float) $customer['balance'] + $delta),
            ]);
        }
    }
}