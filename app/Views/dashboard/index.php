<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php
$trend = function (float $hoy, float $base): ?float {
    if ($base > 0) return (($hoy - $base) / $base) * 100;
    if ($hoy > 0) return 100;
    return null;
};
$pill = function (?float $pct, string $basis): string {
    if ($pct === null) {
        return '<span class="badge rounded-pill bg-secondary-subtle text-secondary">Sin dato previo</span>';
    }
    $up = $pct >= 0;
    $cls = $up ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger';
    $arrow = $up ? '23 6 13.5 15.5 8.5 10.5 1 18' : '23 18 13.5 8.5 8.5 13.5 1 6';
    $arrow2 = $up ? '17 6 23 6 23 12' : '17 18 23 18 23 12';
    $frac = ($pct !== 0 && abs($pct) < 100 && abs($pct) !== floor(abs($pct))) ? 1 : 0;
    return '<span class="badge rounded-pill ' . $cls . ' d-inline-flex align-items-center gap-1">'
         . '<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="' . $arrow . '"/><polyline points="' . $arrow2 . '"/></svg>'
         . ($up ? '+' : '') . number_format(abs($pct), $frac) . '%</span>'
         . '<small class="text-muted-2">' . esc($basis) . '</small>';
};
$kpi = $kpi ?? [];
$caja = $caja ?? [];
$grafico = $grafico ?? [];

$_mesesES = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
$_mesesShortES = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
$nombreMes = $_mesesES[(int) date('n') - 1];
$diasMes = date('t');
?>
<!-- ============ Encabezado de acción ============ -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div class="ui-dash-greet">
    <h2 class="mb-0 fw-800">Hola, <?= esc($user['name'] ?? '') ?> 👋</h2>
    <span class="text-muted-2">
      <?php if (($kpi['productos_bajo_stock'] ?? 0) > 0): ?>
        <span class="badge bg-danger-subtle text-danger me-2"><i class="bi bi-exclamation-circle"></i> <?= (int) $kpi['productos_bajo_stock'] ?> productos bajo stock</span>
      <?php endif; ?>
      <?= esc($nombreMes) ?> · día <?= (int) date('j') ?>/<?= (int) $diasMes ?> · <?= (int) date('d') ?> <?= $_mesesShortES[(int) date('n') - 1] ?> <?= date('Y') ?>
    </span>
  </div>
  <div class="ui-dash-actions d-flex gap-2">
    <a href="<?= base_url('pos') ?>" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-2">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
      Nueva venta
    </a>
    <a href="<?= base_url('reportes') ?>" class="btn btn-outline-light text-dark border btn-sm d-inline-flex align-items-center gap-2">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
      Reportes
    </a>
  </div>
</div>

<!-- ============ KPIs principales ============ -->
<div class="row g-3 mb-3">
  <?php
  $cards = [
      [
          'label' => 'Ventas de hoy', 'value' => money($kpi['ventas_hoy'] ?? 0),
          'sub' => (($kpi['ventas_hoy_cantidad'] ?? 0) . ' factura(s)'),
          'trend' => $trend($kpi['ventas_hoy'] ?? 0, $kpi['ventas_ayer'] ?? 0), 'basis' => 'vs ayer',
          'bg' => '#eef2ff', 'fg' => '#3a57e8',
          'icon' => '<path d="M20.7 14.2a8 8 0 1 0-6.5 6.5"/><path d="M12 6v6l4 2"/><line x1="16.5" y1="20.5" x2="20.5" y2="20.5"/>',
      ],
      [
          'label' => 'Compras de hoy', 'value' => money($kpi['compras_hoy'] ?? 0),
          'sub' => 'Mercancía recibida',
          'trend' => $trend($kpi['compras_hoy'] ?? 0, $kpi['compras_ayer'] ?? 0), 'basis' => 'vs ayer',
          'bg' => '#e6f9ff', 'fg' => '#0aa2c0',
          'icon' => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
      ],
      [
          'label' => 'Ventas del mes', 'value' => money($kpi['ventas_mes'] ?? 0),
          'sub' => ($kpi['ventas_mes_cantidad'] ?? 0) . ' ventas',
          'trend' => $trend($kpi['ventas_mes'] ?? 0, $kpi['ventas_mes_ant'] ?? 0), 'basis' => 'vs mes pasado',
          'bg' => '#f3ecff', 'fg' => '#6f42c1',
          'icon' => '<path d="M3 3v18h18"/><polyline points="7 13 11 9 15 13 21 7"/><line x1="7" y1="17" x2="21" y2="17"/>',
      ],
      [
          'label' => 'Utilidad del mes', 'value' => money($kpi['utilidad_mes'] ?? 0),
          'sub' => 'Ingresos − costo',
          'trend' => $trend($kpi['utilidad_mes'] ?? 0, $kpi['utilidad_mes_ant'] ?? 0), 'basis' => 'vs mes pasado',
          'bg' => '#eafaf1', 'fg' => '#1aa053',
          'icon' => '<polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/>',
      ],
  ];
  foreach ($cards as $c): ?>
    <div class="col-xl-3 col-md-6">
      <div class="card border-0 shadow-sm hover-lift h-100 ui-kpi-card">
        <div class="card-body p-3 d-flex align-items-center justify-content-between gap-3">
          <div class="min-w-0">
            <div class="text-muted-2 small fw-600 tracking-wide text-truncate"><?= esc($c['label']) ?></div>
            <div class="h4 fw-800 mb-1 text-truncate" title="<?= esc($c['value']) ?>"><?= $c['value'] ?></div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <?= $pill($c['trend'], $c['basis']) ?>
            </div>
          </div>
          <div class="ui-kpi-box flex-shrink-0" style="background:<?= $c['bg'] ?>;color:<?= $c['fg'] ?>">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><?= $c['icon'] ?></svg>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<!-- ============ KPIs secundarios ============ -->
