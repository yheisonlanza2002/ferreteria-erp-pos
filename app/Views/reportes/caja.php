<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?= view('reportes/_cabecera', [
    'title' => $title, 'subtitle' => $subtitle,
    'exportTables' => [
        'Arqueos por caja'        => '#tbl-caja-arqueos',
        'Movimientos por concepto' => '#tbl-caja-conceptos',
    ],
]) ?>

<?php
    $r = $resumen;
    $statusBadge = fn (string $s): string => '<span class="badge ' . ($s === 'closed' ? 'bg-secondary' : 'bg-success') . '">' . esc($s) . '</span>';

    $_concLabels = array_map(fn ($c) => $c['concept'], $conceptos);
    $_concIngresos = array_map(
        fn ($c) => $c['type'] === 'ingreso' ? (float) $c['total'] : 0,
        $conceptos
    );
    $_concEgresos = array_map(
        fn ($c) => $c['type'] === 'egreso' ? (float) $c['total'] : 0,
        $conceptos
    );
    $_concTotals = array_map(fn ($c) => (float) $c['total'], $conceptos);
?>

<div class="row g-3 mb-3">
  <div class="col-md-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small">Cajas</div>
        <div class="fw-800 fs-5"><?= (int) $r['cajas'] ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small text-success">Ingresos</div>
        <div class="fw-800 fs-5 text-success"><?= money($r['ingresos']) ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small text-danger">Egresos</div>
        <div class="fw-800 fs-5 text-danger"><?= money($r['egresos']) ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small">Neto del período</div>
        <div class="fw-800 fs-5"><?= money($r['neto']) ?></div>
      </div>
    </div>
  </div>
</div>

<?= view('reportes/_rango', ['action' => base_url('reportes/caja'), 'from' => $from, 'to' => $to]) ?>

<div class="row g-3 mb-3">
  <?= view('reportes/_comparativo', ['comp' => $compNeto, 'label' => 'Neto del período vs anterior']) ?>
  <?= view('reportes/_comparativo', ['comp' => $compIng, 'label' => 'Ingresos', 'formato' => 'money']) ?>
</div>

<div class="card border-0 shadow-sm mb-3 reporte-chart">
  <div class="card-body">
    <h6 class="fw-700 mb-3">Ingresos vs egresos por concepto</h6>
    <div id="chart-caja-conceptos"></div>
  </div>
</div>

<div class="card border-0 shadow-sm mb-3">
  <div class="card-body">
    <h6 class="fw-700 mb-3">Arqueos por caja</h6>
    <div class="table-responsive">
      <table class="table align-middle table-sm" id="tbl-caja-arqueos" data-export-table data-export="caja-arqueos">
        <thead>
          <tr><th>#</th><th>Usuario</th><th>Bodega</th><th>Apertura</th><th>Cierre</th><th class="text-end">Inicial</th><th class="text-end">Ingresos</th><th class="text-end">Egresos</th><th class="text-end">Esperado</th><th class="text-end">Real</th><th class="text-end">Diferencia</th><th>Estado</th></tr>
        </thead>
        <tbody>
          <?php if (empty($registros)): ?>
            <tr><td colspan="12" class="text-center text-muted-2 py-4">Sin cajas en el período (por fecha de apertura).</td></tr>
          <?php endif; ?>
          <?php foreach ($registros as $cr): ?>
            <tr>
              <td class="text-muted-2"><?= (int) $cr['id'] ?></td>
              <td class="small"><?= esc($cr['usuario']) ?></td>
              <td class="small"><?= esc($cr['bodega'] ?? '—') ?></td>
              <td class="small"><?= date('d/m/Y H:i', strtotime($cr['apertura'])) ?></td>
              <td class="small"><?= $cr['cierre'] ? date('d/m/Y H:i', strtotime($cr['cierre'])) : '—' ?></td>
              <td class="text-end"><?= money($cr['inicial']) ?></td>
              <td class="text-end text-success"><?= money($cr['ingresos']) ?></td>
              <td class="text-end text-danger"><?= money($cr['egresos']) ?></td>
              <td class="text-end"><?= money($cr['esperado']) ?></td>
              <td class="text-end"><?= money($cr['real_monto']) ?></td>
              <td class="text-end fw-700 <?= (float) $cr['diferencia'] == 0 ? '' : ((float) $cr['diferencia'] > 0 ? 'text-success' : 'text-danger') ?>"><?= money($cr['diferencia']) ?></td>
              <td><?= $statusBadge($cr['status']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <h6 class="fw-700 mb-3">Movimientos por concepto</h6>
    <div class="table-responsive">
      <table class="table align-middle table-sm" id="tbl-caja-conceptos" data-export-table data-export="caja-conceptos">
        <thead><tr><th>Concepto</th><th>Tipo</th><th class="text-end">Nº</th><th class="text-end">Monto</th></tr></thead>
        <tbody>
          <?php if (empty($conceptos)): ?>
            <tr><td colspan="4" class="text-center text-muted-2 py-3">Sin movimientos en el período.</td></tr>
          <?php endif; ?>
          <?php foreach ($conceptos as $c): ?>
            <tr>
              <td><?= esc($c['concept']) ?></td>
              <td>
                <span class="badge <?= $c['type'] === 'ingreso' ? 'bg-success' : 'bg-danger' ?>"><?= esc($c['type']) ?></span>
              </td>
              <td class="text-end"><?= (int) $c['n'] ?></td>
              <td class="text-end fw-700 <?= $c['type'] === 'ingreso' ? 'text-success' : 'text-danger' ?>"><?= money($c['total']) ?></td>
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
    el: 'chart-caja-conceptos', type: 'bar', name: 'Monto',
    labels: <?= json_encode($_concLabels) ?>,
    values: <?= json_encode($_concTotals) ?>,
    horizontal: <?= count($_concLabels) > 6 ? 'true' : 'false' ?>,
    money: true, suffix: '', rotateLabels: 'false'
  }
]};
</script>
<script src="<?= base_url('assets/js/reportes.js?v=1.0.0') ?>"></script>
<?= $this->endSection() ?>