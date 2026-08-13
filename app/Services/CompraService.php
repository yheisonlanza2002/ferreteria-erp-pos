<?php

namespace App\Services;

use App\Services\AuditService;
use App\Models\CashRegisterModel;
use App\Models\DocumentSeriesModel;
use App\Models\PaymentMethodModel;
use App\Models\ProductModel;
use App\Models\ProductUnitModel;
use App\Models\PurchaseItemModel;
use App\Models\PurchaseModel;
use App\Models\PurchaseOrderItemModel;
use App\Models\PurchaseOrderModel;
use App\Models\PurchasePaymentModel;
use App\Models\SupplierAccountModel;

/**
 * Servicio central de compras. Toda orden de compra y compra se crea aquí,
 * de forma atómica: purchases + purchase_items + entrada de stock
 * (entrada_compra) + pagos + caja + cuentas por pagar + auditoría.
 */
class CompraService
{
    protected ProductModel $products;
    protected ProductUnitModel $productUnits;
    protected InventarioService $inventario;
    protected PurchaseOrderModel $orders;
    protected AuditService $audit;

    public function __construct()
    {
        $this->products      = new ProductModel();
        $this->productUnits  = new ProductUnitModel();
        $this->inventario    = new InventarioService();
        $this->orders        = new PurchaseOrderModel();
        $this->audit         = new AuditService();
    }

    /**
     * Línea validada de compra/orden.
     *
     * @return array{product_id:int, unit_id:int, quantity:float, factor:float,
     *               base_quantity:float, unit_price:float, tax_rate:float,
     *               discount:float, tax:float, subtotal:float}|null
     */
    protected function buildLine(int $productId, int $unitId, float $quantity, float $unitPriceOverride, float $discountPercent, array &$errors): ?array
    {
        $product = $this->products->findWithRelations($productId);
        if ($product === null || (int) $product['is_active'] !== 1 || $product['type'] !== 'product') {
            $errors[] = 'Producto inválido o inactivo (#' . $productId . ').';

            return null;
        }

        if ($unitId <= 0) {
            $unitId = (int) $product['base_unit_id'];
        }

        $unit  = null;
        foreach ($this->productUnits->forProduct($productId) as $presentation) {
            if ((int) $presentation['unit_id'] === $unitId) {
                $unit = $presentation;
                break;
            }
        }

        $factor    = $unit !== null ? (float) ($unit['factor'] ?? 1) : 1;
        $unitPrice = $unit !== null && (float) ($unit['purchase_price'] ?? 0) > 0
            ? (float) $unit['purchase_price']
            : (float) $product['purchase_price'];

        if ($unitPriceOverride > 0) {
            $unitPrice = $unitPriceOverride;
        }

        $baseQty = $quantity * $factor;

        if ($baseQty <= 0 || $quantity <= 0) {
            $errors[] = 'Cantidad inválida para ' . $product['name'] . '.';

            return null;
        }

        $subtotal = $quantity * $unitPrice;
        $discount = round($subtotal * ($discountPercent / 100), 4);
        $taxLine  = round(($subtotal - $discount) * ((float) ($product['impuesto_rate'] ?? 0) / 100), 4);

        return [
            'product_id'    => $productId,
            'unit_id'       => $unitId,
            'quantity'      => $quantity,
            'factor'        => $factor,
            'base_quantity' => $baseQty,
            'unit_price'    => $unitPrice,
            'tax_rate'      => (float) ($product['impuesto_rate'] ?? 0),
            'discount'      => $discount,
            'tax'           => $taxLine,
            'subtotal'      => $subtotal,
            'unit_cost'     => $unitPrice / $factor,
        ];
    }

