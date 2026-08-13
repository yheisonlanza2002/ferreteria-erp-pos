<?php

namespace App\Controllers;

use App\Models\WarehouseModel;
use App\Services\ReporteService;

class Reportes extends BaseController
{
    protected const MOVEMENT_LABELS = [
        'entrada_compra'        => 'Entrada compra',
        'salida_venta'          => 'Salida venta',
        'ajuste'                => 'Ajuste',
        'entrada'               => 'Entrada',
        'salida'                => 'Salida',
        'entrada_devolucion'    => 'Entrada devolución',
        'salida_devolucion'     => 'Salida devolución',
        'transferencia_entrada' => 'Transferencia entrada',
        'transferencia_salida'  => 'Transferencia salida',
        'ajuste_inicial'        => 'Ajuste inicial',
    ];

    protected ReporteService $reportes;

    public function __construct()
    {
        $this->reportes = new ReporteService();
    }

    /** Rango de fechas por defecto: mes en curso. */
    protected function range(): array
    {
        return [
            'from' => $this->request->getGet('from') ?: $this->reportes->primerdelMes(),
            'to'   => $this->request->getGet('to') ?: $this->reportes->hoy(),
        ];
    }

    protected function sectionView(string $view, array $data): string
    {
        [$from, $to] = array_values($this->range());

        return $this->view($view, array_merge($data, [
            'from' => $from,
            'to'   => $to,
        ]));
    }

    /**
     * Menú de reportes. Solo muestra los que el usuario puede consultar.
     */
    public function index()
    {
        if ($denied = require_perm('reports.view')) {
            return $denied;
        }

        $menu = [
            ['slug' => 'reports.sales',     'label' => 'Ventas',                     'desc' => 'Ventas por día, por vendedor y por método de pago.', 'href' => '/reportes/ventas',     'icon' => 'V'],
            ['slug' => 'reports.profit',    'label' => 'Utilidad',                   'desc' => 'Ingresos, costo de ventas y margen por mes.',         'href' => '/reportes/utilidad',   'icon' => 'U'],
            ['slug' => 'reports.inventory', 'label' => 'Inventario',                 'desc' => 'Existencias actuales valorizadas y movimientos.',     'href' => '/reportes/inventario', 'icon' => 'I'],
            ['slug' => 'reports.sales',     'label' => 'Productos más vendidos',     'desc' => 'Ranking de productos por cantidad y valor.',           'href' => '/reportes/productos',  'icon' => 'P'],
            ['slug' => 'reports.purchases', 'label' => 'Compras',                    'desc' => 'Compras por día y por proveedor.',                     'href' => '/reportes/compras',    'icon' => 'C'],
            ['slug' => 'reports.customers', 'label' => 'Clientes y proveedores',     'desc' => 'Cartera por cobrar/pagar y mayores volúmenes.',        'href' => '/reportes/clientes',   'icon' => 'CL'],
            ['slug' => 'reports.cash',      'label' => 'Caja',                       'desc' => 'Movimientos, cierres y arqueos por caja.',            'href' => '/reportes/caja',       'icon' => 'CA'],
        ];

        return $this->view('reportes/index', [
            'title'    => 'Reportes',
            'subtitle' => 'Consultas y resúmenes del negocio.',
            'menu'     => array_filter($menu, fn (array $m) => user_can($m['slug'])),
        ]);
    }

    public function ventas()
    {
        if ($denied = require_perm('reports.sales')) {
            return $denied;
        }
        [$from, $to] = array_values($this->range());

        return $this->sectionView('reportes/ventas', [
            'title'       => 'Reporte de ventas',
            'subtitle'    => 'Resumen de ' . date('d/m/Y', strtotime($from)) . ' a ' . date('d/m/Y', strtotime($to)),
            'resumen'     => $this->reportes->ventasResumen($from, $to),
            'porDia'      => $this->reportes->ventasPorDia($from, $to),
            'porVendedor' => $this->reportes->ventasPorVendedor($from, $to),
            'porMetodo'   => $this->reportes->ventasPorMetodo($from, $to),
            'ultimas'     => $this->reportes->ultimasVentas(),
            'compTotal'   => $this->reportes->comparar($from, $to, fn ($s, $f, $t) => $s->ventasResumen($f, $t)['total']),
            'compN'       => $this->reportes->comparar($from, $to, fn ($s, $f, $t) => $s->ventasResumen($f, $t)['n']),
            'compUtil'    => $this->reportes->comparar($from, $to, fn ($s, $f, $t) => $s->ventasResumen($f, $t)['utilidad']),
        ]);
    }

