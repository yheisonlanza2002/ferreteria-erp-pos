<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $f = $filters; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle"><?= esc($subtitle) ?></p>
  </div>
  <?php if (user_can('pos.access')): ?>
    <a href="<?= base_url('pos') ?>" class="btn btn-primary">+ Nueva venta (POS)</a>
  <?php endif; ?>
</div>

<?php
    $statusBadge = function (string $s): string {
        $map = [
            'completed' => 'bg-success',
            'cancelled' => 'bg-danger',
        ];
        return '<span class="badge ' . ($map[$s] ?? 'bg-secondary') . '">' . esc($s) . '</span>';
    };
    $payBadge = function (string $s): string {
        $map = [
            'paid'    => 'bg-success',
            'partial' => 'bg-warning text-dark',
            'credit'  => 'bg-info text-dark',
        ];
        return '<span class="badge ' . ($map[$s] ?? 'bg-secondary') . '">' . esc($s) . '</span>';
    };
?>

<div class="card border-0 shadow-sm mb-3">
  <div class="card-body py-3">
    <?= form_open(base_url('ventas'), ['method' => 'get', 'data-ajax-search' => '1']) ?>
      <div class="row g-2 align-items-end">
        <div class="col-md-3">
          <label class="form-label mb-1">Buscar</label>
          <input type="text" name="q" class="form-control" placeholder="Nº factura…" value="<?= esc($f['q']) ?>">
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
          <label class="form-label mb-1">Pago</label>
          <select name="payment_status" class="form-select">
            <option value="">Todos</option>
            <option value="paid" <?= $f['payment_status'] === 'paid' ? 'selected' : '' ?>>Pagada</option>
            <option value="partial" <?= $f['payment_status'] === 'partial' ? 'selected' : '' ?>>Parcial</option>
            <option value="credit" <?= $f['payment_status'] === 'credit' ? 'selected' : '' ?>>Crédito</option>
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
          <tr><th>Factura</th><th>Fecha</th><th>Cliente</th><th class="text-end">Total</th><th>Pago</th><th>Estado</th><th>Vendedor</th><th></th></tr>
        </thead>
        <tbody>
          <?php if (empty($ventas)): ?>
            <tr><td colspan="8" class="text-center text-muted-2 py-4">No hay ventas registradas.</td></tr>
          <?php endif; ?>
          <?php foreach ($ventas as $v): ?>
            <tr>
              <td class="fw-700"><?= esc($v['invoice_number']) ?></td>
              <td class="small text-muted-2"><?= date('d/m/Y H:i', strtotime($v['created_at'] ?? 'now')) ?></td>
              <td><?= esc($v['cliente'] ?? 'Consumidor Final') ?></td>
              <td class="text-end fw-700"><?= money($v['total']) ?></td>
              <td><?= $payBadge($v['payment_status']) ?></td>
              <td><?= $statusBadge($v['status']) ?></td>
              <td class="small"><?= esc($v['vendedor'] ?? '—') ?></td>
              <td class="text-end">
                <a href="<?= base_url('ventas/' . $v['id']) ?>" class="btn btn-sm btn-outline-primary">Ver</a>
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