    /**
     * Valida y calcula líneas; devuelve [lines, subtotal, discount, tax].
     * $lines: arrays [product_id, unit_id, quantity, unit_price].
     */
    protected function buildLines(array $lines, float $discountPercent, int $warehouseId): array
    {
        $errors   = [];
        $built    = [];
        $subtotal = 0.0;
        $discount = 0.0;
        $tax      = 0.0;

        foreach ($lines as $line) {
            $l = $this->buildLine(
                (int) ($line['product_id'] ?? 0),
                (int) ($line['unit_id'] ?? 0),
                (float) ($line['quantity'] ?? 0),
                (float) ($line['unit_price'] ?? 0),
                $discountPercent,
                $errors
            );

            if ($l === null) {
                continue;
            }

            $built[]    = $l;
            $subtotal  += $l['subtotal'];
            $discount  += $l['discount'];
            $tax       += $l['tax'];
        }

        if (! empty($errors)) {
            return ['ok' => false, 'error' => implode(' ', $errors), 'lines' => [], 'subtotal' => 0, 'discount' => 0, 'tax' => 0];
        }

        if (empty($built)) {
            return ['ok' => false, 'error' => 'No hay líneas válidas en el documento.', 'lines' => [], 'subtotal' => 0, 'discount' => 0, 'tax' => 0];
        }

        return [
            'ok'       => true,
            'lines'    => $built,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax'      => $tax,
            'total'    => $subtotal - $discount + $tax,
        ];
    }

    // =========================================================================
    // ÓRDENES DE COMPRA
    // =========================================================================

    /**
     * Crea una orden de compra (status pending, numeración OC-).
     *
     * @return array{ok:bool, id?:int, order_number?:string, error?:string}
     */
    public function crearOrden(int $userId, int $supplierId, int $warehouseId, array $lines, array $opts = []): array
    {
        if ($supplierId <= 0) {
            return ['ok' => false, 'error' => 'Debes seleccionar un proveedor.'];
        }

        $discountPercent = max(0, min(100, (float) ($opts['discount_percent'] ?? 0)));
        $calc            = $this->buildLines($lines, $discountPercent, $warehouseId);

        if ($calc['ok'] !== true) {
            return ['ok' => false, 'error' => $calc['error']];
        }

        $db = db_connect();
        $db->transStart();

        $orderNumber = (new DocumentSeriesModel())->nextFor('purchase_order');

        $orderId = (int) $this->orders->insert([
            'order_number'  => $orderNumber,
            'supplier_id'   => $supplierId,
            'user_id'       => $userId,
            'warehouse_id'  => $warehouseId,
            'status'        => 'pending',
            'expected_date' => ! empty($opts['expected_date']) ? $opts['expected_date'] : null,
            'subtotal'      => round($calc['subtotal'], 2),
            'discount'      => round($calc['discount'], 2),
            'tax'           => round($calc['tax'], 2),
            'total'         => round($calc['total'], 2),
            'notes'         => ! empty($opts['notes']) ? mb_substr((string) $opts['notes'], 0, 1000) : null,
        ]);

        $itemModel = new PurchaseOrderItemModel();
        foreach ($calc['lines'] as $l) {
            $itemModel->insert([
                'purchase_order_id' => $orderId,
                'product_id'        => $l['product_id'],
                'unit_id'           => $l['unit_id'],
                'quantity'          => $l['quantity'],
                'base_quantity'     => $l['base_quantity'],
                'unit_price'        => $l['unit_price'],
                'subtotal'          => $l['subtotal'],
            ]);
        }

        $this->audit->recordAction('create', 'purchase_orders', 'purchase_orders', $orderId, [], ['order_number' => $orderNumber]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return ['ok' => false, 'error' => 'No se pudo crear la orden de compra.'];
        }

        return ['ok' => true, 'id' => $orderId, 'order_number' => $orderNumber];
    }

