<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?= view('reportes/_cabecera', [
    'title' => $title, 'subtitle' => $subtitle,
    'exportTables' => [
        'Compras por día'      => '#tbl-compras-dia',
        'Compras por proveedor' => '#tbl-compras-proveedor',
    ],
]) ?>

<?php
    $r = $resumen;
    $_diaLabels = array_map(fn ($d) => date('d/m', strtotime($d['fecha'])), $porDia);
    $_diaValues = array_map(fn ($d) => (float) $d['total'], $porDia);
    $_provLabels = array_map(fn ($p) => $p['proveedor'] ?? '—', $porProveedor);
    $_provValues = array_map(fn ($p) => (float) $p['total'], $porProveedor);
?>

<div class="row g-3 mb-3">
  <div class="col-md-6">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small">Compras recibidas</div>
        <div class="fw-800 fs-5"><?= (int) $r['n'] ?></div>
        <div class="small text-muted-2">total <?= money($r['total']) ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small">Promedio por compra</div>
        <div class="fw-800 fs-5"><?= money($r['promedio']) ?></div>
      </div>
    </div>
  </div>
</div>

<?= view('reportes/_rango', ['action' => base_url('reportes/compras'), 'from' => $from, 'to' => $to]) ?>

<div class="row g-3 mb-3">
  <?= view('reportes/_comparativo', ['comp' => $compTotal, 'label' => 'Compras vs período anterior']) ?>
  <?= view('reportes/_comparativo', ['comp' => $compN, 'label' => 'Compras recibidas', 'formato' => 'number']) ?>
</div>

<div class="card border-0 shadow-sm mb-3 reporte-chart">
  <div class="card-body">
    <h6 class="fw-700 mb-3">Evolución de compras</h6>
    <div id="chart-compras-dia"></div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-5">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body">
        <h6 class="fw-700 mb-3">Compras por día</h6>
        <div class="table-responsive">
          <table class="table align-middle table-sm" id="tbl-compras-dia" data-export-table data-export="compras-por-dia">
            <thead><tr><th>Fecha</th><th class="text-end">Nº</th><th class="text-end">Total</th></tr></thead>
            <tbody>
              <?php if (empty($porDia)): ?>
                <tr><td colspan="3" class="text-center text-muted-2 py-3">Sin compras en el período.</td></tr>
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

  <div class="col-lg-7">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body">
        <h6 class="fw-700 mb-3">Compras por proveedor</h6>
        <div class="table-responsive">
          <table class="table align-middle" id="tbl-compras-proveedor" data-export-table data-export="compras-por-proveedor">
            <thead><tr><th>Proveedor</th><th class="text-end">Nº</th><th class="text-end">Total</th></tr></thead>
            <tbody>
              <?php if (empty($porProveedor)): ?>
                <tr><td colspan="3" class="text-center text-muted-2 py-3">Sin datos.</td></tr>
              <?php endif; ?>
              <?php foreach ($porProveedor as $p): ?>
                <tr>
                  <td><?= esc($p['proveedor'] ?? '—') ?></td>
                  <td class="text-end"><?= (int) $p['n'] ?></td>
                  <td class="text-end fw-700"><?= money($p['total']) ?></td>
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
    el: 'chart-compras-dia', type: 'area', name: 'Compras',
    labels: <?= json_encode($_diaLabels) ?>, values: <?= json_encode($_diaValues) ?>,
    rotateLabels: <?= count($_diaLabels) > 15 ? 'true' : 'false' ?>
  }
]};
</script>
<script src="<?= base_url('assets/js/reportes.js?v=1.0.0') ?>"></script>
<?= $this->endSection() ?>