<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?= view('reportes/_cabecera', [
    'title' => $title, 'subtitle' => $subtitle,
    'exportTables' => ['Utilidad por mes' => '#tbl-utilidad-mes'],
]) ?>

<?php
    $r = $resumen;
    $_mesLabels = array_map(fn ($m) => date('m/Y', strtotime($m['mes'] . '-01')), $porMes);
    $_mesVentas = array_map(fn ($m) => (float) $m['ventas'], $porMes);
    $_mesCosto  = array_map(fn ($m) => (float) $m['costo'], $porMes);
    $_mesUtil   = array_map(fn ($m) => (float) $m['ventas'] - (float) $m['costo'], $porMes);
?>

<div class="row g-3 mb-3">
  <div class="col-md-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small">Ingresos (ventas)</div>
        <div class="fw-800 fs-5"><?= money($r['total']) ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small">Costo de ventas</div>
        <div class="fw-800 fs-5"><?= money($r['costo']) ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small text-success">Utilidad bruta</div>
        <div class="fw-800 fs-5 text-success"><?= money($r['utilidad']) ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small">Margen</div>
        <div class="fw-800 fs-5"><?= number_format((float) $r['margen'], 1, ',', '.') ?>%</div>
      </div>
    </div>
  </div>
</div>

<?= view('reportes/_rango', ['action' => base_url('reportes/utilidad'), 'from' => $from, 'to' => $to]) ?>

<div class="row g-3 mb-3">
  <?= view('reportes/_comparativo', ['comp' => $compUtil, 'label' => 'Utilidad vs período anterior']) ?>
  <?= view('reportes/_comparativo', ['comp' => $compTotal, 'label' => 'Ventas', 'formato' => 'money']) ?>
</div>

<div class="card border-0 shadow-sm mb-3 reporte-chart">
  <div class="card-body">
    <h6 class="fw-700 mb-3">Ventas vs costo vs utilidad por mes</h6>
    <div id="chart-utilidad-mes"></div>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <h6 class="fw-700 mb-3">Utilidad por mes</h6>
    <div class="table-responsive">
      <table class="table align-middle" id="tbl-utilidad-mes" data-export-table data-export="utilidad-por-mes">
        <thead>
          <tr><th>Mes</th><th class="text-end">Facturas</th><th class="text-end">Ventas</th><th class="text-end">Costo</th><th class="text-end">Utilidad</th><th class="text-end">Margen</th></tr>
        </thead>
        <tbody>
          <?php if (empty($porMes)): ?>
            <tr><td colspan="6" class="text-center text-muted-2 py-4">Sin ventas en el período.</td></tr>
          <?php endif; ?>
          <?php foreach ($porMes as $m): ?>
            <?php
                $util = (float) $m['ventas'] - (float) $m['costo'];
                $mg   = (float) $m['ventas'] > 0 ? ($util / (float) $m['ventas']) * 100 : 0;
            ?>
            <tr>
              <td><?= date('m/Y', strtotime($m['mes'] . '-01')) ?></td>
              <td class="text-end"><?= (int) $m['n'] ?></td>
              <td class="text-end"><?= money($m['ventas']) ?></td>
              <td class="text-end"><?= money($m['costo']) ?></td>
              <td class="text-end fw-700 <?= $util >= 0 ? 'text-success' : 'text-danger' ?>"><?= money($util) ?></td>
              <td class="text-end"><?= number_format($mg, 1, ',', '.') ?>%</td>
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
    el: 'chart-utilidad-mes', type: 'bar', name: 'Utilidad',
    labels: <?= json_encode($_mesLabels) ?>, values: <?= json_encode($_mesUtil) ?>,
    horizontal: <?= count($_mesLabels) > 8 ? 'true' : 'false' ?>,
    money: true, rotateLabels: <?= count($_mesLabels) > 6 ? 'true' : 'false' ?>
  }
]};
</script>
<script src="<?= base_url('assets/js/reportes.js?v=1.0.0') ?>"></script>
<?= $this->endSection() ?>