    /**
     * Edita una orden pendiente: sustituye líneas y datos generales.
     */
    public function editarOrden(int $orderId, int $supplierId, int $warehouseId, array $lines, array $opts = []): array
    {
        $order = $this->orders->find($orderId);
        if ($order === null) {
            return ['ok' => false, 'error' => 'Orden de compra no encontrada.'];
        }

        if ($order['status'] !== 'pending') {
            return ['ok' => false, 'error' => 'Solo se pueden editar órdenes pendientes.'];
        }

        $discountPercent = max(0, min(100, (float) ($opts['discount_percent'] ?? 0)));
        $calc = $this->buildLines($lines, $discountPercent, $warehouseId);

        if ($calc['ok'] !== true) {
            return ['ok' => false, 'error' => $calc['error']];
        }

        $db = db_connect();
        $db->transStart();

        $this->orders->update($orderId, [
            'supplier_id'   => $supplierId,
            'warehouse_id'  => $warehouseId,
            'expected_date' => ! empty($opts['expected_date']) ? $opts['expected_date'] : null,
            'subtotal'      => round($calc['subtotal'], 2),
            'discount'      => round($calc['discount'], 2),
            'tax'           => round($calc['tax'], 2),
            'total'         => round($calc['total'], 2),
            'notes'         => ! empty($opts['notes']) ? mb_substr((string) $opts['notes'], 0, 1000) : null,
        ]);

        $db->table('purchase_order_items')->where('purchase_order_id', $orderId)->delete();

        $itemModel = new PurchaseOrderItemModel();
        foreach ($calc['lines'] as $l) {
            $itemModel->insert([
                'purchase_order_id' => $orderId,
                'product_id'        => $l['product_id'],
                'unit_id'           => $l['unit_id'],
                'quantity'          => $l['quantity'],
                'base_quantity'     => $l['base_quantity'],
                'unit_price'        => $l['unit_price'],
                'subtotal'          => $l['subtotal'],
            ]);
        }

        $this->audit->recordAction('update', 'purchase_orders', 'purchase_orders', $orderId);

        $db->transComplete();

        return $db->transStatus() === false
            ? ['ok' => false, 'error' => 'No se pudo actualizar la orden de compra.']
            : ['ok' => true];
    }

    /**
     * Aprobar una orden pendiente.
     */
    public function aprobarOrden(int $orderId): array
    {
        $order = $this->orders->find($orderId);
        if ($order === null) {
            return ['ok' => false, 'error' => 'Orden de compra no encontrada.'];
        }

        if ($order['status'] !== 'pending') {
            return ['ok' => false, 'error' => 'Solo se pueden aprobar órdenes pendientes.'];
        }

        $this->orders->update($orderId, ['status' => 'approved']);
        $this->audit->recordAction('approve', 'purchase_orders', 'purchase_orders', $orderId);

        return ['ok' => true];
    }

    /**
     * Eliminar una orden pendiente.
     */
    public function eliminarOrden(int $orderId): array
    {
        $order = $this->orders->find($orderId);
        if ($order === null) {
            return ['ok' => false, 'error' => 'Orden de compra no encontrada.'];
        }

        if ($order['status'] !== 'pending') {
            return ['ok' => false, 'error' => 'Solo se pueden eliminar órdenes pendientes.'];
        }

        $db = db_connect();
        $db->transStart();

        $db->table('purchase_order_items')->where('purchase_order_id', $orderId)->delete();
        $db->table('purchase_orders')->where('id', $orderId)->delete();

        $this->audit->recordAction('delete', 'purchase_orders', 'purchase_orders', $orderId);

        $db->transComplete();

        return $db->transStatus() === false
            ? ['ok' => false, 'error' => 'No se pudo eliminar la orden de compra.']
            : ['ok' => true];
    }

    // =========================================================================
    // COMPRAS / RECEPCIÓN
    // =========================================================================

