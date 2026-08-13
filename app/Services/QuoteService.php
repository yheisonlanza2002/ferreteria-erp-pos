<?php

namespace App\Services;

use App\Models\CashRegisterModel;
use App\Models\DocumentSeriesModel;
use App\Models\ProductModel;
use App\Models\ProductUnitModel;
use App\Models\QuoteItemModel;
use App\Models\QuoteModel;
use App\Models\TaxModel;

/**
 * Servicio central de cotizaciones: crea una cotización imprimible SIN
 * tocar stock, la convierte en venta en un clic (VentaService) o la rechaza.
 */
class QuoteService
{
    protected QuoteModel $quotes;
    protected QuoteItemModel $quoteItems;
    protected ProductModel $products;
    protected ProductUnitModel $productUnits;
    protected AuditService $audit;

    public function __construct()
    {
        $this->quotes       = new QuoteModel();
        $this->quoteItems   = new QuoteItemModel();
        $this->products     = new ProductModel();
        $this->productUnits = new ProductUnitModel();
        $this->audit        = new AuditService();
    }

    /**
     * Estructura validada de una línea de cotización (precio BRUTO de venta,
     * sin descuento: el descuento global se calcula en el encabezado).
     *
     * @return array{product_id:int, unit_id:int, warehouse_id:int, quantity:float,
     *               factor:float, base_quantity:float, unit_price:float, tax_rate:float,
     *               tax:float, subtotal:float}|null
     */
    protected function buildLine(int $productId, int $unitId, int $warehouseId, float $quantity, array &$errors): ?array
    {
        $product = $this->products->findWithRelations($productId);
        if ($product === null) {
            $errors[] = 'Producto no encontrado (#' . $productId . ').';
            return null;
        }

        $productUnit = $this->productUnits->where('product_id', $productId)
            ->where('unit_id', $unitId)
            ->first();

        if ($productUnit === null || (float) $productUnit['factor'] <= 0) {
            $errors[] = 'La presentación del producto ' . $product['name'] . ' no existe.';
            return null;
        }

        if ($quantity <= 0) {
            return null;
        }

        $factor  = (float) $productUnit['factor'];
        $baseQty = $quantity * $factor;
        $tax     = (new TaxModel())->find((int) $product['tax_id']);

        $price    = (float) ($productUnit['sale_price'] > 0 ? $productUnit['sale_price'] : $product['sale_price']);
        $subtotal = $price * $quantity;

        $taxRate = $tax ? (float) $tax['rate'] / 100 : 0;
        $taxAmt  = $subtotal * $taxRate;

        return [
            'product_id'    => $productId,
            'unit_id'       => $unitId,
            'warehouse_id'  => $warehouseId,
            'quantity'      => $quantity,
            'factor'        => $factor,
            'base_quantity' => $baseQty,
            'unit_price'    => $price,
            'tax_rate'      => $taxRate,
            'tax'           => $taxAmt,
            'subtotal'      => $subtotal,
        ];
    }

