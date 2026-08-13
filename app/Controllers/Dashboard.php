<?php

namespace App\Controllers;

class Dashboard extends BaseController
{
    public function index()
    {
        $db  = db_connect();
        $hoy = date('Y-m-d');

        $kpi = [];

        $row = $db->table('sales')
            ->select('COUNT(*) AS total, COALESCE(SUM(total),0) AS ventas')
            ->where('status', 'completed')
            ->where('created_at >=', $hoy . ' 00:00:00')
            ->where('created_at <=', $hoy . ' 23:59:59')
            ->get()
            ->getRowArray();

        $kpi['ventas_hoy_cantidad'] = (int) $row['total'];
        $kpi['ventas_hoy']          = (float) $row['ventas'];

        $row = $db->table('purchases')
            ->select('COUNT(*) AS total, COALESCE(SUM(total),0) AS compras')
            ->where('status', 'received')
            ->where('created_at >=', $hoy . ' 00:00:00')
            ->where('created_at <=', $hoy . ' 23:59:59')
            ->get()
            ->getRowArray();

        $kpi['compras_hoy'] = (float) $row['compras'];

        $row = $db->table('customers')
            ->select('COUNT(*) AS n, COALESCE(SUM(balance),0) AS balance')
            ->where('is_active', 1)
            ->where('balance >', 0)
            ->get()
            ->getRowArray();

        $kpi['clientes_deudores'] = (int) $row['n'];
        $kpi['cuentas_cobrar']    = (float) $row['balance'];

        $row = $db->query(
            "SELECT COUNT(*) AS n FROM product_stock ps
             INNER JOIN products p ON p.id = ps.product_id
             WHERE p.type = 'product' AND p.is_active = 1
               AND ps.quantity <= p.min_stock AND p.min_stock > 0"
        )->getRowArray();

        $kpi['productos_bajo_stock'] = (int) $row['n'];

        /* Tendencia vs el día anterior (badges de las KPI) */
        $ayer = date('Y-m-d', strtotime('-1 day'));
        $row = $db->table('sales')
            ->select('COALESCE(SUM(total),0) AS ventas, COUNT(*) AS n')
            ->where('status', 'completed')
            ->where('created_at >=', $ayer . ' 00:00:00')
            ->where('created_at <=', $ayer . ' 23:59:59')
            ->get()
            ->getRowArray();
        $kpi['ventas_ayer']          = (float) $row['ventas'];
        $kpi['ventas_ayer_cantidad'] = (int) $row['n'];

        $row = $db->table('purchases')
            ->select('COALESCE(SUM(total),0) AS compras')
            ->where('status', 'received')
            ->where('created_at >=', $ayer . ' 00:00:00')
            ->where('created_at <=', $ayer . ' 23:59:59')
            ->get()
            ->getRowArray();
        $kpi['compras_ayer'] = (float) $row['compras'];

        /* ---- KPIs del mes (ventas, compras, utilidad, ticket) ---- */
        $iniMes = date('Y-m-01') . ' 00:00:00';
        $finMes = $hoy . ' 23:59:59';

        $row = $db->table('sales')
            ->select('COUNT(*) AS n, COALESCE(SUM(total),0) AS v, COALESCE(SUM(total - cost_total),0) AS u')
            ->where('status', 'completed')
            ->where('created_at >=', $iniMes)
            ->where('created_at <=', $finMes)
            ->get()
            ->getRowArray();
        $kpi['ventas_mes']           = (float) $row['v'];
        $kpi['ventas_mes_cantidad']  = (int) $row['n'];
        $kpi['utilidad_mes']         = (float) $row['u'];
        $kpi['ticket_promedio']      = (int) $row['n'] > 0 ? (float) $row['v'] / (int) $row['n'] : 0;

        $antIni = date('Y-m-01', strtotime('first day of last month')) . ' 00:00:00';
        $antFin = date('Y-m-t', strtotime('last day of last month')) . ' 23:59:59';

        $row = $db->table('sales')
            ->select('COALESCE(SUM(total),0) AS v, COALESCE(SUM(total - cost_total),0) AS u')
            ->where('status', 'completed')
            ->where('created_at >=', $antIni)
            ->where('created_at <=', $antFin)
            ->get()
            ->getRowArray();
        $kpi['ventas_mes_ant']    = (float) $row['v'];
        $kpi['utilidad_mes_ant']  = (float) $row['u'];

        $row = $db->table('purchases')
            ->select('COALESCE(SUM(total),0) AS c')
            ->where('status', 'received')
            ->where('created_at >=', $iniMes)
            ->where('created_at <=', $finMes)
            ->get()
            ->getRowArray();
        $kpi['compras_mes'] = (float) $row['c'];

        $row = $db->table('purchases')
            ->select('COALESCE(SUM(total),0) AS c')
            ->where('status', 'received')
            ->where('created_at >=', $antIni)
            ->where('created_at <=', $antFin)
            ->get()
            ->getRowArray();
        $kpi['compras_mes_ant'] = (float) $row['c'];

        /* ---- Catálogo: clientes y productos activos ---- */
        $kpi['clientes_activos']  = (int) $db->table('customers')->where('is_active', 1)->countAllResults();
        $kpi['productos_activos'] = (int) $db->table('products')->where('type', 'product')->where('is_active', 1)->countAllResults();

        /* ---- Estado de la caja del día ---- */
        $row = $db->query(
            "SELECT
                 COALESCE(SUM(CASE WHEN type = 'ingreso' THEN amount ELSE 0 END),0) AS ing,
                 COALESCE(SUM(CASE WHEN type = 'egreso' THEN amount ELSE 0 END),0) AS egr
              FROM cash_movements
              WHERE created_at >= ? AND created_at <= ?",
            [$hoy . ' 00:00:00', $hoy . ' 23:59:59']
        )->getRowArray();
        $caja['ingresos'] = (float) $row['ing'];
        $caja['egresos']  = (float) $row['egr'];
        $caja['neto']     = $caja['ingresos'] - $caja['egresos'];

        /* ---- Gráfica: ventas de los últimos 7 días (área ApexCharts) ---- */
        $filas = $db->query(
            "SELECT DATE(created_at) AS fecha, COALESCE(SUM(total),0) AS total
             FROM sales
             WHERE status = 'completed'
               AND created_at >= ?
               AND created_at <= ?
             GROUP BY DATE(created_at)
             ORDER BY fecha ASC",
            [date('Y-m-d', strtotime('-6 days')) . ' 00:00:00', $hoy . ' 23:59:59']
        )->getResultArray();
        $porDia = [];
        foreach ($filas as $f) {
            $porDia[$f['fecha']] = (float) $f['total'];
        }
        $labels7d = [];
        $values7d = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-$i days"));
            $labels7d[] = date('D', strtotime($d));
            $values7d[] = $porDia[$d] ?? 0;
        }
        $grafico['ventas7d_labels'] = $labels7d;
        $grafico['ventas7d_values'] = $values7d;

