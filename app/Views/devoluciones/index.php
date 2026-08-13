<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $f = $filters; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle"><?= esc($subtitle) ?></p>
  </div>
  <?php if (user_can('returns.create')): ?>
    <div class="d-flex gap-2">
      <a href="<?= base_url('devoluciones/nueva?tipo=sale') ?>" class="btn btn-outline-primary">Devolución de venta</a>
      <a href="<?= base_url('devoluciones/nueva?tipo=purchase') ?>" class="btn btn-primary">Devolución de compra</a>
    </div>
  <?php endif; ?>
</div>

<?php
    $typeBadge = function (string $t): string {
        return $t === 'purchase'
            ? '<span class="badge bg-primary">Compra</span>'
            : '<span class="badge bg-info text-dark">Venta</span>';
    };
    $statusBadge = function (string $s): string {
        return $s === 'cancelled'
            ? '<span class="badge bg-danger">Anulada</span>'
            : '<span class="badge bg-success">Completada</span>';
    };
?>

<div class="card border-0 shadow-sm mb-3">
  <div class="card-body py-3">
    <?= form_open(base_url('devoluciones'), ['method' => 'get', 'data-ajax-search' => '1']) ?>
      <div class="row g-2 align-items-end">
        <div class="col-md-3">
          <label class="form-label mb-1">Buscar</label>
          <input type="text" name="q" class="form-control" placeholder="Nº devolución, factura…" value="<?= esc($f['q']) ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label mb-1">Tipo</label>
          <select name="type" class="form-select">
            <option value="">Todos</option>
            <option value="sale" <?= $f['type'] === 'sale' ? 'selected' : '' ?>>Venta</option>
            <option value="purchase" <?= $f['type'] === 'purchase' ? 'selected' : '' ?>>Compra</option>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label mb-1">Estado</label>
          <select name="status" class="form-select">
            <option value="">Todos</option>
            <option value="completed" <?= $f['status'] === 'completed' ? 'selected' : '' ?>>Completada</option>
            <option value="cancelled" <?= $f['status'] === 'cancelled' ? 'selected' : '' ?>>Anulada</option>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label mb-1">Desde</label>
          <input type="date" name="from" class="form-control" value="<?= esc($f['from']) ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label mb-1">Hasta</label>
          <input type="date" name="to" class="form-control" value="<?= esc($f['to']) ?>">
        </div>
        <div class="col-md-1">
          <button class="btn btn-primary w-100" type="submit">Filtrar</button>
        </div>
      </div>
    <?= form_close() ?>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body" data-ajax-results>
    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr><th>Nº</th><th>Fecha</th><th>Tipo</th><th>Documento origen</th><th>Cliente / Proveedor</th><th class="text-end">Total</th><th>Estado</th><th>Usuario</th><th></th></tr>
        </thead>
        <tbody>
          <?php if (empty($devoluciones)): ?>
            <tr><td colspan="9" class="text-center text-muted-2 py-4">No hay devoluciones registradas.</td></tr>
          <?php endif; ?>
          <?php foreach ($devoluciones as $d): ?>
            <tr>
              <td class="fw-700"><?= esc($d['code']) ?></td>
              <td class="small text-muted-2"><?= date('d/m/Y H:i', strtotime($d['created_at'] ?? 'now')) ?></td>
              <td><?= $typeBadge($d['type']) ?></td>
              <td>
                <?php if ($d['type'] === 'sale'): ?>
                  <?= esc($d['sale_number'] ?? '—') ?>
                <?php else: ?>
                  <?= esc($d['purchase_number'] ?? '—') ?>
                <?php endif; ?>
              </td>
              <td><?= esc($d['type'] === 'sale' ? ($d['cliente'] ?? 'Consumidor Final') : ($d['proveedor'] ?? '—')) ?></td>
              <td class="text-end fw-700"><?= money($d['total'], 2) ?></td>
              <td><?= $statusBadge($d['status']) ?></td>
              <td class="small"><?= esc($d['usuario'] ?? '—') ?></td>
              <td class="text-end">
                <a href="<?= base_url('devoluciones/' . $d['id']) ?>" class="btn btn-sm btn-outline-primary">Ver</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if (! empty($pager)): ?>
      <div class="d-flex justify-content-end"><?= $pager->links() ?></div>
    <?php endif; ?>
  </div>
</div>
<?= $this->endSection() ?>