    /**
     * @param array $lines  Lista de arrays [product_id, unit_id, warehouse_id, quantity]
     * @param array $opts   customer_id, warehouse_id, discount_percent, valid_until, notes
     *
     * @return array{ok:bool, quote_id?:int, code?:string, error?:string}
     */
    public function crear(int $userId, array $lines, array $opts = []): array
    {
        if (empty($lines)) {
            return ['ok' => false, 'error' => 'Agrega al menos un producto a la cotización.'];
        }

        $discountPercent = max(0, min(100, (float) ($opts['discount_percent'] ?? 0)));
        $customerId      = (int) ($opts['customer_id'] ?? 0);
        $warehouseId     = (int) ($opts['warehouse_id'] ?? 0);

        $salePriceByProduct = [];
        $errors    = [];
        $built     = [];
        $subtotal  = 0.0;
        $taxT      = 0.0;

        foreach ($lines as $line) {
            $l = $this->buildLine(
                (int) $line['product_id'],
                (int) ($line['unit_id'] ?? 0),
                (int) ($line['warehouse_id'] ?? $warehouseId),
                (float) $line['quantity'],
                $errors
            );

            if ($l === null) {
                continue;
            }

            $built[]   = $l;
            $subtotal += $l['subtotal'];
            $taxT     += $l['tax'];
            $salePriceByProduct[$l['product_id'] . ':' . $l['unit_id']] = $l['unit_price'];
        }

        if (! empty($errors)) {
            return ['ok' => false, 'error' => implode(' ', $errors)];
        }

        if (empty($built)) {
            return ['ok' => false, 'error' => 'No hay líneas válidas en la cotización.'];
        }

        $discount = $subtotal * $discountPercent / 100;
        $total    = ($subtotal - $discount) + $taxT;

        $defaultWarehouse = $warehouseId;
        foreach ($built as $i => $l) {
            if ($l['warehouse_id'] <= 0) {
                $built[$i]['warehouse_id'] = $defaultWarehouse;
            }
        }

        $useWh = $defaultWarehouse;
        foreach ($built as $l) {
            if ((int) $l['warehouse_id'] > 0) {
                $useWh = (int) $l['warehouse_id'];
                break;
            }
        }

        $validUntil = $opts['valid_until'] ?? date('Y-m-d', strtotime('+30 days'));

        $db = db_connect();
        $db->transStart();

        $code    = (new DocumentSeriesModel())->nextFor('quote');
        $quoteId = (int) $this->quotes->insert([
            'code'         => $code,
            'customer_id'  => $customerId > 0 ? $customerId : null,
            'user_id'      => $userId,
            'warehouse_id' => $useWh > 0 ? $useWh : null,
            'subtotal'     => round($subtotal, 2),
            'discount'     => round($discount, 2),
            'tax'          => round($taxT, 2),
            'total'        => round($total, 2),
            'valid_until'  => $validUntil,
            'status'       => 'pending',
            'notes'        => ! empty($opts['notes']) ? mb_substr((string) $opts['notes'], 0, 1000) : null,
        ]);

        foreach ($built as $l) {
            $this->quoteItems->insert([
                'quote_id'      => $quoteId,
                'product_id'    => $l['product_id'],
                'unit_id'       => $l['unit_id'],
                'warehouse_id'  => $l['warehouse_id'] > 0 ? $l['warehouse_id'] : null,
                'quantity'      => $l['quantity'],
                'base_quantity' => $l['base_quantity'],
                'unit_price'    => $l['unit_price'],
                'discount'      => round($l['unit_price'] * $discountPercent / 100, 4),
                'tax'           => round($l['tax'], 4),
                'subtotal'      => round($l['subtotal'] - ($l['subtotal'] * $discountPercent / 100), 4),
            ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return ['ok' => false, 'error' => 'No se pudo guardar la cotización. Intenta de nuevo.'];
        }

        $this->audit->recordAction('create', 'quotes', 'quotes', $quoteId);

        return ['ok' => true, 'quote_id' => $quoteId, 'code' => $code];
    }

    /**
     * Convierte la cotización en venta completa (stock + pagos + caja) en un clic.
     *
     * @param array $opts   payment_method_id, amount, reference, notes
     *
     * @return array{ok:bool, sale_id?:int, invoice?:string, error?:string}
     */
    public function aprobar(int $quoteId, int $userId, array $opts = []): array
    {
        $quote = $this->quotes->withData($quoteId);
        if ($quote === null) {
            return ['ok' => false, 'error' => 'Cotización no encontrada.'];
        }

        if (in_array($quote['status'], ['approved', 'declined'], true)) {
            return ['ok' => false, 'error' => 'La cotización ya fue ' . ($quote['status'] === 'approved' ? 'aprobada' : 'rechazada') . '.'];
        }

        if (empty($quote['items'])) {
            return ['ok' => false, 'error' => 'La cotización no tiene productos.'];
        }

        // Reconstruir descuento global aproximado a partir de los montos guardados
        $subtotal = (float) $quote['subtotal'];
        $discountPct = $subtotal > 0 ? round(((float) $quote['discount']) / $subtotal * 100, 2) : 0;

        $lines = [];
        foreach ($quote['items'] as $it) {
            $lines[] = [
                'product_id'   => (int) $it['product_id'],
                'unit_id'      => (int) $it['unit_id'],
                'warehouse_id' => (int) ($it['warehouse_id'] ?: $quote['warehouse_id']),
                'quantity'     => (float) $it['quantity'],
            ];
        }

        $notes = trim((string) $opts['notes']) ?: 'Venta generada desde cotización ' . $quote['code'] . '.';

        $register = null;
        if (! empty($opts['register_id'])) {
            $register = (int) $opts['register_id'];
        } else {
            $open = (new CashRegisterModel())->openFor($userId);
            if ($open !== null) {
                $register = (int) $open['id'];
            }
        }

        $sale = (new VentaService())->crear($userId, $lines, [
            'customer_id'      => (int) $quote['customer_id'],
            'discount_percent' => $discountPct,
            'payments'         => [[
                'method_id' => (int) ($opts['payment_method_id'] ?? $this->defaultMethodId()),
                'amount'    => (float) ($opts['amount'] ?? $quote['total']),
                'reference' => $opts['reference'] ?? null,
            ]],
            'notes'     => $notes,
            'register_id' => $register,
        ]);

        if ($sale['ok'] === false) {
            return $sale;
        }

        $db = db_connect();
        $db->transStart();

        $this->quotes->update($quoteId, [
            'status'      => 'approved',
            'approved_by' => $userId,
            'approved_at' => date('Y-m-d H:i:s'),
            'sale_id'     => (int) $sale['sale_id'],
        ]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return ['ok' => false, 'error' => 'La venta se creó pero no se pudo marcar la cotización como aprobada.'];
        }

        return $sale;
    }

    /**
     * Marca la cotización como rechazada (declined).
     */
    public function rechazar(int $quoteId, int $userId, ?string $reason = null): array
    {
        $quote = $this->quotes->find($quoteId);
        if ($quote === null) {
            return ['ok' => false, 'error' => 'Cotización no encontrada.'];
        }

        if (in_array($quote['status'], ['approved', 'declined'], true)) {
            return ['ok' => false, 'error' => 'La cotización ya fue ' . ($quote['status'] === 'approved' ? 'aprobada' : 'rechazada') . '.'];
        }

        $this->quotes->update($quoteId, [
            'status'      => 'declined',
            'approved_by' => $userId,
            'approved_at' => date('Y-m-d H:i:s'),
            'notes'       => trim($reason) ?: null,
        ]);

        $this->audit->recordAction('update', 'quotes', 'quotes', $quoteId);

        return ['ok' => true];
    }

    protected function defaultMethodId(): int
    {
        $row = db_connect()->table('payment_methods')->where('is_active', 1)->orderBy('is_credit', 'ASC')->orderBy('id', 'ASC')->get(1)->getRowArray();

        return $row ? (int) $row['id'] : 1;
    }
}