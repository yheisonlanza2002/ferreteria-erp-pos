<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $f = $filters; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle"><?= esc($subtitle) ?></p>
  </div>
  <?php if (user_can('quotes.create')): ?>
    <a href="<?= base_url('cotizaciones/nueva') ?>" class="btn btn-primary">+ Nueva cotización</a>
  <?php endif; ?>
</div>

<?php
    $statusBadge = function (string $s): string {
        $map = [
            'pending'  => 'bg-warning text-dark',
            'approved' => 'bg-success',
            'declined' => 'bg-danger',
        ];
        return '<span class="badge ' . ($map[$s] ?? 'bg-secondary') . '">' . esc($s) . '</span>';
    };
?>

<div class="card border-0 shadow-sm mb-3">
  <div class="card-body py-3">
    <?= form_open(base_url('cotizaciones'), ['method' => 'get', 'data-ajax-search' => '1']) ?>
      <div class="row g-2 align-items-end">
        <div class="col-md-3">
          <label class="form-label mb-1">Buscar</label>
          <input type="text" name="q" class="form-control" placeholder="Nº cotización…" value="<?= esc($f['q']) ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label mb-1">Estado</label>
          <select name="status" class="form-select">
            <option value="">Todos</option>
            <option value="pending" <?= $f['status'] === 'pending' ? 'selected' : '' ?>>Pendiente</option>
            <option value="approved" <?= $f['status'] === 'approved' ? 'selected' : '' ?>>Aprobada</option>
            <option value="declined" <?= $f['status'] === 'declined' ? 'selected' : '' ?>>Rechazada</option>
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
          <tr><th>Cotización</th><th>Fecha</th><th>Cliente</th><th>Vence</th><th class="text-end">Total</th><th>Estado</th><th></th></tr>
        </thead>
        <tbody>
          <?php if (empty($cotizaciones)): ?>
            <tr><td colspan="7" class="text-center text-muted-2 py-4">No hay cotizaciones registradas.</td></tr>
          <?php endif; ?>
          <?php foreach ($cotizaciones as $q): ?>
            <tr>
              <td class="fw-700"><?= esc($q['code']) ?></td>
              <td class="small text-muted-2"><?= date('d/m/Y H:i', strtotime($q['created_at'] ?? 'now')) ?></td>
              <td><?= esc($q['cliente'] ?? '—') ?></td>
              <td class="small"><?= ! empty($q['valid_until']) ? date('d/m/Y', strtotime($q['valid_until'])) : '—' ?></td>
              <td class="text-end fw-700"><?= money($q['total']) ?></td>
              <td><?= $statusBadge($q['status']) ?></td>
              <td class="text-end">
                <a href="<?= base_url('cotizaciones/' . $q['id']) ?>" class="btn btn-sm btn-outline-primary">Ver</a>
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