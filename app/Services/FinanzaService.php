<?php

namespace App\Services;

use App\Services\AuditService;
use App\Models\CashRegisterModel;
use App\Models\CustomerAccountModel;
use App\Models\CustomerPaymentModel;
use App\Models\PaymentMethodModel;
use App\Models\SupplierAccountModel;
use App\Models\SupplierPaymentModel;

/**
 * Servicio financiero: abonos genéricos a cuentas por cobrar (clientes)
 * y por pagar (proveedores), con registro en caja, auditoría y saldos.
 */
class FinanzaService
{
    protected AuditService $audit;
    /**
     * Abono a la cuenta por cobrar de un cliente.
     * Reduce el saldo, registra el pago y genera un ingreso de caja.
     *
     * @return array{ok:bool, error?:string}
     */
    public function abonoCliente(int $userId, int $customerId, int $methodId, float $amount, ?string $reference = null, ?string $note = null): array
    {
        $this->audit = $this->audit ?? new AuditService();
        $customer = (new \App\Models\CustomerModel())->find($customerId);
        if ($customer === null) {
            return ['ok' => false, 'error' => 'Cliente no encontrado.'];
        }

        if ($methodId <= 0 || $amount <= 0) {
            return ['ok' => false, 'error' => 'Monto o método de pago inválido.'];
        }

        $method = (new PaymentMethodModel())->find($methodId);
        if ($method === null) {
            return ['ok' => false, 'error' => 'Método de pago inválido.'];
        }

        if ($amount > (float) $customer['balance'] + 0.01) {
            return ['ok' => false, 'error' => 'El abono supera el saldo pendiente del cliente (' . number_format((float) $customer['balance'], 2, ',', '.') . ').'];
        }

        $db = db_connect();
        $db->transStart();

        $account = (new CustomerAccountModel())->accountFor($customerId);
        if ($account === null) {
            $db->transRollback();

            return ['ok' => false, 'error' => 'No se pudo obtener la cuenta del cliente.'];
        }

        (new CustomerPaymentModel())->insert([
            'customer_account_id' => (int) $account['id'],
            'customer_id'         => $customerId,
            'sale_id'             => null,
            'payment_method_id'   => $methodId,
            'amount'              => round($amount, 2),
            'reference'           => $reference,
            'user_id'             => $userId,
            'note'                => ! empty($note) ? mb_substr((string) $note, 0, 255) : null,
        ]);

        (new CustomerAccountModel())->addBalance($customerId, -abs($amount));

        $reg = (new CashRegisterModel())->getOrOpen($userId);
        (new CashRegisterModel())->addMovement(
            (int) $reg['id'],
            $userId,
            'ingreso',
            'Abono cliente ' . $customer['name'],
            $amount,
            'customers',
            $customerId
        );

        $this->audit->recordAction('pay', 'customers', 'customer_payments', $customerId);

        $db->transComplete();

        return $db->transStatus() === false
            ? ['ok' => false, 'error' => 'No se pudo registrar el abono.']
            : ['ok' => true];
    }

    /**
     * Abono a la cuenta por pagar de un proveedor.
     * Reduce el saldo, registra el pago y genera un egreso de caja.
     *
     * @return array{ok:bool, error?:string}
     */
    public function abonoProveedor(int $userId, int $supplierId, int $methodId, float $amount, ?string $reference = null, ?string $note = null): array
    {
        $supplier = (new \App\Models\SupplierModel())->find($supplierId);
        if ($supplier === null) {
            return ['ok' => false, 'error' => 'Proveedor no encontrado.'];
        }

        if ($methodId <= 0 || $amount <= 0) {
            return ['ok' => false, 'error' => 'Monto o método de pago inválido.'];
        }

        $method = (new PaymentMethodModel())->find($methodId);
        if ($method === null) {
            return ['ok' => false, 'error' => 'Método de pago inválido.'];
        }

        if ($amount > (float) $supplier['balance'] + 0.01) {
            return ['ok' => false, 'error' => 'El pago supera el saldo pendiente del proveedor (' . number_format((float) $supplier['balance'], 2, ',', '.') . ').'];
        }

        $db = db_connect();
        $db->transStart();

        $account = (new SupplierAccountModel())->accountFor($supplierId);
        if ($account === null) {
            $db->transRollback();

            return ['ok' => false, 'error' => 'No se pudo obtener la cuenta del proveedor.'];
        }

        (new SupplierPaymentModel())->insert([
            'supplier_account_id' => (int) $account['id'],
            'supplier_id'         => $supplierId,
            'purchase_id'         => null,
            'payment_method_id'   => $methodId,
            'amount'              => round($amount, 2),
            'reference'           => $reference,
            'user_id'             => $userId,
            'note'                => ! empty($note) ? mb_substr((string) $note, 0, 255) : null,
        ]);

        (new SupplierAccountModel())->addBalance($supplierId, -abs($amount));

        $reg = (new CashRegisterModel())->getOrOpen($userId);
        (new CashRegisterModel())->addMovement(
            (int) $reg['id'],
            $userId,
            'egreso',
            'Pago a proveedor ' . $supplier['company_name'],
            $amount,
            'suppliers',
            $supplierId
        );

        $this->audit->recordAction('pay', 'suppliers', 'supplier_payments', $supplierId);

        $db->transComplete();

        return $db->transStatus() === false
            ? ['ok' => false, 'error' => 'No se pudo registrar el pago.']
            : ['ok' => true];
    }
}