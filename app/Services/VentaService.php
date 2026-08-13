<?php

namespace App\Services;

use App\Services\AuditService;
use App\Models\CashRegisterModel;
use App\Models\CustomerAccountModel;
use App\Models\CustomerModel;
use App\Models\DocumentSeriesModel;
use App\Models\PaymentMethodModel;
use App\Models\ProductModel;
use App\Models\ProductStockModel;
use App\Models\ProductUnitModel;
use App\Models\SaleItemModel;
use App\Models\SaleModel;
use App\Models\SalePaymentModel;

/**
 * Servicio central de ventas. Toda venta se crea aquí, de forma atómica:
 * sale + sale_items + salida de stock + inventory_movements + pagos + caja + crédito.
 */
class VentaService
{
    protected ProductModel $products;
    protected ProductUnitModel $productUnits;
    protected ProductStockModel $stock;
    protected InventarioService $inventario;
    protected SaleModel $sales;
    protected AuditService $audit;

    public function __construct()
    {
        $this->products      = new ProductModel();
        $this->productUnits  = new ProductUnitModel();
        $this->stock         = new ProductStockModel();
        $this->inventario    = new InventarioService();
        $this->sales         = new SaleModel();
        $this->audit         = new AuditService();
    }

    /**
     * Estructura validada de una línea de venta.
     *
     * @return array{product_id:int, unit_id:int, warehouse_id:int, quantity:float,
     *               factor:float, base_quantity:float, unit_price:float, cost_price:float,
     *               tax_rate:float, discount:float, tax:float, subtotal:float}|null
     */
    protected function buildLine(int $productId, int $unitId, int $warehouseId, float $quantity, float $discountPercent, array &$errors): ?array
    {
        $product = $this->products->findWithRelations($productId);
        if ($product === null || (int) $product['is_active'] !== 1 || $product['type'] !== 'product') {
            $errors[] = 'Producto inválido o inactivo (#' . $productId . ').';

            return null;
        }

        if ($unitId <= 0) {
            $unitId = (int) $product['base_unit_id'];
        }

        $units = $this->productUnits->forProduct($productId);
        $unit  = null;
        foreach ($units as $presentation) {
            if ((int) $presentation['unit_id'] === $unitId) {
                $unit = $presentation;
                break;
            }
        }

        $factor     = $unit !== null ? (float) ($unit['factor'] ?? 1) : 1;
        $unitPrice  = $unit !== null && (float) ($unit['sale_price'] ?? 0) > 0 ? (float) $unit['sale_price'] : (float) $product['sale_price'];
        $costPrice  = $unit !== null && (float) ($unit['purchase_price'] ?? 0) > 0 ? (float) $unit['purchase_price'] : (float) $product['purchase_price'];
        $baseQty    = $quantity * $factor;

        if ($baseQty <= 0) {
            $errors[] = 'Cantidad inválida para ' . $product['name'] . '.';

            return null;
        }

        $available = $this->stock->stockAt($productId, $warehouseId);
        if ($available < $baseQty - 0.0001) {
            $errors[] = 'Stock insuficiente de ' . $product['name'] . ' (disponible: ' . number_format($available, 2) . ').';

            return null;
        }

        $subtotal  = $quantity * $unitPrice;
        $discount  = round($subtotal * ($discountPercent / 100), 4);
        $taxLine   = round(($subtotal - $discount) * ((float) ($product['impuesto_rate'] ?? 0) / 100), 4);

        return [
            'product_id'     => $productId,
            'unit_id'        => $unitId,
            'warehouse_id'   => $warehouseId,
            'quantity'       => $quantity,
            'factor'         => $factor,
            'base_quantity'  => $baseQty,
            'unit_price'     => $unitPrice,
            'cost_price'     => $costPrice,
            'tax_rate'       => (float) ($product['impuesto_rate'] ?? 0),
            'discount'       => $discount,
            'tax'            => $taxLine,
            'subtotal'       => $subtotal,
        ];
    }