    /**
     * Registra una compra con entrada a bodega.
     * - Desde una orden aprobada ($orderId) reutiliza sus líneas.
     * - Sin orden ($orderId null) recibe líneas libres (compra directa).
     * Devuelve la numeración CXP- y puede registrar pagos iniciales.
     *
     * @return array{ok:bool, id?:int, invoice?:string, error?:string}
     */
    public function recibir(int $userId, array $lines, array $opts = []): array
    {
        $supplierId     = (int) ($opts['supplier_id'] ?? 0);
        $warehouseId    = (int) ($opts['warehouse_id'] ?? 0);
        $orderId        = (int) ($opts['order_id'] ?? 0);
        $discountPercent = max(0, min(100, (float) ($opts['discount_percent'] ?? 0)));

        $invoiceNumber = null;
        $order         = null;

        // Si viene de una orden aprobada, construir líneas desde ella.
        if ($orderId > 0) {
            $order = $this->orders->find($orderId);
            if ($order === null) {
                return ['ok' => false, 'error' => 'Orden de compra no encontrada.'];
            }
            if ($order['status'] !== 'approved') {
                return ['ok' => false, 'error' => 'La orden aún no está aprobada para recibir.'];
            }

            $supplierId  = (int) $order['supplier_id'];
            $warehouseId = (int) $order['warehouse_id'];
            $invoiceNumber = trim((string) ($opts['invoice_number'] ?? ''));

            $calc = [
                'lines'    => [],
                'subtotal' => (float) $order['subtotal'],
                'discount' => (float) $order['discount'],
                'tax'      => (float) $order['tax'],
                'total'    => (float) $order['total'],
                'ok'       => true,
            ];

            foreach ((new PurchaseOrderItemModel())->forOrder($orderId) as $it) {
                $product = $this->products->findWithRelations((int) $it['product_id']);
                $factor  = (int) $it['unit_id'] > 0 ? $this->factorFor((int) $it['product_id'], (int) $it['unit_id']) : 1;

                $calc['lines'][] = [
                    'product_id'    => (int) $it['product_id'],
                    'unit_id'       => (int) $it['unit_id'],
                    'quantity'      => (float) $it['quantity'],
                    'base_quantity' => (float) $it['base_quantity'],
                    'unit_price'    => (float) $it['unit_price'],
                    'subtotal'      => (float) $it['subtotal'],
                    'unit_cost'     => (float) $it['unit_price'] / ($factor > 0 ? $factor : 1),
                    'tax_rate'      => (float) ($product['impuesto_rate'] ?? 0),
                ];
            }
        } else {
            $calc = $this->buildLines($lines, $discountPercent, $warehouseId);

            if ($calc['ok'] !== true) {
                return ['ok' => false, 'error' => $calc['error']];
            }
        }

        if ($supplierId <= 0) {
            return ['ok' => false, 'error' => 'Debes seleccionar un proveedor.'];
        }

        $total     = $calc['total'];

        // Validar pagos y cupo de crédito
        $creditChecks = $this->validatePayments($userId, $opts['payments'] ?? []);

        if ($creditChecks['ok'] !== true) {
            return $creditChecks;
        }

        $paidTotal = (float) $creditChecks['paid_total'];
        $unpaid    = $total - $paidTotal;

        if ($unpaid > 0) {
            $account = (new SupplierAccountModel())->accountFor($supplierId);
            if ($account !== null
                && (float) $account['credit_limit'] > 0
                && (float) $account['current_balance'] + $unpaid > (float) $account['credit_limit']) {
                return ['ok' => false, 'error' => 'El proveedor excede su cupo de crédito (' . number_format((float) $account['credit_limit'], 0) . ').'];
            }
        }

        if ($paidTotal > $total + 0.01) {
            return ['ok' => false, 'error' => 'Los pagos superan el total de la compra.'];
        }

        if ($paidTotal < 0) {
            return ['ok' => false, 'error' => 'Monto de pago inválido.'];
        }

        $paymentStatus = 'credit';
        if ($unpaid <= 0.01) {
            $paymentStatus = 'paid';
        } elseif ($paidTotal > 0.01) {
            $paymentStatus = 'partial';
        }

        $db = db_connect();
        $db->transStart();

        if ($invoiceNumber === null) {
            $invoiceNumber = '';
        }
        $invoice = $invoiceNumber !== '' ? $invoiceNumber : (new DocumentSeriesModel())->nextFor('purchase');

        $registerId = null;

        $purchaseId = (int) (new PurchaseModel())->insert([
            'invoice_number'    => $invoice,
            'purchase_order_id' => $orderId > 0 ? $orderId : null,
            'supplier_id'       => $supplierId,
            'user_id'           => $userId,
            'warehouse_id'      => $warehouseId,
            'cash_register_id'  => $registerId,
            'subtotal'          => round($calc['subtotal'], 2),
            'discount'          => round($calc['discount'], 2),
            'tax'               => round($calc['tax'], 2),
            'total'             => round($total, 2),
            'payment_status'    => $paymentStatus,
            'status'            => 'received',
            'notes'             => ! empty($opts['notes']) ? mb_substr((string) $opts['notes'], 0, 1000) : null,
        ]);

        // Entrada a bodega + líneas
        $itemModel = new PurchaseItemModel();
        foreach ($calc['lines'] as $l) {
            $itemModel->insert([
                'purchase_id'   => $purchaseId,
                'product_id'    => $l['product_id'],
                'unit_id'       => $l['unit_id'],
                'quantity'      => $l['quantity'],
                'base_quantity' => $l['base_quantity'],
                'unit_price'    => $l['unit_price'],
                'subtotal'      => $l['subtotal'],
            ]);

            $this->inventario->registrar(
                (int) $l['product_id'],
                (int) $warehouseId,
                (float) $l['base_quantity'],
                'entrada_compra',
                (float) $l['unit_cost'],
                ['type' => 'purchases', 'id' => $purchaseId],
                'Compra ' . $invoice
            );
        }

        // Cuenta por pagar (todo el total) y pagos registrados
        (new SupplierAccountModel())->addBalance($supplierId, (float) $total);

        if ($orderId > 0) {
            $this->orders->update($orderId, ['status' => 'received']);
        }

        $purchasePaymentModel = new PurchasePaymentModel();
        $cashRegister         = new CashRegisterModel();
        $accountModel         = new SupplierAccountModel();

        foreach ($creditChecks['payments'] as $payment) {
            $purchasePaymentModel->insert([
                'purchase_id'       => $purchaseId,
                'payment_method_id' => (int) $payment['method']['id'],
                'amount'            => $payment['amount'],
                'reference'         => $payment['reference'],
                'user_id'           => $userId,
            ]);

            // El pago reduce la cuenta por pagar.
            $accountModel->addBalance($supplierId, -abs((float) $payment['amount']));

            $reg = $cashRegister->getOrOpen($userId, $warehouseId);
            $cashRegister->addMovement(
                (int) $reg['id'],
                $userId,
                'egreso',
                'Pago compra ' . $invoice,
                (float) $payment['amount'],
                'purchases',
                $purchaseId
            );
        }

        $this->audit->recordAction('create', 'purchases', 'purchases', $purchaseId, [], ['invoice_number' => $invoice]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return ['ok' => false, 'error' => 'No se pudo registrar la compra.'];
        }

        return ['ok' => true, 'id' => $purchaseId, 'invoice' => $invoice];
    }