<div class="row g-3 mb-4">
  <?php
  $cards2 = [
      [
          'label' => 'Productos con stock bajo', 'value' => (int) ($kpi['productos_bajo_stock'] ?? 0),
          'pill' => 'Reponer', 'pillCls' => 'bg-danger-subtle text-danger',
          'sub' => 'por debajo del mínimo',
          'bg' => '#fff4e5', 'fg' => '#fd7e14',
          'icon' => '<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="M3.27 6.96 12 12.01l8.73-5.05"/><path d="M12 22.08V12"/>',
      ],
      [
          'label' => 'Cuentas por cobrar', 'value' => money($kpi['cuentas_cobrar'] ?? 0),
          'pill' => ($kpi['clientes_deudores'] ?? 0) . ' deudores', 'pillCls' => 'bg-primary-subtle text-primary',
          'sub' => 'cartera total',
          'bg' => '#fff0f6', 'fg' => '#d63384',
          'icon' => '<rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/>',
      ],
      [
          'label' => 'Clientes activos', 'value' => number_format($kpi['clientes_activos'] ?? 0),
          'pill' => 'Activos', 'pillCls' => 'bg-success-subtle text-success',
          'sub' => 'en el sistema',
          'bg' => '#eef2ff', 'fg' => '#3b82f6',
          'icon' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
      ],
      [
          'label' => 'Ticket promedio', 'value' => money($kpi['ticket_promedio'] ?? 0),
          'pill' => 'Por venta', 'pillCls' => 'bg-info-subtle text-info',
          'sub' => 'en el mes',
          'bg' => '#eef1f6', 'fg' => '#475569',
          'icon' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
      ],
  ];
  foreach ($cards2 as $c): ?>
    <div class="col-xl-3 col-md-6">
      <div class="card border-0 shadow-sm hover-lift h-100 ui-kpi-card">
        <div class="card-body p-3 d-flex align-items-center justify-content-between gap-3">
          <div class="min-w-0">
            <div class="text-muted-2 small fw-600 tracking-wide text-truncate"><?= esc($c['label']) ?></div>
            <div class="h4 fw-800 mb-1 text-truncate" title="<?= esc($c['value']) ?>"><?= $c['value'] ?></div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <span class="badge rounded-pill <?= $c['pillCls'] ?>"><?= esc($c['pill']) ?></span>
              <small class="text-muted-2"><?= esc($c['sub']) ?></small>
            </div>
          </div>
          <div class="ui-kpi-box flex-shrink-0" style="background:<?= $c['bg'] ?>;color:<?= $c['fg'] ?>">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><?= $c['icon'] ?></svg>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<!-- ============ Charts ============ -->