    /**
     * @param array $lines  Lista de arrays [product_id, unit_id, warehouse_id, quantity]
     * @param array $opts   customer_id, discount_percent, payments[], notes, register_id
     *
     * @return array{ok:bool, sale_id?:int, invoice?:string, error?:string}
     */
    public function crear(int $userId, array $lines, array $opts = []): array
    {
        if (empty($lines)) {
            return ['ok' => false, 'error' => 'El carrito está vacío.'];
        }

        $discountPercent  = max(0, min(100, (float) ($opts['discount_percent'] ?? 0)));
        $customerId       = (int) ($opts['customer_id'] ?? 1);
        $registerId       = $opts['register_id'] ? (int) $opts['register_id'] : null;
        $payments         = $opts['payments'] ?? [];

        // ---- Regla: no se puede vender sin una caja abierta ----
        $cashRegister = new CashRegisterModel();
        $register     = $registerId !== null ? $cashRegister->find($registerId) : $cashRegister->openFor($userId);
        if ($register === null || (string) $register['status'] !== 'open') {
            return ['ok' => false, 'error' => 'No hay una caja abierta. Abre una caja en el módulo Caja antes de registrar la venta.'];
        }
        $registerId = (int) $register['id'];

        // ---- Fase A: validar y calcular (sin escribir) ----
        $errors    = [];
        $built     = [];
        $subtotal  = 0.0;
        $discountT = 0.0;
        $taxT      = 0.0;
        $costT     = 0.0;

        foreach ($lines as $line) {
            $l = $this->buildLine(
                (int) $line['product_id'],
                (int) ($line['unit_id'] ?? 0),
                (int) $line['warehouse_id'],
                (float) $line['quantity'],
                $discountPercent,
                $errors
            );

            if ($l === null) {
                continue;
            }

            $built[]    = $l;
            $subtotal  += $l['subtotal'];
            $discountT += $l['discount'];
            $taxT      += $l['tax'];
            $costT     += $l['cost_price'] * $l['base_quantity'];
        }

        if (! empty($errors)) {
            return ['ok' => false, 'error' => implode(' ', $errors)];
        }

        if (empty($built)) {
            return ['ok' => false, 'error' => 'No hay líneas válidas en la venta.'];
        }

        // Pagos
        $payByMethods = [];
        $paidTotal    = 0.0;
        $creditTotal  = 0.0;

        foreach ($payments as $payment) {
            $methodId = (int) ($payment['method_id'] ?? 0);
            $amount   = (float) ($payment['amount'] ?? 0);
            if ($methodId <= 0 || $amount <= 0) {
                continue;
            }

            $method   = (new PaymentMethodModel())->find($methodId);
            if ($method === null) {
                $errors[] = 'Método de pago inválido.';
                continue;
            }

            if ((int) $method['is_credit'] === 1) {
                $creditTotal += $amount;
            } else {
                $paidTotal   += $amount;
            }

            $payByMethods[] = ['method' => $method, 'amount' => $amount, 'reference' => $payment['reference'] ?? null];
        }

        if (! empty($errors)) {
            return ['ok' => false, 'error' => implode(' ', $errors)];
        }

        $total = $subtotal - $discountT + $taxT;

        if (abs($paidTotal + $creditTotal) < 0.01) {
            return ['ok' => false, 'error' => 'Ingresa al menos un pago.'];
        }

        if (($paidTotal + $creditTotal) < $total - 0.01) {
            return ['ok' => false, 'error' => 'Los pagos no cubren el total (' . number_format($total, 2) . ').'];
        }

        if ($creditTotal > 0 && $customerId <= 0) {
            return ['ok' => false, 'error' => 'Debes seleccionar un cliente para la venta a crédito.'];
        }

        if ($creditTotal > 0 && $total - $paidTotal > 0.01) {
            $customer = (new CustomerModel())->find($customerId);
            if ($customer !== null && (float) $customer['balance'] + ($total - $paidTotal) > (float) $customer['credit_limit']) {
                return ['ok' => false, 'error' => 'El cliente excede su cupo de crédito.'];
            }
        }

        $paymentStatus = 'paid';
        if ($creditTotal > 0 && $paidTotal < 0.01) {
            $paymentStatus = 'credit';
        } elseif ($creditTotal > 0 && $paidTotal > 0.01 && $paidTotal + $creditTotal >= $total - 0.01) {
            $paymentStatus = 'partial';
        }

        // ---- Fase B: escribir de forma atómica ----
        $db  = db_connect();
        $db->transStart();

        $invoice = (new DocumentSeriesModel())->nextFor('invoice');

        $saleId = (int) $this->sales->insert([
            'invoice_number'   => $invoice,
            'customer_id'      => $customerId > 0 ? $customerId : null,
            'user_id'          => $userId,
            'cash_register_id' => $registerId,
            'subtotal'         => round($subtotal, 2),
            'discount'         => round($discountT, 2),
            'tax'              => round($taxT, 2),
            'total'            => round($total, 2),
            'cost_total'       => round($costT, 2),
            'payment_status'   => $paymentStatus,
            'status'           => 'completed',
            'notes'            => ! empty($opts['notes']) ? mb_substr((string) $opts['notes'], 0, 1000) : null,
        ]);

        $saleItemModel = new SaleItemModel();
        foreach ($built as $l) {
            $saleItemModel->insert([
                'sale_id'       => $saleId,
                'product_id'    => $l['product_id'],
                'unit_id'       => $l['unit_id'],
                'warehouse_id'  => $l['warehouse_id'],
                'quantity'      => $l['quantity'],
                'base_quantity' => $l['base_quantity'],
                'unit_price'    => $l['unit_price'],
                'cost_price'    => $l['cost_price'],
                'discount'      => $l['discount'],
                'tax'           => $l['tax'],
                'subtotal'      => $l['subtotal'],
            ]);

            $this->inventario->registrar(
                $l['product_id'],
                $l['warehouse_id'],
                -$l['base_quantity'],
                'salida_venta',
                $l['cost_price'],
                ['type' => 'sales', 'id' => $saleId],
                'Venta ' . $invoice
            );
        }

        $salePaymentModel = new SalePaymentModel();
        $accountModel     = new CustomerAccountModel();
        $cashRegister     = new CashRegisterModel();
        foreach ($payByMethods as $payment) {
            $salePaymentModel->insert([
                'sale_id'           => $saleId,
                'payment_method_id' => (int) $payment['method']['id'],
                'amount'            => $payment['amount'],
                'reference'         => $payment['reference'],
                'user_id'           => $userId,
            ]);

            if ((int) $payment['method']['is_credit'] === 1) {
                $accountModel->addBalance($customerId, $payment['amount']);
            } elseif ($registerId !== null) {
                $cashRegister->addMovement(
                    $registerId,
                    $userId,
                    'ingreso',
                    'Venta ' . $invoice,
                    $payment['amount'],
                    'sales',
                    $saleId
                );
            }
        }

        $this->audit->recordAction('create', 'sales', 'sales', $saleId);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return ['ok' => false, 'error' => 'No se pudo registrar la venta. Intenta de nuevo.'];
        }