    /**
     * Valida la lista de pagos y devuelve {ok, payments, paid_total}.
     */
    protected function validatePayments(int $userId, array $payments): array
    {
        $paidTotal = 0.0;
        $list      = [];

        if (empty($payments)) {
            return ['ok' => true, 'payments' => [], 'paid_total' => 0];
        }

        foreach ($payments as $payment) {
            $amount    = (float) ($payment['amount'] ?? 0);
            $methodId  = (int) ($payment['method_id'] ?? 0);

            if ($methodId <= 0 || $amount <= 0) {
                continue;
            }

            $method = (new PaymentMethodModel())->find($methodId);
            if ($method === null) {
                return ['ok' => false, 'error' => 'Método de pago inválido.'];
            }

            $paidTotal += $amount;
            $list[] = ['method' => $method, 'amount' => $amount, 'reference' => $payment['reference'] ?? null];
        }

        return ['ok' => true, 'payments' => $list, 'paid_total' => $paidTotal];
    }

    protected function factorFor(int $productId, int $unitId): float
    {
        foreach ($this->productUnits->forProduct($productId) as $presentation) {
            if ((int) $presentation['unit_id'] === $unitId) {
                return (float) ($presentation['factor'] ?? 1);
            }
        }

        return 1;
    }

    /**
     * Registra un pago adicional a una compra recibida.
     *
     * @return array{ok:bool, error?:string}
     */
    public function registrarPago(int $userId, int $purchaseId, int $methodId, float $amount, ?string $reference = null): array
    {
        $purchase = (new PurchaseModel())->find($purchaseId);
        if ($purchase === null) {
            return ['ok' => false, 'error' => 'Compra no encontrada.'];
        }

        if ($purchase['status'] === 'cancelled') {
            return ['ok' => false, 'error' => 'No se puede pagar una compra anulada.'];
        }

        if ($methodId <= 0 || $amount <= 0) {
            return ['ok' => false, 'error' => 'Monto o método de pago inválido.'];
        }

        $method = (new PaymentMethodModel())->find($methodId);
        if ($method === null) {
            return ['ok' => false, 'error' => 'Método de pago inválido.'];
        }

        $paidSoFar = 0.0;
        foreach ((new PurchasePaymentModel())->forPurchase($purchaseId) as $p) {
            $paidSoFar += (float) $p['amount'];
        }

        $outstanding = (float) $purchase['total'] - $paidSoFar;
        if ($amount > $outstanding + 0.01) {
            return ['ok' => false, 'error' => 'El pago supera el saldo pendiente (' . number_format(max(0, $outstanding), 2) . ').'];
        }

        $supplierId = (int) $purchase['supplier_id'];

        $db = db_connect();
        $db->transStart();

        (new PurchasePaymentModel())->insert([
            'purchase_id'       => $purchaseId,
            'payment_method_id' => $methodId,
            'amount'            => $amount,
            'reference'         => $reference,
            'user_id'           => $userId,
        ]);

        (new SupplierAccountModel())->addBalance($supplierId, -abs((float) $amount));

        $reg = (new CashRegisterModel())->getOrOpen($userId, (int) $purchase['warehouse_id']);
        (new CashRegisterModel())->addMovement(
            (int) $reg['id'],
            $userId,
            'egreso',
            'Abono compra ' . $purchase['invoice_number'],
            (float) $amount,
            'purchases',
            $purchaseId
        );

        $newPaid = $paidSoFar + $amount;
        $newStatus = $newPaid >= (float) $purchase['total'] - 0.01 ? 'paid' : 'partial';
        (new PurchaseModel())->update($purchaseId, ['payment_status' => $newStatus]);

        $this->audit->recordAction('pay', 'purchases', 'supplier_payments', $purchaseId);

        $db->transComplete();

        return $db->transStatus() === false
            ? ['ok' => false, 'error' => 'No se pudo registrar el pago.']
            : ['ok' => true];
    }

