<?php

namespace App\Services;

use CodeIgniter\Database\BaseBuilder;

/**
 * Reportes agregados de la Fase 7. Solo lectura; toda la lógica de
 * consultas consolidadas para ventas, utilidad, inventario, productos,
 * compras, cartera de clientes/proveedores y caja.
 */
class ReporteService
{
    protected $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /** Aplica rango de fechas sobre una columna DATETIME. */
    protected function range(BaseBuilder $q, string $column, ?string $from, ?string $to): BaseBuilder
    {
        if (! empty($from)) {
            $q->where($column . ' >=', $from . ' 00:00:00');
        }
        if (! empty($to)) {
            $q->where($column . ' <=', $to . ' 23:59:59');
        }

        return $q;
    }

    // =========================================================================
    // VENTAS
    // =========================================================================

    public function ventasResumen(?string $from, ?string $to): array
    {
        $q = $this->db->table('sales')
            ->select('COUNT(*) AS n, COALESCE(SUM(total),0) AS total, COALESCE(SUM(cost_total),0) AS costo')
            ->where('status', 'completed');
        $this->range($q, 'created_at', $from, $to);
        $row   = $q->get()->getRowArray();
        $total = (float) $row['total'];
        $costo = (float) $row['costo'];
        $n     = (int) $row['n'];

        return [
            'n'         => $n,
            'total'     => $total,
            'costo'     => $costo,
            'utilidad'  => $total - $costo,
            'margen'    => $total > 0 ? round((($total - $costo) / $total) * 100, 2) : 0.0,
            'promedio'  => $n > 0 ? $total / $n : 0.0,
        ];
    }

    public function ventasPorDia(?string $from, ?string $to): array
    {
        $q = $this->db->table('sales')
            ->select('DATE(created_at) AS fecha, COUNT(*) AS n, COALESCE(SUM(total),0) AS total')
            ->where('status', 'completed');
        $this->range($q, 'created_at', $from, $to);

        return $q->groupBy('DATE(created_at)')->orderBy('fecha', 'ASC')->get()->getResultArray();
    }

    public function ventasPorVendedor(?string $from, ?string $to): array
    {
        $q = $this->db->table('sales')
            ->select('users.name AS vendedor, COUNT(sales.id) AS n, COALESCE(SUM(sales.total),0) AS total')
            ->join('users', 'users.id = sales.user_id', 'left')
            ->where('sales.status', 'completed');
        $this->range($q, 'sales.created_at', $from, $to);

        return $q->groupBy('users.id, users.name')->orderBy('total', 'DESC')->get()->getResultArray();
    }

    public function ventasPorMetodo(?string $from, ?string $to): array
    {
        $q = $this->db->table('sale_payments sp')
            ->select('pm.name AS metodo, pm.code AS codigo, COUNT(sp.id) AS n, COALESCE(SUM(sp.amount),0) AS total')
            ->join('sales s', 's.id = sp.sale_id', 'left')
            ->join('payment_methods pm', 'pm.id = sp.payment_method_id', 'left')
            ->where('s.status', 'completed');
        $this->range($q, 's.created_at', $from, $to);

        return $q->groupBy('pm.id, pm.name, pm.code')->orderBy('total', 'DESC')->get()->getResultArray();
    }

