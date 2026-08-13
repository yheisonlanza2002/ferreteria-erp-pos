<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $c = $caja; $diff = (float) $c['difference']; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle"><?= esc($subtitle) ?></p>
  </div>
  <div>
    <a href="<?= base_url('caja') ?>" class="btn btn-light border">Volver</a>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-md-3">
    <div class="card border-0 shadow-sm"><div class="card-body">
      <div class="text-muted-2 small">Estado</div>
      <div><span class="badge bg-<?= $c['status'] === 'open' ? 'success' : 'secondary' ?>"><?= esc($c['status']) ?></span></div>
      <div class="small text-muted-2 mt-1">Cajero: <?= esc($c['cajero'] ?? '—') ?><?= ! empty($c['bodega']) ? ' · ' . esc($c['bodega']) : '' ?></div>
    </div></div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm"><div class="card-body">
      <div class="text-muted-2 small">Inicial</div>
      <div class="fs-5 fw-800"><?= money($c['initial_amount']) ?></div>
      <div class="small text-muted-2"><?= date('d/m/Y H:i', strtotime($c['opening_date'])) ?></div>
    </div></div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm"><div class="card-body">
      <div class="text-muted-2 small">Esperado / Real</div>
      <div class="fs-5 fw-800 text-primary"><?= money($c['expected']) ?> / <?= money($c['real_amount']) ?></div>
      <div class="small text-muted-2"><?= ! empty($c['closing_date']) ? 'Cierre: ' . date('d/m/Y H:i', strtotime($c['closing_date'])) : 'Sin cerrar' ?></div>
    </div></div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm"><div class="card-body">
      <div class="text-muted-2 small">Diferencia</div>
      <div class="fs-5 fw-800 <?= $diff < 0 ? 'text-danger' : ($diff > 0 ? 'text-warning' : 'text-success') ?>">
        <?= $diff >= 0 ? '+' : '' ?><?= money($diff) ?>
      </div>
      <div class="small text-muted-2">Sobrante / faltante</div>
    </div></div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <h6 class="mb-3">Resumen</h6>
        <div class="d-flex justify-content-between mb-1"><span class="text-muted-2">Ingresos</span><b class="text-success"><?= money($c['totals']['ingreso'], 2) ?></b></div>
        <div class="d-flex justify-content-between mb-1"><span class="text-muted-2">Egresos</span><b class="text-danger"><?= money($c['totals']['egreso'], 2) ?></b></div>
        <hr class="my-2">
        <div class="d-flex justify-content-between"><span class="text-muted-2">Movimientos</span><b><?= count($c['movements']) ?></b></div>
        <?php if (! empty($c['note'])): ?>
          <div class="small mt-3 p-2 bg-light border rounded"><?= nl2br(esc($c['note'])) ?></div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card border-0 shadow-sm">
      <div class="card-header border-0 bg-transparent py-3"><h6 class="fw-800 mb-0">Movimientos</h6></div>
      <div class="card-body pt-0">
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead><tr><th>Fecha</th><th class="text-muted-2">#</th><th>Tipo</th><th>Concepto</th><th>Usuario</th><th class="text-end">Monto</th></tr></thead>
            <tbody>
              <?php if (empty($c['movements'])): ?>
                <tr><td colspan="6" class="text-center text-muted-2 py-4">Sin movimientos.</td></tr>
              <?php endif; ?>
              <?php foreach ($c['movements'] as $m): ?>
                <tr>
                  <td class="small text-muted-2"><?= date('d/m/Y H:i', strtotime($m['created_at'])) ?></td>
                  <td class="small text-muted-2">#<?= (int) $m['id'] ?></td>
                  <td><span class="badge bg-<?= $m['type'] === 'ingreso' ? 'success' : 'danger' ?>"><?= esc($m['type']) ?></span></td>
                  <td><?= esc($m['concept']) ?><?= ! empty($m['reference_type']) ? ' <span class="small text-muted-2">(' . esc($m['reference_type']) . ' #' . (int) $m['reference_id'] . ')</span>' : '' ?></td>
                  <td class="small text-muted-2"><?= esc($m['usuario'] ?? '') ?></td>
                  <td class="text-end fw-700 <?= $m['type'] === 'ingreso' ? 'text-success' : 'text-danger' ?>"><?= $m['type'] === 'ingreso' ? '+' : '-' ?><?= money($m['amount'], 2) ?></td>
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