        /* ---- Gráfica: ventas del mes por estado de pago (dona) ---- */
        $filas = $db->query(
            "SELECT payment_status, COUNT(*) AS n, COALESCE(SUM(total),0) AS total
             FROM sales
             WHERE status = 'completed'
               AND created_at >= ?
               AND created_at <= ?
             GROUP BY payment_status",
            [date('Y-m-01') . ' 00:00:00', $hoy . ' 23:59:59']
        )->getResultArray();
        $nombresEstados = ['paid' => 'Pagada', 'credit' => 'Crédito', 'partial' => 'Parcial'];
        $grafico['donut_categorias'] = [];
        $grafico['donut_valores']    = [];
        $grafico['donut_totales']    = [];
        foreach ($filas as $f) {
            $grafico['donut_categorias'][] = $nombresEstados[$f['payment_status']] ?? $f['payment_status'];
            $grafico['donut_valores'][]    = (float) $f['total'];
            $grafico['donut_totales'][]    = (int) $f['n'];
        }
        if (empty($grafico['donut_valores'])) {
            $grafico['donut_categorias'] = ['Sin ventas'];
            $grafico['donut_valores']    = [1];
            $grafico['donut_totales']    = [0];
        }

        $lowStock = $db->query(
            "SELECT p.id, p.name, u.abbreviation AS unidad, ps.quantity, p.min_stock
             FROM product_stock ps
             INNER JOIN products p ON p.id = ps.product_id
             INNER JOIN units u ON u.id = p.base_unit_id
             WHERE p.type = 'product' AND p.is_active = 1 AND p.min_stock > 0
               AND ps.quantity <= p.min_stock
             ORDER BY ps.quantity ASC
             LIMIT 10"
        )->getResultArray();

        $topProducts = $db->query(
            "SELECT p.name, u.abbreviation AS unidad,
                    SUM(si.base_quantity) AS cantidad,
                    SUM(si.subtotal) AS vendido
             FROM sale_items si
             INNER JOIN sales s ON s.id = si.sale_id
             INNER JOIN products p ON p.id = si.product_id
             INNER JOIN units u ON u.id = p.base_unit_id
             WHERE s.status = 'completed'
             GROUP BY p.id, p.name, u.abbreviation
             ORDER BY vendido DESC
             LIMIT 5"
        )->getResultArray();

        /* ---- Gráfica: top productos más vendidos (barras) ---- */
        $grafico['top_labels'] = [];
        $grafico['top_values'] = [];
        foreach ($topProducts as $t) {
            $grafico['top_labels'][] = esc($t['name']);
            $grafico['top_values'][] = (float) $t['cantidad'];
        }

        $recentSales = $db->table('sales')
            ->select('sales.id, sales.invoice_number, sales.total, sales.payment_status, sales.created_at, c.name AS cliente, u.name AS vendedor')
            ->join('customers as c', 'c.id = sales.customer_id', 'left')
            ->join('users as u', 'u.id = sales.user_id', 'left')
            ->where('sales.status', 'completed')
            ->orderBy('sales.id', 'DESC')
            ->limit(8)
            ->get()
            ->getResultArray();

        return $this->view('dashboard/index', [
            'title'         => 'Dashboard',
            'kpi'           => $kpi,
            'grafico'       => $grafico,
            'caja'          => $caja,
            'lowStock'      => $lowStock,
            'topProducts'   => $topProducts,
            'recentSales'   => $recentSales,
        ]);
    }
}