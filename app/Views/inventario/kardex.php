<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php
    $signClass = fn(string $t): string => in_array($t, ['salida', 'salida_venta', 'salida_devolucion', 'transferencia_salida'], true) ? 'text-danger' : 'text-success';
    $sign      = fn(string $t): string => in_array($t, ['salida', 'salida_venta', 'salida_devolucion', 'transferencia_salida'], true) ? '−' : '+';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0">Kardex</div>
    <p class="page-subtitle"><?= esc($producto['code']) ?> — <?= esc($producto['name']) ?></p>
  </div>
  <a href="<?= base_url('inventario') ?>" class="btn btn-light border">Volver al inventario</a>
</div>

<div class="row g-3 mb-3">
  <div class="col-md-4">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small">Existencia total</div>
        <div class="fw-800 fs-5"><?= number_format((float) $stockTotal, 2) ?> <small class="text-muted-2"><?= esc($producto['unidad_base'] ?? 'U') ?></small></div>
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small mb-2">Por bodega</div>
        <?php if (empty($porBodega)): ?>
          <span class="badge bg-light text-dark border">Sin existencias</span>
        <?php else: ?>
          <?php foreach ($porBodega as $b): ?>
            <span class="badge bg-primary-subtle text-primary me-2"><?= esc($b['warehouse_name']) ?>: <?= number_format((float) $b['quantity'], 2) ?> <?= esc($producto['unidad_base'] ?? '') ?></span>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr><th>#</th><th>Fecha</th><th>Bodega</th><th>Tipo</th><th class="text-end">Cantidad</th><th class="text-end">Costo</th><th>Usuario</th><th>Nota</th></tr>
        </thead>
        <tbody>
          <?php foreach ($movements as $m): ?>
            <tr>
              <td class="text-muted-2 small"><?= $m['id'] ?></td>
              <td class="text-muted-2 small"><?= date('d/m/Y H:i', strtotime($m['created_at'] ?? 'now')) ?></td>
              <td class="small"><?= esc($m['warehouse_name'] ?? '—') ?></td>
              <td><span class="badge bg-light text-dark border"><?= esc($movementLabels[$m['movement_type']] ?? $m['movement_type']) ?></span></td>
              <td class="text-end fw-800 <?= $signClass($m['movement_type']) ?>"><?= $sign($m['movement_type']) ?> <?= number_format((float) $m['quantity'], 2) ?></td>
              <td class="text-end small"><?= money($m['unit_cost']) ?></td>
              <td class="small"><?= esc($m['user_name'] ?? 'Sistema') ?></td>
              <td class="small text-muted-2"><?= esc($m['note'] ?? '') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?= $this->endSection() ?>