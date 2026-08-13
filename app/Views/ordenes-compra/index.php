<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $f = $filters; ?>
<?php
    $statusBadge = function (string $s): string {
        $map = [
            'pending'   => 'bg-secondary',
            'approved'  => 'bg-info text-dark',
            'received'  => 'bg-success',
            'cancelled' => 'bg-danger',
        ];
        return '<span class="badge ' . ($map[$s] ?? 'bg-secondary') . '">' . esc($s) . '</span>';
    };
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle"><?= esc($subtitle) ?></p>
  </div>
  <?php if (user_can('purchase_orders.create')): ?>
    <a href="<?= base_url('ordenes-compra/crear') ?>" class="btn btn-primary">+ Nueva orden</a>
  <?php endif; ?>
</div>

<div class="card border-0 shadow-sm mb-3">
  <div class="card-body py-3">
    <?= form_open(base_url('ordenes-compra'), ['method' => 'get', 'data-ajax-search' => '1']) ?>
      <div class="row g-2 align-items-end">
        <div class="col-md-3">
          <label class="form-label mb-1">Buscar</label>
          <input type="text" name="q" class="form-control" placeholder="Nº de orden…" value="<?= esc($f['q']) ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label mb-1">Proveedor</label>
          <select name="supplier_id" class="form-select">
            <option value="">Todos</option>
            <?php foreach ($suppliers as $s): ?>
              <option value="<?= (int) $s['id'] ?>" <?= (int) $f['supplier_id'] === (int) $s['id'] ? 'selected' : '' ?>><?= esc($s['company_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label mb-1">Estado</label>
          <select name="status" class="form-select">
            <option value="">Todos</option>
            <option value="pending" <?= $f['status'] === 'pending' ? 'selected' : '' ?>>Pendiente</option>
            <option value="approved" <?= $f['status'] === 'approved' ? 'selected' : '' ?>>Aprobada</option>
            <option value="received" <?= $f['status'] === 'received' ? 'selected' : '' ?>>Recibida</option>
            <option value="cancelled" <?= $f['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelada</option>
          </select>
        </div>
        <div class="col-md-2">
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
          <tr><th>Orden</th><th>Fecha</th><th>Proveedor</th><th class="text-end">Total</th><th>Estado</th><th></th></tr>
        </thead>
        <tbody>
          <?php if (empty($ordenes)): ?>
            <tr><td colspan="6" class="text-center text-muted-2 py-4">No hay órdenes de compra.</td></tr>
          <?php endif; ?>
          <?php foreach ($ordenes as $o): ?>
            <tr>
              <td class="fw-700"><?= esc($o['order_number']) ?></td>
              <td class="small text-muted-2"><?= date('d/m/Y H:i', strtotime($o['created_at'] ?? 'now')) ?></td>
              <td><?= esc($o['proveedor'] ?? '—') ?></td>
              <td class="text-end fw-700"><?= money($o['total']) ?></td>
              <td><?= $statusBadge($o['status']) ?></td>
              <td class="text-end">
                <a href="<?= base_url('ordenes-compra/' . $o['id']) ?>" class="btn btn-sm btn-outline-primary">Ver</a>
                <?php if (($o['status'] === 'approved') && user_can('purchases.receive')): ?>
                  <a href="<?= base_url('compras/recibir/' . $o['id']) ?>" class="btn btn-sm btn-success">Recibir</a>
                <?php endif; ?>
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