<?php

namespace App\Services;

use App\Models\CashRegisterModel;
use App\Models\CustomerAccountModel;
use App\Models\DocumentSeriesModel;
use App\Models\PurchaseItemModel;
use App\Models\PurchaseModel;
use App\Models\ReturnItemModel;
use App\Models\ReturnModel;
use App\Models\SaleItemModel;
use App\Models\SaleModel;
use App\Models\SalePaymentModel;
use App\Models\SupplierAccountModel;

/**
 * Servicio central de devoluciones. Toda devolución (de venta o de compra)
 * se registra aquí de forma atómica: returns + return_items + reversión de
 * stock (entrada_devolucion / salida_devolucion) + reversión de pagos/crédito
 * o de cuenta por pagar + auditoría.
 */
class DevolucionService
{
    protected InventarioService $inventario;
    protected ReturnModel $returns;
    protected ReturnItemModel $returnItems;
    protected AuditService $audit;

    public function __construct()
    {
        $this->inventario  = new InventarioService();
        $this->returns     = new ReturnModel();
        $this->returnItems = new ReturnItemModel();
        $this->audit       = new AuditService();
    }

    /**
     * Cantidades base ya devueltas (completadas) para una venta/compra,
     * agrupadas por producto_id+unit_id.
     */
    protected function returnedBaseForDocument(string $type, int $docId): array
    {
        $rows = db_connect()->table('return_items ri')
            ->select('ri.product_id, ri.unit_id, COALESCE(SUM(ri.base_quantity),0) AS total')
            ->join('returns r', 'r.id = ri.return_id')
            ->where('r.type', $type)
            ->where($type === 'sale' ? 'r.sale_id' : 'r.purchase_id', $docId)
            ->where('r.status', 'completed')
            ->groupBy('ri.product_id, ri.unit_id')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[$row['product_id'] . ':' . $row['unit_id']] = (float) $row['total'];
        }