    public function topProductos(?string $from, ?string $to, int $limit = 10): array
    {
        $q = $this->db->table('sale_items si')
            ->select('p.id, p.name AS producto, p.code AS codigo, u.abbreviation AS unidad,
                      SUM(si.base_quantity) AS cantidad, COALESCE(SUM(si.subtotal),0) AS total')
            ->join('sales s', 's.id = si.sale_id', 'left')
            ->join('products p', 'p.id = si.product_id', 'left')
            ->join('units u', 'u.id = p.base_unit_id', 'left')
            ->where('s.status', 'completed');
        $this->range($q, 's.created_at', $from, $to);

        return $q->groupBy('p.id, p.name, p.code, u.abbreviation')
            ->orderBy('total', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    public function ultimasVentas(int $limit = 8): array
    {
        return $this->db->table('sales')
            ->select('sales.invoice_number, sales.total, sales.payment_status, sales.status, sales.created_at, c.name AS cliente')
            ->join('customers c', 'c.id = sales.customer_id', 'left')
            ->where('sales.status', 'completed')
            ->orderBy('sales.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    // =========================================================================
    // UTILIDAD
    // =========================================================================

    public function utilidadPorMes(?string $from, ?string $to): array
    {
        $q = $this->db->table('sales')
            ->select('DATE_FORMAT(created_at, "%Y-%m") AS mes,
                      COUNT(*) AS n,
                      COALESCE(SUM(total),0) AS ventas,
                      COALESCE(SUM(cost_total),0) AS costo')
            ->where('status', 'completed');
        $this->range($q, 'created_at', $from, $to);

        return $q->groupBy('DATE_FORMAT(created_at, "%Y-%m")')->orderBy('mes', 'ASC')->get()->getResultArray();
    }

    // =========================================================================
    // INVENTARIO (existencias valorizadas)
    // =========================================================================

    public function inventarioResumen(): array
    {
        $row = $this->db->query(
            "SELECT COUNT(DISTINCT ps.product_id) AS n,
                    COALESCE(SUM(ps.quantity),0) AS uds,
                    COALESCE(SUM(ps.quantity * p.purchase_price),0) AS valor_costo,
                    COALESCE(SUM(ps.quantity * p.sale_price),0) AS valor_venta
             FROM product_stock ps
             INNER JOIN products p ON p.id = ps.product_id
             WHERE p.type = 'product' AND p.is_active = 1"
        )->getRowArray();

        $valorCosto = (float) $row['valor_costo'];

        return [
            'n'          => (int) $row['n'],
            'uds'        => (float) $row['uds'],
            'valor_costo' => $valorCosto,
            'valor_venta' => (float) $row['valor_venta'],
            'utilidad_potencial' => (float) $row['valor_venta'] - $valorCosto,
        ];
    }

    public function inventarioValorizado(?int $warehouseId = null, string $q = ''): array
    {
        $qb = $this->db->table('product_stock ps')
            ->select('p.id, p.code, p.name, u.abbreviation AS unidad,
                      p.purchase_price AS costo, p.sale_price AS precio, p.min_stock,
                      COALESCE(SUM(ps.quantity),0) AS cantidad,
                      COALESCE(SUM(ps.quantity * p.purchase_price),0) AS valor_costo,
                      COALESCE(SUM(ps.quantity * p.sale_price),0) AS valor_venta')
            ->join('products p', 'p.id = ps.product_id', 'left')
            ->join('units u', 'u.id = p.base_unit_id', 'left')
            ->where('p.type', 'product')
            ->where('p.is_active', 1);

        if ($warehouseId > 0) {
            $qb->where('ps.warehouse_id', $warehouseId);
        }
        if ($q !== '') {
            $qb->groupStart()
                ->like('p.name', $q)
                ->orLike('p.code', $q)
                ->orLike('p.barcode', $q)
                ->groupEnd();
        }

        return $qb->groupBy('p.id, p.code, p.name, u.abbreviation, p.purchase_price, p.sale_price, p.min_stock')
            ->orderBy('valor_venta', 'DESC')
            ->limit(150)
            ->get()
            ->getResultArray();
    }

    public function movimientosPorTipo(?string $from, ?string $to): array
    {
        $q = $this->db->table('inventory_movements')
            ->select('movement_type, COUNT(*) AS n, COALESCE(SUM(quantity),0) AS cantidad')
            ->groupBy('movement_type');
        $this->range($q, 'created_at', $from, $to);

        return $q->orderBy('movement_type', 'ASC')->get()->getResultArray();
    }

    // =========================================================================
    // COMPRAS
    // =========================================================================

    public function comprasResumen(?string $from, ?string $to): array
    {
        $q = $this->db->table('purchases')
            ->select('COUNT(*) AS n, COALESCE(SUM(total),0) AS total, SUM(status = "received") AS recibidas')
            ->where('status', 'received');
        $this->range($q, 'created_at', $from, $to);
        $row   = $q->get()->getRowArray();
        $total = (float) $row['total'];
        $n     = (int) $row['n'];

        return [
            'n'        => $n,
            'total'    => $total,
            'promedio' => $n > 0 ? $total / $n : 0.0,
        ];
    }

    public function comprasPorDia(?string $from, ?string $to): array
    {
        $q = $this->db->table('purchases')
            ->select('DATE(created_at) AS fecha, COUNT(*) AS n, COALESCE(SUM(total),0) AS total')
            ->where('status', 'received');
        $this->range($q, 'created_at', $from, $to);

        return $q->groupBy('DATE(created_at)')->orderBy('fecha', 'ASC')->get()->getResultArray();
    }

    public function comprasPorProveedor(?string $from, ?string $to): array
    {
        $q = $this->db->table('purchases')
            ->select('suppliers.company_name AS proveedor, COUNT(purchases.id) AS n, COALESCE(SUM(purchases.total),0) AS total')
            ->join('suppliers', 'suppliers.id = purchases.supplier_id', 'left')
            ->where('purchases.status', 'received');
        $this->range($q, 'purchases.created_at', $from, $to);

        return $q->groupBy('suppliers.id, suppliers.company_name')->orderBy('total', 'DESC')->get()->getResultArray();
    }

    // =========================================================================
    // CARTERA (clientes y proveedores)
    // =========================================================================

    public function carteraResumen(): array
    {
        $clientes = $this->db->query(
            "SELECT COUNT(*) AS n, COALESCE(SUM(balance),0) AS deuda,
                    COALESCE(SUM(credit_limit),0) AS cupo
             FROM customers WHERE is_active = 1 AND balance > 0"
        )->getRowArray();

        $proveedores = $this->db->query(
            "SELECT COUNT(*) AS n, COALESCE(SUM(balance),0) AS deuda
             FROM suppliers WHERE is_active = 1 AND balance > 0"
        )->getRowArray();
        $proveedores['cupo'] = (float) $this->db->query(
            'SELECT COALESCE(SUM(credit_limit),0) AS cupo FROM supplier_accounts'
        )->getRowArray()['cupo'];

        return [
            'clientes'   => $clientes,
            'proveedores' => $proveedores,
        ];
    }

    public function carteraClientes(): array
    {
        return $this->db->table('customers')
            ->select('customers.*')
            ->where('is_active', 1)
            ->where('balance >', 0)
            ->orderBy('balance', 'DESC')
            ->limit(100)
            ->get()
            ->getResultArray();
    }

    public function carteraProveedores(): array
    {
        return $this->db->table('suppliers')
            ->select('suppliers.*, sa.credit_limit AS credit_limit')
            ->join('supplier_accounts sa', 'sa.supplier_id = suppliers.id', 'left')
            ->where('suppliers.is_active', 1)
            ->where('suppliers.balance >', 0)
            ->orderBy('suppliers.balance', 'DESC')
            ->limit(100)
            ->get()
            ->getResultArray();
    }

    public function topClientes(?string $from, ?string $to, int $limit = 10): array
    {
        $q = $this->db->table('sales')
            ->select('customers.id, customers.name AS cliente, COUNT(sales.id) AS n, COALESCE(SUM(sales.total),0) AS total')
            ->join('customers', 'customers.id = sales.customer_id', 'left')
            ->where('sales.status', 'completed');
        $this->range($q, 'sales.created_at', $from, $to);

        return $q->groupBy('customers.id, customers.name')->orderBy('total', 'DESC')->limit($limit)->get()->getResultArray();
    }

    public function topProveedores(?string $from, ?string $to, int $limit = 10): array
    {
        $q = $this->db->table('purchases')
            ->select('suppliers.id, suppliers.company_name AS proveedor, COUNT(purchases.id) AS n, COALESCE(SUM(purchases.total),0) AS total')
            ->join('suppliers', 'suppliers.id = purchases.supplier_id', 'left')
            ->where('purchases.status', 'received');
        $this->range($q, 'purchases.created_at', $from, $to);

        return $q->groupBy('suppliers.id, suppliers.company_name')->orderBy('total', 'DESC')->limit($limit)->get()->getResultArray();
    }

    // =========================================================================
    // CAJA
    // =========================================================================

    public function cajaResumen(?string $from, ?string $to): array
    {
        $q = $this->db->table('cash_movements')
            ->select('COUNT(DISTINCT cash_register_id) AS cajas,
                      COALESCE(SUM(CASE WHEN type = "ingreso" THEN amount ELSE 0 END),0) AS ingresos,
                      COALESCE(SUM(CASE WHEN type = "egreso" THEN amount ELSE 0 END),0) AS egresos')
            ->where('cash_register_id IS NOT NULL', null, false);
        $this->range($q, 'created_at', $from, $to);
        $row = $q->get()->getRowArray();

        $ingresos = (float) $row['ingresos'];
        $egresos  = (float) $row['egresos'];

        return [
            'cajas'    => (int) $row['cajas'],
            'ingresos' => $ingresos,
            'egresos'  => $egresos,
            'neto'     => $ingresos - $egresos,
        ];
    }

    public function cajaRegistros(?string $from, ?string $to): array
    {
        $sql = "SELECT cr.id, cr.initial_amount AS inicial, cr.opening_date AS apertura,
                       cr.closing_date AS cierre, cr.expected_amount AS esperado,
                       cr.real_amount AS real_monto, cr.difference AS diferencia, cr.status,
                       cr.note, u.name AS usuario, w.name AS bodega,
                       (SELECT COALESCE(SUM(amount),0) FROM cash_movements cm
                         WHERE cm.cash_register_id = cr.id AND cm.type = 'ingreso') AS ingresos,
                       (SELECT COALESCE(SUM(amount),0) FROM cash_movements cm
                         WHERE cm.cash_register_id = cr.id AND cm.type = 'egreso') AS egresos
                FROM cash_registers cr
                INNER JOIN users u ON u.id = cr.user_id
                LEFT JOIN warehouses w ON w.id = cr.warehouse_id
                WHERE 1 = 1";

        $params = [];
        if (! empty($from)) {
            $sql .= ' AND DATE(cr.opening_date) >= ?';
            $params[] = $from;
        }
        if (! empty($to)) {
            $sql .= ' AND DATE(cr.opening_date) <= ?';
            $params[] = $to;
        }
        $sql .= ' ORDER BY cr.id DESC LIMIT 100';

        return $this->db->query($sql, $params)->getResultArray();
    }

    public function cajaPorConcepto(?string $from, ?string $to): array
    {
        $q = $this->db->table('cash_movements')
            ->select('concept, type, COUNT(*) AS n, COALESCE(SUM(amount),0) AS total')
            ->groupBy('concept, type');
        $this->range($q, 'created_at', $from, $to);

        return $q->orderBy('total', 'DESC')->get()->getResultArray();
    }

    // =========================================================================
    // AUXILIAR
    // =========================================================================

    public function primerdelMes(): string
    {
        return date('Y-m-01');
    }

    public function hoy(): string
    {
        return date('Y-m-d');
    }

    /**
     * Rango inmediatamente anterior de la misma duración (en días).
     * rangoAnterior('2026-08-01','2026-08-13') -> ['2026-07-19','2026-07-31'].
     */
    public function rangoAnterior(string $from, string $to): array
    {
        $dFrom = new \DateTime($from);
        $dTo   = new \DateTime($to);
        $days  = $dTo->diff($dFrom)->days + 1;
        $dFrom->modify('-' . $days . ' days');
        $dTo->modify('-' . $days . ' days');

        return [$dFrom->format('Y-m-d'), $dTo->format('Y-m-d')];
    }

    /**
     * Variación porcentual entre un valor actual y uno anterior.
     * Devuelve null si el anterior es 0 o el valor no es numérico.
     */
    public function variacion(float $actual, float $anterior): ?float
    {
        if ((float) $anterior == 0) {
            return null;
        }

        return round((($actual - $anterior) / abs((float) $anterior)) * 100, 1);
    }

    /**
     * Resumen comparativo del rango vs el período anterior para una métrica.
     * $fn: callable(ReporteService, from, to): float  — devuelve el valor de la métrica.
     * Retorna [ 'actual' => float, 'anterior' => float, 'variacion' => ?float ].
     */
    public function comparar(string $from, string $to, callable $fn): array
    {
        [$pFrom, $pTo] = $this->rangoAnterior($from, $to);

        $actual   = (float) $fn($this, $from, $to);
        $anterior = (float) $fn($this, $pFrom, $pTo);

        return [
            'actual'    => $actual,
            'anterior'  => $anterior,
            'variacion' => $this->variacion($actual, $anterior),
        ];
    }
}