<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $f = $filters; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle"><?= esc($subtitle) ?></p>
  </div>
  <?php if (user_can('expenses.create')): ?>
    <a href="<?= base_url('gastos/nuevo') ?>" class="btn btn-primary">+ Nuevo gasto</a>
  <?php endif; ?>
</div>

<div class="row g-3 mb-3">
  <div class="col-md-3">
    <div class="card border-0 shadow-sm"><div class="card-body">
      <div class="text-muted-2 small">Gastos de hoy</div>
      <div class="fs-4 fw-800 text-danger"><?= money($kpis['hoy']) ?></div>
    </div></div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm"><div class="card-body">
      <div class="text-muted-2 small">Gastos del mes</div>
      <div class="fs-4 fw-800 text-danger"><?= money($kpis['mes']) ?></div>
    </div></div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm"><div class="card-body">
      <div class="text-muted-2 small">Gastos totales</div>
      <div class="fs-4 fw-800 text-primary"><?= money($kpis['total']) ?></div>
    </div></div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm"><div class="card-body">
      <div class="text-muted-2 small">Caja abierta</div>
      <?php if ($open !== null): ?>
        <div class="fs-4 fw-800 text-success">#<?= (int) $open['id'] ?></div>
      <?php else: ?>
        <div class="fs-5 fw-800 text-muted-2">Sin caja</div>
      <?php endif; ?>
    </div></div>
  </div>
</div>

<?php if ($open === null): ?>
  <div class="alert alert-light border py-2 mb-3">
    No tienes caja abierta: los gastos se registrarán <b>sin afectar el efectivo</b>.
    <?php if (user_can('cash.open')): ?><a class="btn btn-sm btn-outline-primary ms-1" href="<?= base_url('caja') ?>">Abrir caja</a><?php endif; ?>
  </div>
<?php else: ?>
  <div class="alert alert-success border py-2 mb-3">
    Los gastos se aplicarán automáticamente como <b>egreso</b> en tu caja #<?= (int) $open['id'] ?>.
  </div>
<?php endif; ?>

<div class="card border-0 shadow-sm mb-3">
  <div class="card-body py-3">
    <?= form_open(base_url('gastos'), ['method' => 'get']) ?>
      <div class="row g-2 align-items-end">
        <div class="col-md-2">
          <label class="form-label mb-1">Categoría</label>
          <select name="category_id" class="form-select">
            <option value="">Todas</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= (int) $c['id'] ?>" <?= $f['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
            <?php endforeach; ?>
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
        <div class="col-md-2">
          <button class="btn btn-primary w-100" type="submit">Filtrar</button>
        </div>
      </div>
    <?= form_close() ?>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr>
            <th>Fecha</th>
            <th>Concepto</th>
            <th>Categoría</th>
            <th>Proveedor</th>
            <th>Registró</th>
            <th class="text-end">Monto</th>
            <th class="text-end">Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($gastos)): ?>
            <tr><td colspan="7" class="text-center text-muted-2 py-4">No hay gastos registrados.</td></tr>
          <?php endif; ?>
          <?php foreach ($gastos as $g): ?>
            <tr>
              <td class="small text-muted-2"><?= date('d/m/Y', strtotime($g['expense_date'])) ?></td>
              <td>
                <b><?= esc($g['description']) ?></b>
                <?php if ($g['cash_movement_id']): ?><span class="badge bg-success ms-1">en caja</span><?php endif; ?>
                <?php if (! empty($g['note'])): ?><div class="small text-muted-2"><?= esc($g['note']) ?></div><?php endif; ?>
              </td>
              <td><span class="badge bg-light border text-dark"><?= esc($g['categoria'] ?? '—') ?></span></td>
              <td class="small"><?= esc($g['proveedor'] ?? '—') ?></td>
              <td class="small text-muted-2"><?= esc($g['usuario'] ?? '—') ?></td>
              <td class="text-end fw-800 text-danger"><?= money($g['amount']) ?></td>
              <td class="text-end">
                <?php if (user_can('expenses.edit')): ?>
                  <a href="<?= base_url('gastos/editar/' . (int) $g['id']) ?>" class="btn btn-sm btn-light border">Editar</a>
                <?php endif; ?>
                <?php if (user_can('expenses.delete')): ?>
                  <form method="post" action="<?= base_url('gastos/eliminar/' . (int) $g['id']) ?>" class="d-inline"
                        onsubmit="return confirm('¿Eliminar este gasto? Se eliminará también su movimiento de caja si lo tiene.');">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-outline-danger">Eliminar</button>
                  </form>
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