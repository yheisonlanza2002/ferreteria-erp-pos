<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?= view('reportes/_cabecera', [
    'title' => $title, 'subtitle' => $subtitle,
    'exportTables' => [
        'Ventas por día'     => '#tbl-ventas-dia',
        'Ventas por vendedor' => '#tbl-ventas-vendedor',
        'Por método de pago'  => '#tbl-ventas-metodo',
    ],
]) ?>

<?php
    $r = $resumen;
    $_diaLabels = array_map(fn ($d) => date('d/m', strtotime($d['fecha'])), $porDia);
    $_diaValues = array_map(fn ($d) => (float) $d['total'], $porDia);
    $_venLabels = array_map(fn ($v) => $v['vendedor'] ?? '—', $porVendedor);
    $_venValues = array_map(fn ($v) => (float) $v['total'], $porVendedor);
    $_metLabels = array_map(fn ($m) => $m['metodo'] ?? '—', $porMetodo);
    $_metValues = array_map(fn ($m) => (float) $m['total'], $porMetodo);
    $_metTotals = $_metValues;
?>

<div class="row g-3 mb-3">
  <div class="col-md-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small">Ventas</div>
        <div class="fw-800 fs-5"><?= (int) $r['n'] ?></div>
        <div class="small text-muted-2"><?= money($r['total']) ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small">Costo de ventas</div>
        <div class="fw-800 fs-5"><?= money($r['costo']) ?></div>
        <div class="small text-muted-2">utilidad <?= money($r['utilidad']) ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small">Margen</div>
        <div class="fw-800 fs-5"><?= number_format((float) $r['margen'], 1, ',', '.') ?>%</div>
        <div class="small text-muted-2">sobre ventas</div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small">Ticket promedio</div>
        <div class="fw-800 fs-5"><?= money($r['promedio']) ?></div>
        <div class="small text-muted-2">por factura</div>
      </div>
    </div>
  </div>
</div>

<?= view('reportes/_rango', ['action' => base_url('reportes/ventas'), 'from' => $from, 'to' => $to]) ?>

<div class="row g-3 mb-3">
  <?= view('reportes/_comparativo', ['comp' => $compTotal, 'label' => 'Ventas vs período anterior']) ?>
  <?= view('reportes/_comparativo', ['comp' => $compUtil, 'label' => 'Utilidad', 'formato' => 'money']) ?>
  <?= view('reportes/_comparativo', ['comp' => $compN, 'label' => 'Facturas', 'formato' => 'number']) ?>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-8">
    <div class="card border-0 shadow-sm h-100 reporte-chart">
      <div class="card-body">
        <h6 class="fw-700 mb-3">Evolución de ventas</h6>
        <div id="chart-ventas-dia"></div>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card border-0 shadow-sm h-100 reporte-chart">
      <div class="card-body">
        <h6 class="fw-700 mb-3">Método de pago</h6>
        <div id="chart-ventas-metodo"></div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-5">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body">
        <h6 class="fw-700 mb-3">Ventas por día</h6>
        <div class="table-responsive">
          <table class="table align-middle table-sm" id="tbl-ventas-dia" data-export-table data-export="ventas-por-dia">
            <thead><tr><th>Fecha</th><th class="text-end">Facturas</th><th class="text-end">Total</th></tr></thead>
            <tbody>
              <?php if (empty($porDia)): ?>
                <tr><td colspan="3" class="text-center text-muted-2 py-3">Sin ventas en el período.</td></tr>
              <?php endif; ?>
              <?php foreach ($porDia as $d): ?>
                <tr>
                  <td class="small"><?= date('d/m/Y', strtotime($d['fecha'])) ?></td>
                  <td class="text-end"><?= (int) $d['n'] ?></td>
                  <td class="text-end fw-700"><?= money($d['total']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body">
        <h6 class="fw-700 mb-3">Ventas por vendedor</h6>
        <div class="table-responsive">
          <table class="table align-middle table-sm" id="tbl-ventas-vendedor" data-export-table data-export="ventas-por-vendedor">
            <thead><tr><th>Vendedor</th><th class="text-end">Facturas</th><th class="text-end">Total</th></tr></thead>
            <tbody>
              <?php if (empty($porVendedor)): ?>
                <tr><td colspan="3" class="text-center text-muted-2 py-3">Sin datos.</td></tr>
              <?php endif; ?>
              <?php foreach ($porVendedor as $v): ?>
                <tr>
                  <td class="small"><?= esc($v['vendedor'] ?? '—') ?></td>
                  <td class="text-end"><?= (int) $v['n'] ?></td>
                  <td class="text-end fw-700"><?= money($v['total']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-3">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body">
        <h6 class="fw-700 mb-3">Por método de pago</h6>
        <div class="table-responsive">
          <table class="table align-middle table-sm" id="tbl-ventas-metodo" data-export-table data-export="ventas-por-metodo">
            <thead><tr><th>Método</th><th class="text-end">Total</th></tr></thead>
            <tbody>
              <?php if (empty($porMetodo)): ?>
                <tr><td colspan="2" class="text-center text-muted-2 py-3">Sin datos.</td></tr>
              <?php endif; ?>
              <?php foreach ($porMetodo as $m): ?>
                <tr>
                  <td class="small"><?= esc($m['metodo'] ?? '—') ?>
                    <?php if ($m['codigo'] === 'CREDITO'): ?><span class="badge bg-info text-dark">crédito</span><?php endif; ?>
                  </td>
                  <td class="text-end fw-700"><?= money($m['total']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
window.__REPORTES = { charts: [
  {
    el: 'chart-ventas-dia', type: 'area',
    name: 'Ventas', labels: <?= json_encode($_diaLabels) ?>, values: <?= json_encode($_diaValues) ?>,
    rotateLabels: <?= count($_diaLabels) > 15 ? 'true' : 'false' ?>
  },
  {
    el: 'chart-ventas-metodo', type: 'donut',
    labels: <?= json_encode($_metLabels) ?>, values: <?= json_encode($_metValues) ?>,
    totals: <?= json_encode($_metTotals) ?>
  }
]};
</script>
<script src="<?= base_url('assets/js/reportes.js?v=1.0.0') ?>"></script>
<?= $this->endSection() ?>