        return $map;
    }

    /**
     * Línea validada de devolución de venta.
     *
     * @return array{product_id:int, unit_id:int, quantity:float, base_quantity:float,
     *               unit_price:float, cost_price:float, subtotal:float, tax:float, warehouse_id:int}|null
     */
    protected function buildSaleLine(array $saleItem, float $returnedQty, float $alreadyReturnedBase, array &$errors): ?array
    {
        $soldQty     = (float) $saleItem['quantity'];
        $soldBase    = (float) $saleItem['base_quantity'];
        $factor      = $soldQty > 0 ? $soldBase / $soldQty : 1;
        $baseQty     = $returnedQty * $factor;

        if ($baseQty <= 0) {
            $errors[] = 'Cantidad inválida para ' . $saleItem['product_name'] . '.';

            return null;
        }

        if ($baseQty > $soldBase - $alreadyReturnedBase + 0.0001) {
            $errors[] = 'Cantidad a devolver supera la vendida de ' . $saleItem['product_name']
                . ' (vendido: ' . rtrim(rtrim(number_format($soldBase, 4, '.', ''), '0'), '.')
                . ', ya devuelto: ' . rtrim(rtrim(number_format($alreadyReturnedBase, 4, '.', ''), '0'), '.') . ').';

            return null;
        }

        $ratio   = $soldBase > 0 ? $baseQty / $soldBase : 0;
        $subtotal = (float) $saleItem['unit_price'] * $returnedQty;
        $discount = (float) $saleItem['discount'] * $ratio;
        $tax      = (float) $saleItem['tax'] * $ratio;

        return [
            'product_id'    => (int) $saleItem['product_id'],
            'unit_id'       => (int) $saleItem['unit_id'],
            'quantity'      => $returnedQty,
            'base_quantity' => $baseQty,
            'unit_price'    => (float) $saleItem['unit_price'],
            'cost_price'    => (float) $saleItem['cost_price'],
            'subtotal'      => $subtotal - $discount,
            'tax'           => $tax,
            'warehouse_id'  => (int) $saleItem['warehouse_id'],
        ];
    }

    /**
     * Devuelve parte (o todo) de una venta.
     * $lines: lista de arrays [product_id, unit_id, quantity].
     *
     * @return array{ok:bool, id?:int, code?:string, error?:string}
     */
    public function devolverVenta(int $userId, int $saleId, array $lines, ?int $warehouseId = null, ?string $reason = null): array
    {
        $sale = (new SaleModel())->find($saleId);
        if ($sale === null) {
            return ['ok' => false, 'error' => 'Venta no encontrada.'];
        }

        if ($sale['status'] !== 'completed') {
            return ['ok' => false, 'error' => 'La venta debe estar completada para poder devolverla.'];
        }

        if (empty($lines)) {
            return ['ok' => false, 'error' => 'Selecciona al menos un producto a devolver.'];
        }

        $saleItems       = (new SaleItemModel())->forSale($saleId);
        $alreadyReturned = $this->returnedBaseForDocument('sale', $saleId);

        $errors   = [];
        $built    = [];
        $subtotal = 0.0;
        $tax      = 0.0;

        foreach ($lines as $line) {
            $productId = (int) ($line['product_id'] ?? 0);
            $unitId    = (int) ($line['unit_id'] ?? 0);
            $qty       = (float) ($line['quantity'] ?? 0);

            if ($qty <= 0) {
                continue;
            }

            $saleItem = null;
            foreach ($saleItems as $it) {
                if ((int) $it['product_id'] === $productId && (int) $it['unit_id'] === $unitId) {
                    $saleItem = $it;
                    break;
                }
            }

            if ($saleItem === null) {
                $errors[] = 'Producto no encontrado en la venta (#' . $productId . ').';
                continue;
            }

            $key     = $productId . ':' . $unitId;
            $already = (float) ($alreadyReturned[$key] ?? 0);

            $l = $this->buildSaleLine($saleItem, $qty, $already, $errors);
            if ($l === null) {
                continue;
            }

            $alreadyReturned[$key] = ($alreadyReturned[$key] ?? 0) + $l['base_quantity'];
            $built[]    = $l;
            $subtotal  += $l['subtotal'];
            $tax       += $l['tax'];
        }

        if (! empty($errors)) {
            return ['ok' => false, 'error' => implode(' ', $errors)];
        }

        if (empty($built)) {
            return ['ok' => false, 'error' => 'No hay líneas válidas para devolver.'];
        }

        $total    = $subtotal + $tax;
        $useWh    = $warehouseId ?: (int) ($built[0]['warehouse_id'] ?? 0);
        $payments = (new SalePaymentModel())->forSale($saleId);
        $saleTotal = (float) $sale['total'];
        $customerId = (int) $sale['customer_id'];

        $db = db_connect();
        $db->transStart();

        $code     = (new DocumentSeriesModel())->nextFor('return');
        $returnId = (int) $this->returns->insert([
            'code'             => $code,
            'type'             => 'sale',
            'sale_id'          => $saleId,
            'purchase_id'      => null,
            'warehouse_id'     => $useWh > 0 ? $useWh : null,
            'user_id'          => $userId,
            'cash_register_id' => $sale['cash_register_id'] ? (int) $sale['cash_register_id'] : null,
            'subtotal'         => round($subtotal, 2),
            'tax'              => round($tax, 2),
            'total'            => round($total, 2),
            'reason'           => ! empty($reason) ? mb_substr((string) $reason, 0, 1000) : null,
            'status'           => 'completed',
        ]);

        foreach ($built as $l) {
            $this->returnItems->insert([
                'return_id'     => $returnId,
                'product_id'    => $l['product_id'],
                'unit_id'       => $l['unit_id'],
                'quantity'      => $l['quantity'],
                'base_quantity' => $l['base_quantity'],
                'unit_price'    => $l['unit_price'],
                'subtotal'      => $l['subtotal'],
            ]);

            $this->inventario->registrar(
                $l['product_id'],
                $l['warehouse_id'],
                $l['base_quantity'],
                'entrada_devolucion',
                $l['cost_price'],
                ['type' => 'returns', 'id' => $returnId],
                'Devolución ' . $code
            );
        }

        // Reversar/ajustar pagos: crédito reduce saldo del cliente; efectivo/tarjeta/etc.
        // generan un egreso de caja proporcional al total devuelto.
        $cashRegister = new CashRegisterModel();
        $accountModel = new CustomerAccountModel();
        foreach ($payments as $payment) {
            if ($saleTotal <= 0) {
                break;
            }
            $share = $total * ((float) $payment['amount'] / $saleTotal);
            if ($share <= 0.01) {
                continue;
            }

            if ((int) $payment['is_credit'] === 1) {
                if ($customerId > 0) {
                    $accountModel->addBalance($customerId, -$share);
                }
            } else {
                $reg = $cashRegister->getOrOpen($userId, $useWh > 0 ? $useWh : null);
                $cashRegister->addMovement(
                    (int) $reg['id'],
                    $userId,
                    'egreso',
                    'Devolución venta ' . $code,
                    $share,
                    'returns',
                    $returnId
                );
            }
        }

        $this->audit->recordAction('create', 'returns', 'returns', $returnId, [], ['code' => $code]);

        $db->transComplete();

        return $db->transStatus() === false
            ? ['ok' => false, 'error' => 'No se pudo registrar la devolución.']
            : ['ok' => true, 'id' => $returnId, 'code' => $code];
    }

    /**
     * Línea validada de devolución de compra.
     * Distribuye de forma proporcional el descuento e impuesto del encabezado de la compra.
     */
    protected function buildPurchaseLine(array $purchaseItem, array $purchase, float $returnedQty, float $alreadyReturnedBase, array &$errors): ?array
    {
        $boughtQty  = (float) $purchaseItem['quantity'];
        $boughtBase = (float) $purchaseItem['base_quantity'];
        $factor     = $boughtQty > 0 ? $boughtBase / $boughtQty : 1;
        $baseQty    = $returnedQty * $factor;

        if ($baseQty <= 0) {
            $errors[] = 'Cantidad inválida para ' . $purchaseItem['product_name'] . '.';

            return null;
        }

        if ($baseQty > $boughtBase - $alreadyReturnedBase + 0.0001) {
            $errors[] = 'Cantidad a devolver supera la comprada de ' . $purchaseItem['product_name'] . '.';

            return null;
        }

        $gross      = (float) $purchaseItem['unit_price'] * $returnedQty;
        $purchaseSub = (float) $purchase['subtotal'];
        $ratio      = $boughtBase > 0 ? $baseQty / $boughtBase : 0;
        $discount   = $purchaseSub > 0 ? (float) $purchase['discount'] * ($gross / $purchaseSub) * $ratio : 0;
        $tax        = $purchaseSub > 0 ? (float) $purchase['tax'] * ($gross / $purchaseSub) * $ratio : 0;

        return [
            'product_id'    => (int) $purchaseItem['product_id'],
            'unit_id'       => (int) $purchaseItem['unit_id'],
            'quantity'      => $returnedQty,
            'base_quantity' => $baseQty,
            'unit_price'    => (float) $purchaseItem['unit_price'],
            'subtotal'      => $gross - $discount,
            'tax'           => $tax,
            'warehouse_id'  => 0,
        ];
    }

    /**
     * Devuelve parte (o todo) de una compra al proveedor.
     * $lines: lista de arrays [product_id, unit_id, quantity].
     *
     * @return array{ok:bool, id?:int, code?:string, error?:string}
     */
    public function devolverCompra(int $userId, int $purchaseId, array $lines, ?string $reason = null): array
    {
        $purchase = (new PurchaseModel())->find($purchaseId);
        if ($purchase === null) {
            return ['ok' => false, 'error' => 'Compra no encontrada.'];
        }

        if ($purchase['status'] !== 'received') {
            return ['ok' => false, 'error' => 'La compra debe estar recibida para poder devolverla.'];
        }

        if (empty($lines)) {
            return ['ok' => false, 'error' => 'Selecciona al menos un producto a devolver.'];
        }

        $purchaseItems  = (new PurchaseItemModel())->forPurchase($purchaseId);
        $alreadyReturned = $this->returnedBaseForDocument('purchase', $purchaseId);

        $errors   = [];
        $built    = [];
        $subtotal = 0.0;
        $tax      = 0.0;

        foreach ($lines as $line) {
            $productId = (int) ($line['product_id'] ?? 0);
            $unitId    = (int) ($line['unit_id'] ?? 0);
            $qty       = (float) ($line['quantity'] ?? 0);

            if ($qty <= 0) {
                continue;
            }

            $purchaseItem = null;
            foreach ($purchaseItems as $it) {
                if ((int) $it['product_id'] === $productId && (int) $it['unit_id'] === $unitId) {
                    $purchaseItem = $it;
                    break;
                }
            }

            if ($purchaseItem === null) {
                $errors[] = 'Producto no encontrado en la compra (#' . $productId . ').';
                continue;
            }

            $key     = $productId . ':' . $unitId;
            $already = (float) ($alreadyReturned[$key] ?? 0);

            $l = $this->buildPurchaseLine($purchaseItem, $purchase, $qty, $already, $errors);
            if ($l === null) {
                continue;
            }

            $l['warehouse_id'] = (int) $purchase['warehouse_id'];
            $alreadyReturned[$key] = ($alreadyReturned[$key] ?? 0) + $l['base_quantity'];
            $built[]    = $l;
            $subtotal  += $l['subtotal'];
            $tax       += $l['tax'];
        }

        if (! empty($errors)) {
            return ['ok' => false, 'error' => implode(' ', $errors)];
        }

        if (empty($built)) {
            return ['ok' => false, 'error' => 'No hay líneas válidas para devolver.'];
        }

        $total       = $subtotal + $tax;
        $warehouseId = (int) $purchase['warehouse_id'];
        $supplierId  = (int) $purchase['supplier_id'];

        $db = db_connect();
        $db->transStart();

        $code     = (new DocumentSeriesModel())->nextFor('return');
        $returnId = (int) $this->returns->insert([
            'code'             => $code,
            'type'             => 'purchase',
            'sale_id'          => null,
            'purchase_id'      => $purchaseId,
            'warehouse_id'     => $warehouseId > 0 ? $warehouseId : null,
            'user_id'          => $userId,
            'cash_register_id' => null,
            'subtotal'         => round($subtotal, 2),
            'tax'              => round($tax, 2),
            'total'            => round($total, 2),
            'reason'           => ! empty($reason) ? mb_substr((string) $reason, 0, 1000) : null,
            'status'           => 'completed',
        ]);

        foreach ($built as $l) {
            $this->returnItems->insert([
                'return_id'     => $returnId,
                'product_id'    => $l['product_id'],
                'unit_id'       => $l['unit_id'],
                'quantity'      => $l['quantity'],
                'base_quantity' => $l['base_quantity'],
                'unit_price'    => $l['unit_price'],
                'subtotal'      => $l['subtotal'],
            ]);

            $this->inventario->registrar(
                $l['product_id'],
                $l['warehouse_id'],
                -abs($l['base_quantity']),
                'salida_devolucion',
                (float) $l['unit_price'] / ($l['base_quantity'] > 0 ? $l['base_quantity'] / $l['quantity'] : 1),
                ['type' => 'returns', 'id' => $returnId],
                'Devolución compra ' . $code
            );
        }

        // Reversión de cuenta por pagar: la deuda con el proveedor baja.
        (new SupplierAccountModel())->addBalance($supplierId, -abs($total));

        $this->audit->recordAction('create', 'returns', 'returns', $returnId, [], ['code' => $code]);

        $db->transComplete();

        return $db->transStatus() === false
            ? ['ok' => false, 'error' => 'No se pudo registrar la devolución.']
            : ['ok' => true, 'id' => $returnId, 'code' => $code];
    }
}