<div class="row g-3 mb-3">
  <div class="col-xl-8 col-lg-12">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header border-0 bg-transparent py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h6 class="fw-800 mb-0">Ventas de los últimos 7 días</h6>
          <span class="text-muted-2 small"><?= (int) date('d', strtotime('-6 days')) ?> <?= $_mesesShortES[(int) date('n', strtotime('-6 days')) - 1] ?> — <?= (int) date('d') ?> <?= $_mesesShortES[(int) date('n') - 1] ?></span>
        </div>
        <span class="badge rounded-pill bg-primary-subtle text-primary"><?= money($kpi['ventas_mes'] ?? 0) ?> en el mes</span>
      </div>
      <div class="card-body pt-0">
        <div id="uiChartVentas7d"></div>
      </div>
    </div>
  </div>
  <div class="col-xl-4 col-lg-12">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header border-0 bg-transparent py-3">
        <h6 class="fw-800 mb-0">Forma de pago del mes</h6>
        <span class="text-muted-2 small">Estado de pago</span>
      </div>
      <div class="card-body pt-0">
        <div id="uiChartDonut"></div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-xl-7 col-lg-12">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header border-0 bg-transparent py-3 d-flex justify-content-between align-items-center">
        <div>
          <h6 class="fw-800 mb-0">Productos más vendidos</h6>
          <span class="text-muted-2 small">Por cantidad (unidad base)</span>
        </div>
      </div>
      <div class="card-body pt-0">
        <?php if (empty($grafico['top_values']) || array_sum($grafico['top_values']) === 0): ?>
          <div class="text-center py-5 ui-empty">
            <div class="ui-empty__icon">
              <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="M3.27 6.96 12 12.01l8.73-5.05"/><path d="M12 22.08V12"/></svg>
            </div>
            <div class="text-muted-2 mb-2">Aún no hay ventas registradas.</div>
            <a href="<?= base_url('pos') ?>" class="btn btn-sm btn-outline-primary">Ir al punto de venta</a>
          </div>
        <?php else: ?>
          <div id="uiChartTopProductos"></div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Caja de hoy -->
  <div class="col-xl-5 col-lg-12">
    <div class="card border-0 shadow-sm h-100 overflow-hidden">
      <div class="card-header border-0 bg-transparent py-3 d-flex justify-content-between align-items-center">
        <div>
          <h6 class="fw-800 mb-0">Caja de hoy</h6>
          <span class="text-muted-2 small">Movimientos del día</span>
        </div>
        <a href="<?= base_url('caja') ?>" class="btn btn-sm btn-light d-inline-flex align-items-center gap-1">
          Ver caja
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
        </a>
      </div>
      <div class="card-body pt-0">
        <div class="d-flex align-items-center justify-content-between p-3 rounded-3 mb-2" style="background:<?= ($caja['neto'] ?? 0) >= 0 ? '#eafaf1' : '#fff0f6' ?>">
          <div>
            <div class="small fw-600 text-muted-2">Neto del día</div>
            <div class="h4 fw-800 mb-0" style="color:<?= ($caja['neto'] ?? 0) >= 0 ? '#1aa053' : '#d63384' ?>"><?= money($caja['neto'] ?? 0) ?></div>
          </div>
          <div class="ui-kpi-box" style="background:#fff;color:#1aa053">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4z"/></svg>
          </div>
        </div>
        <div class="row g-2">
          <div class="col-6">
            <div class="border rounded-3 p-3 h-100">
              <div class="d-flex align-items-center gap-2 mb-1">
                <span class="ui-dot" style="background:#1aa053"></span>
                <span class="small fw-600 text-muted-2">Ingresos</span>
              </div>
              <div class="fw-800"><?= money($caja['ingresos'] ?? 0) ?></div>
            </div>
          </div>
          <div class="col-6">
            <div class="border rounded-3 p-3 h-100">
              <div class="d-flex align-items-center gap-2 mb-1">
                <span class="ui-dot" style="background:#d63384"></span>
                <span class="small fw-600 text-muted-2">Egresos</span>
              </div>
              <div class="fw-800"><?= money($caja['egresos'] ?? 0) ?></div>
            </div>
          </div>
        </div>
        <?php if (! empty($caja['ingresos']) || ! empty($caja['egresos'])): ?>
          <div class="progress mt-3" style="height:8px">
            <?php $tot = ($caja['ingresos'] ?? 0) + ($caja['egresos'] ?? 0); $pIng = $tot > 0 ? ($caja['ingresos'] / $tot) * 100 : 0; ?>
            <div class="progress-bar" style="width:<?= $pIng ?>%;background:#1aa053"></div>
            <div class="progress-bar" style="width:<?= 100 - $pIng ?>%;background:#d63384"></div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- ============ Alertas de stock + Ventas recientes ============ -->