    public function utilidad()
    {
        if ($denied = require_perm('reports.profit')) {
            return $denied;
        }
        [$from, $to] = array_values($this->range());

        return $this->sectionView('reportes/utilidad', [
            'title'    => 'Reporte de utilidad',
            'subtitle' => 'Margen del período ' . date('d/m/Y', strtotime($from)) . ' a ' . date('d/m/Y', strtotime($to)),
            'resumen'  => $this->reportes->ventasResumen($from, $to),
            'porMes'   => $this->reportes->utilidadPorMes($from, $to),
            'compUtil' => $this->reportes->comparar($from, $to, fn ($s, $f, $t) => $s->ventasResumen($f, $t)['utilidad']),
            'compTotal' => $this->reportes->comparar($from, $to, fn ($s, $f, $t) => $s->ventasResumen($f, $t)['total']),
        ]);
    }

    public function inventario()
    {
        if ($denied = require_perm('reports.inventory')) {
            return $denied;
        }
        [$from, $to] = array_values($this->range());

        $warehouseId = (int) $this->request->getGet('warehouse_id');
        $q           = trim((string) $this->request->getGet('q'));

        return $this->sectionView('reportes/inventario', [
            'title'       => 'Reporte de inventario',
            'subtitle'    => 'Existencias valorizadas y movimientos.',
            'resumen'     => $this->reportes->inventarioResumen(),
            'rows'        => $this->reportes->inventarioValorizado($warehouseId, $q),
            'movimientos' => $this->reportes->movimientosPorTipo($from, $to),
            'warehouses'  => (new WarehouseModel())->activeList(),
            'warehouseId' => $warehouseId,
            'q'           => $q,
            'labels'      => self::MOVEMENT_LABELS,
        ]);
    }

    public function productos()
    {
        if ($denied = require_perm('reports.sales')) {
            return $denied;
        }
        [$from, $to] = array_values($this->range());

        $rows  = $this->reportes->topProductos($from, $to);
        $total = array_sum(array_map(fn ($r) => (float) $r['total'], $rows));

        return $this->sectionView('reportes/productos', [
            'title'    => 'Productos más vendidos',
            'subtitle' => 'Ranking de ' . date('d/m/Y', strtotime($from)) . ' a ' . date('d/m/Y', strtotime($to)),
            'rows'     => $rows,
            'total'    => $total,
        ]);
    }

    public function compras()
    {
        if ($denied = require_perm('reports.purchases')) {
            return $denied;
        }
        [$from, $to] = array_values($this->range());

        return $this->sectionView('reportes/compras', [
            'title'       => 'Reporte de compras',
            'subtitle'    => 'Resumen de ' . date('d/m/Y', strtotime($from)) . ' a ' . date('d/m/Y', strtotime($to)),
            'resumen'     => $this->reportes->comprasResumen($from, $to),
            'porDia'      => $this->reportes->comprasPorDia($from, $to),
            'porProveedor' => $this->reportes->comprasPorProveedor($from, $to),
            'compTotal'   => $this->reportes->comparar($from, $to, fn ($s, $f, $t) => $s->comprasResumen($f, $t)['total']),
            'compN'       => $this->reportes->comparar($from, $to, fn ($s, $f, $t) => $s->comprasResumen($f, $t)['n']),
        ]);
    }

    public function clientes()
    {
        if ($denied = require_perm('reports.customers')) {
            return $denied;
        }
        [$from, $to] = array_values($this->range());

        return $this->sectionView('reportes/clientes', [
            'title'       => 'Clientes y proveedores',
            'subtitle'    => 'Cartera y mayores volúmenes del negocio.',
            'cartera'     => $this->reportes->carteraResumen(),
            'clientes'    => $this->reportes->carteraClientes(),
            'proveedores' => $this->reportes->carteraProveedores(),
            'topClientes' => $this->reportes->topClientes($from, $to),
            'topProveedores' => $this->reportes->topProveedores($from, $to),
        ]);
    }

    public function caja()
    {
        if ($denied = require_perm('reports.cash')) {
            return $denied;
        }
        [$from, $to] = array_values($this->range());

        return $this->sectionView('reportes/caja', [
            'title'     => 'Reporte de caja',
            'subtitle'  => 'Movimientos y arqueos del período.',
            'resumen'   => $this->reportes->cajaResumen($from, $to),
            'registros' => $this->reportes->cajaRegistros($from, $to),
            'conceptos' => $this->reportes->cajaPorConcepto($from, $to),
            'compNeto'  => $this->reportes->comparar($from, $to, fn ($s, $f, $t) => $s->cajaResumen($f, $t)['neto']),
            'compIng'   => $this->reportes->comparar($from, $to, fn ($s, $f, $t) => $s->cajaResumen($f, $t)['ingresos']),
        ]);
    }
}