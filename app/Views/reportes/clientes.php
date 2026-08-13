<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?= view('reportes/_cabecera', [
    'title' => $title, 'subtitle' => $subtitle,
    'exportTables' => [
        'Cartera por cobrar (clientes)'  => '#tbl-cartera-clientes',
        'Cartera por pagar (proveedores)' => '#tbl-cartera-proveedores',
        'Top clientes'     => '#tbl-top-clientes',
        'Top proveedores'  => '#tbl-top-proveedores',
    ],
]) ?>

<?php
$c = $cartera;

$_tcLabels = array_map(fn ($t) => $t['cliente'] ?? 'Consumidor Final', $topClientes);
$_tcValues = array_map(fn ($t) => (float) $t['total'], $topClientes);
$_tpLabels = array_map(fn ($t) => $t['proveedor'] ?? '—', $topProveedores);
$_tpValues = array_map(fn ($t) => (float) $t['total'], $topProveedores);
?>

<div class="row g-3 mb-3">
  <div class="col-md-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small">Clientes deudores</div>
        <div class="fw-800 fs-5"><?= (int) $c['clientes']['n'] ?></div>
        <div class="small text-muted-2"><?= money($c['clientes']['deuda']) ?> por cobrar</div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small">Cupo disponible (clientes)</div>
        <div class="fw-800 fs-5"><?= money(max(0, (float) $c['clientes']['cupo'] - (float) $c['clientes']['deuda'])) ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small">Proveedores con deuda</div>
        <div class="fw-800 fs-5"><?= (int) $c['proveedores']['n'] ?></div>
        <div class="small text-muted-2"><?= money($c['proveedores']['deuda']) ?> por pagar</div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small">Cupo disponible (proveedores)</div>
        <div class="fw-800 fs-5"><?= money(max(0, (float) $c['proveedores']['cupo'] - (float) $c['proveedores']['deuda'])) ?></div>
      </div>
    </div>
  </div>
</div>

<?= view('reportes/_rango', ['action' => base_url('reportes/clientes'), 'from' => $from, 'to' => $to]) ?>

<div class="row g-3 mb-3">
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm h-100 reporte-chart">
      <div class="card-body">
        <h6 class="fw-700 mb-3">Mayores volúmenes — Clientes</h6>
        <div id="chart-top-clientes"></div>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm h-100 reporte-chart">
      <div class="card-body">
        <h6 class="fw-700 mb-3">Mayores volúmenes — Proveedores</h6>
        <div id="chart-top-proveedores"></div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body">
        <h6 class="fw-700 mb-3">Cartera por cobrar (clientes)</h6>
        <div class="table-responsive">
          <table class="table align-middle table-sm" id="tbl-cartera-clientes" data-export-table data-export="cartera-clientes">
            <thead><tr><th>Cliente</th><th class="text-end">Cupo</th><th class="text-end">Deuda</th></tr></thead>
            <tbody>
              <?php if (empty($clientes)): ?>
                <tr><td colspan="3" class="text-center text-muted-2 py-3">Sin cuentas por cobrar.</td></tr>
              <?php endif; ?>
              <?php foreach ($clientes as $cl): ?>
                <tr>
                  <td><a href="<?= base_url('cuentas-cobrar/' . $cl['id']) ?>" class="text-decoration-none"><?= esc($cl['name']) ?></a></td>
                  <td class="text-end"><?= money($cl['credit_limit']) ?></td>
                  <td class="text-end fw-700 text-danger"><?= money($cl['balance']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body">
        <h6 class="fw-700 mb-3">Cartera por pagar (proveedores)</h6>
        <div class="table-responsive">
          <table class="table align-middle table-sm" id="tbl-cartera-proveedores" data-export-table data-export="cartera-proveedores">
            <thead><tr><th>Proveedor</th><th class="text-end">Cupo</th><th class="text-end">Deuda</th></tr></thead>
            <tbody>
              <?php if (empty($proveedores)): ?>
                <tr><td colspan="3" class="text-center text-muted-2 py-3">Sin cuentas por pagar.</td></tr>
              <?php endif; ?>
              <?php foreach ($proveedores as $pr): ?>
                <tr>
                  <td><a href="<?= base_url('cuentas-pagar/' . $pr['id']) ?>" class="text-decoration-none"><?= esc($pr['company_name']) ?></a></td>
                  <td class="text-end"><?= money($pr['credit_limit']) ?></td>
                  <td class="text-end fw-700 text-danger"><?= money($pr['balance']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mt-0">
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body">
        <h6 class="fw-700 mb-3">Mayores volúmenes — Clientes (<?= date('d/m/Y', strtotime($from)) ?> a <?= date('d/m/Y', strtotime($to)) ?>)</h6>
        <div class="table-responsive">
          <table class="table align-middle table-sm" id="tbl-top-clientes" data-export-table data-export="top-clientes">
            <thead><tr><th>Cliente</th><th class="text-end">Nº ventas</th><th class="text-end">Total</th></tr></thead>
            <tbody>
              <?php if (empty($topClientes)): ?>
                <tr><td colspan="3" class="text-center text-muted-2 py-3">Sin ventas.</td></tr>
              <?php endif; ?>
              <?php foreach ($topClientes as $tc): ?>
                <tr>
                  <td><?= esc($tc['cliente'] ?? 'Consumidor Final') ?></td>
                  <td class="text-end"><?= (int) $tc['n'] ?></td>
                  <td class="text-end fw-700"><?= money($tc['total']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body">
        <h6 class="fw-700 mb-3">Mayores volúmenes — Proveedores</h6>
        <div class="table-responsive">
          <table class="table align-middle table-sm" id="tbl-top-proveedores" data-export-table data-export="top-proveedores">
            <thead><tr><th>Proveedor</th><th class="text-end">Nº compras</th><th class="text-end">Total</th></tr></thead>
            <tbody>
              <?php if (empty($topProveedores)): ?>
                <tr><td colspan="3" class="text-center text-muted-2 py-3">Sin compras.</td></tr>
              <?php endif; ?>
              <?php foreach ($topProveedores as $tp): ?>
                <tr>
                  <td><?= esc($tp['proveedor'] ?? '—') ?></td>
                  <td class="text-end"><?= (int) $tp['n'] ?></td>
                  <td class="text-end fw-700"><?= money($tp['total']) ?></td>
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
    el: 'chart-top-clientes', type: 'bar', name: 'Ventas',
    labels: <?= json_encode($_tcLabels) ?>, values: <?= json_encode($_tcValues) ?>,
    horizontal: true, money: true, suffix: ''
  },
  {
    el: 'chart-top-proveedores', type: 'bar', name: 'Compras',
    labels: <?= json_encode($_tpLabels) ?>, values: <?= json_encode($_tpValues) ?>,
    horizontal: true, money: true, suffix: ''
  }
]};
</script>
<script src="<?= base_url('assets/js/reportes.js?v=1.0.0') ?>"></script>
<?= $this->endSection() ?>