<div class="row g-3 mt-0">
  <div class="col-xl-4 col-lg-12">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header border-0 bg-transparent py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-800 mb-0">Alertas de stock mínimo</h6>
        <a href="<?= base_url('inventario') ?>" class="btn btn-sm btn-light">Inventario</a>
      </div>
      <div class="card-body pt-2">
        <?php if (empty($lowStock)): ?>
          <div class="text-success d-flex align-items-center gap-2 py-4">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            Todo el stock está por encima del mínimo.
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
              <thead><tr><th>Producto</th><th class="text-end">Existencias</th><th class="text-end">Mínimo</th></tr></thead>
              <tbody>
              <?php foreach ($lowStock as $p): ?>
                <tr>
                  <td class="fw-600 text-truncate" style="max-width:180px"><?= esc($p['name']) ?></td>
                  <td class="text-end"><span class="badge bg-danger rounded-pill"><?= number_format((float) $p['quantity'], 2) ?> <?= esc($p['unidad']) ?></span></td>
                  <td class="text-end text-muted-2"><?= number_format((float) $p['min_stock'], 2) ?></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-xl-8 col-lg-12">
    <div class="card border-0 shadow-sm hover-lift h-100">
      <div class="card-header border-0 bg-transparent py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-800 mb-0">Ventas recientes</h6>
        <a href="<?= base_url('ventas') ?>" class="btn btn-primary btn-sm">Ver todas</a>
      </div>
      <div class="card-body pt-2">
        <?php if (empty($recentSales)): ?>
          <div class="text-center py-4 ui-empty">
            <div class="ui-empty__icon">
              <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            </div>
            <div class="text-muted-2 mb-2">Aún no hay ventas.</div>
            <a href="<?= base_url('pos') ?>" class="btn btn-sm btn-primary">Ir al punto de venta</a>
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table align-middle mb-0">
              <thead><tr><th>Factura</th><th>Cliente</th><th>Vendedor</th><th>Estado</th><th class="text-end">Total</th><th class="text-end">Fecha</th></tr></thead>
              <tbody>
              <?php foreach ($recentSales as $s): ?>
                <?php $inicial = strtoupper(mb_substr(trim($s['cliente'] ?? 'C'), 0, 1, 'UTF-8')); ?>
                <tr>
                  <td class="fw-800"><?= esc($s['invoice_number']) ?></td>
                  <td>
                    <div class="d-flex align-items-center gap-2">
                      <span class="user-avatar-sm" style="background:linear-gradient(135deg,#3b8aff,#6f42c1)"><?= esc($inicial) ?></span>
                      <?= esc($s['cliente'] ?? 'Consumidor final') ?>
                    </div>
                  </td>
                  <td class="text-muted"><?= esc($s['vendedor'] ?? '—') ?></td>
                  <td>
                    <span class="badge <?= $s['payment_status'] === 'paid' ? 'bg-success' : ($s['payment_status'] === 'credit' ? 'bg-warning text-dark' : 'bg-info') ?>">
                      <?= $s['payment_status'] === 'paid' ? 'Pagada' : ($s['payment_status'] === 'credit' ? 'Crédito' : 'Parcial') ?>
                    </span>
                  </td>
                  <td class="text-end fw-800"><?= money($s['total']) ?></td>
                  <td class="text-end text-muted-2"><?= esc(date('d/m/Y H:i', strtotime($s['created_at']))) ?></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
window.__DASH = {
  ventas7d: { labels: <?= json_encode($grafico['ventas7d_labels']) ?>, values: <?= json_encode($grafico['ventas7d_values']) ?> },
  donut:    { categorias: <?= json_encode($grafico['donut_categorias']) ?>, valores: <?= json_encode($grafico['donut_valores']) ?>, totales: <?= json_encode($grafico['donut_totales']) ?> },
  top:      { labels: <?= json_encode($grafico['top_labels']) ?>, values: <?= json_encode($grafico['top_values']) ?> }
};
</script>
<script src="<?= base_url('assets/js/charts-dashboard.js?v=1.1.0') ?>"></script>
<?= $this->endSection() ?>