    /**
     * Anula una compra: revierte stock, cuentas por pagar y pagos.
     */
    public function anular(int $purchaseId, ?string $reason = null): array
    {
        $purchase = (new PurchaseModel())->find($purchaseId);
        if ($purchase === null) {
            return ['ok' => false, 'error' => 'Compra no encontrada.'];
        }

        if ($purchase['status'] === 'cancelled') {
            return ['ok' => false, 'error' => 'La compra ya está anulada.'];
        }

        $userId     = (int) (session()->get('user_id') ?? 0);
        $supplierId = (int) $purchase['supplier_id'];
        $warehouseId = (int) $purchase['warehouse_id'];
        $orderId    = (int) ($purchase['purchase_order_id'] ?? 0);
        $invoice    = $purchase['invoice_number'];

        $db = db_connect();
        $db->transStart();

        (new PurchaseModel())->update($purchaseId, [
            'status' => 'cancelled',
            'notes'  => trim(($purchase['notes'] ?? '') . PHP_EOL . '[ANULADA: ' . ($reason ?? 'sin motivo') . ']') ?: null,
        ]);

        // Revertir entrada de stock
        foreach ((new PurchaseItemModel())->forPurchase($purchaseId) as $item) {
            $this->inventario->registrar(
                (int) $item['product_id'],
                (int) $warehouseId,
                -abs((float) $item['base_quantity']),
                'salida_devolucion',
                (float) $item['unit_price'],
                ['type' => 'purchases', 'id' => $purchaseId],
                'Anulación compra ' . $invoice
            );
        }

        // Revertir cuenta por pagar (se elimina el total adeudado)
        (new SupplierAccountModel())->addBalance($supplierId, -abs((float) $purchase['total']));

        // Revertir pagos: se devuelve el dinero (ingreso de caja + saldo del proveedor)
        $cashRegister = new CashRegisterModel();
        foreach ((new PurchasePaymentModel())->forPurchase($purchaseId) as $payment) {
            (new SupplierAccountModel())->addBalance($supplierId, (float) $payment['amount']);

            $reg = $cashRegister->getOrOpen($userId, $warehouseId);
            $cashRegister->addMovement(
                (int) $reg['id'],
                $userId,
                'ingreso',
                'Devolución pago compra anulada ' . $invoice,
                (float) $payment['amount'],
                'purchases',
                $purchaseId
            );
        }

        // Si vino de una orden, regresarla a aprobada
        if ($orderId > 0) {
            $this->orders->update($orderId, ['status' => 'approved']);
        }

        $this->audit->recordAction('annul', 'purchases', 'purchases', $purchaseId);

        $db->transComplete();

        return $db->transStatus() === false
            ? ['ok' => false, 'error' => 'No se pudo anular la compra.']
            : ['ok' => true];
    }
}