        return ['ok' => true, 'sale_id' => $saleId, 'invoice' => $invoice];
    }

    /**
     * Anula una venta: revierte stock, movimientos, caja y crédito.
     */
    public function anular(int $saleId, ?string $reason = null): array
    {
        $sale = $this->sales->find($saleId);
        if ($sale === null) {
            return ['ok' => false, 'error' => 'Venta no encontrada.'];
        }

        if ($sale['status'] === 'cancelled') {
            return ['ok' => false, 'error' => 'La venta ya está anulada.'];
        }

        $userId = (int) (session()->get('user_id') ?? 0);
        $items    = (new SaleItemModel())->forSale($saleId);
        $payments = (new SalePaymentModel())->forSale($saleId);
        $customerId = (int) $sale['customer_id'];
        $registerId = $sale['cash_register_id'] ? (int) $sale['cash_register_id'] : null;
        $invoice    = $sale['invoice_number'];

        $db = db_connect();
        $db->transStart();

        $this->sales->update($saleId, [
            'status'        => 'cancelled',
            'cancelled_by'  => $userId > 0 ? $userId : null,
            'cancelled_at'  => date('Y-m-d H:i:s'),
            'notes'         => trim(($sale['notes'] ?? '') . PHP_EOL . '[ANULADA: ' . ($reason ?? 'sin motivo') . ']') ?: null,
        ]);

        foreach ($items as $item) {
            $this->inventario->registrar(
                (int) $item['product_id'],
                (int) $item['warehouse_id'],
                (float) $item['base_quantity'],
                'entrada_devolucion',
                (float) $item['cost_price'],
                ['type' => 'sales', 'id' => $saleId],
                'Anulación ' . $invoice
            );
        }

        $accountModel = new CustomerAccountModel();
        $cashRegister = new CashRegisterModel();
        foreach ($payments as $payment) {
            if ((int) $payment['is_credit'] === 1) {
                if ($customerId > 0) {
                    $accountModel->addBalance($customerId, -abs((float) $payment['amount']));
                }
            } elseif ($registerId !== null) {
                $cashRegister->addMovement(
                    $registerId,
                    $userId,
                    'egreso',
                    'Devolución venta anulada ' . $invoice,
                    (float) $payment['amount'],
                    'sales',
                    $saleId
                );
            }
        }

        $this->audit->recordAction('annul', 'sales', 'sales', $saleId);

        $db->transComplete();

        return $db->transStatus() === false
            ? ['ok' => false, 'error' => 'No se pudo anular la venta.']
            : ['ok' => true];
    }
}