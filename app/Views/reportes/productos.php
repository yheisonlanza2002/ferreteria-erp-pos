<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?= view('reportes/_cabecera', [
    'title' => $title, 'subtitle' => $subtitle,
    'exportTables' => ['Top productos' => '#tbl-top-productos'],
]) ?>

<?php
    $total = max(0, (float) $total);
    $_prodLabels = array_map(fn ($row) => $row['producto'], $rows);
    $_prodValues = array_map(fn ($row) => (float) $row['total'], $rows);
    $_prodCants  = array_map(fn ($row) => (float) $row['cantidad'], $rows);
    $_prodUnits  = array_map(fn ($row) => $row['unidad'] ?? '', $rows);
?>

<div class="row g-3 mb-3">
  <div class="col-md-6">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small">Productos en el ranking</div>
        <div class="fw-800 fs-5"><?= count($rows) ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small">Valor vendido (top)</div>
        <div class="fw-800 fs-5"><?= money($total) ?></div>
      </div>
    </div>
  </div>
</div>

<?= view('reportes/_rango', ['action' => base_url('reportes/productos'), 'from' => $from, 'to' => $to]) ?>

<div class="card border-0 shadow-sm mb-3 reporte-chart">
  <div class="card-body">
    <h6 class="fw-700 mb-3">Top productos por valor vendido</h6>
    <div id="chart-top-productos"></div>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <h6 class="fw-700 mb-3">Top <?= count($rows) ?> productos por valor vendido</h6>
    <div class="table-responsive">
      <table class="table align-middle" id="tbl-top-productos" data-export-table data-export="top-productos">
        <thead>
          <tr><th style="width:40px">#</th><th>Producto</th><th class="text-end">Código</th><th class="text-end">Cantidad (base)</th><th class="text-end">Valor</th><th class="text-end">%</th></tr>
        </thead>
        <tbody>
          <?php if (empty($rows)): ?>
            <tr><td colspan="6" class="text-center text-muted-2 py-4">Sin ventas en el período.</td></tr>
          <?php endif; ?>
          <?php foreach ($rows as $i => $row): ?>
            <tr>
              <td class="text-muted-2"><?= $i + 1 ?></td>
              <td><b><?= esc($row['producto']) ?></b></td>
              <td class="text-end small text-muted-2"><?= esc($row['codigo']) ?></td>
              <td class="text-end"><?= number_format((float) $row['cantidad'], 2, ',', '.') ?> <?= esc($row['unidad'] ?? '') ?></td>
              <td class="text-end fw-700"><?= money($row['total']) ?></td>
              <td class="text-end"><?= $total > 0 ? number_format(((float) $row['total'] / $total) * 100, 1, ',', '.') . '%' : '—' ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
window.__REPORTES = { charts: [
  {
    el: 'chart-top-productos', type: 'bar', name: 'Valor vendido',
    labels: <?= json_encode($_prodLabels) ?>, values: <?= json_encode($_prodValues) ?>,
    horizontal: true, money: true,
    suffix: '', decimals: false
  }
]};
</script>
<script src="<?= base_url('assets/js/reportes.js?v=1.0.0') ?>"></script>
<?= $this->endSection() ?>