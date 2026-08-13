<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $f = $filters; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle"><?= esc($subtitle) ?></p>
  </div>
  <div class="d-flex gap-2">
    <?php if ($open === null && user_can('cash.open')): ?>
      <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalAbrir">+ Abrir caja</button>
    <?php endif; ?>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-md-3">
    <div class="card border-0 shadow-sm"><div class="card-body">
      <div class="text-muted-2 small">Cajas abiertas</div>
      <div class="fs-4 fw-800"><?= (int) $kpis['abiertas'] ?></div>
    </div></div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm"><div class="card-body">
      <div class="text-muted-2 small">Ingresos hoy</div>
      <div class="fs-4 fw-800 text-success"><?= money($kpis['ingresos_hoy']) ?></div>
    </div></div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm"><div class="card-body">
      <div class="text-muted-2 small">Egresos hoy</div>
      <div class="fs-4 fw-800 text-danger"><?= money($kpis['egresos_hoy']) ?></div>
    </div></div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm"><div class="card-body">
      <div class="text-muted-2 small">Efectivo en cajas abiertas</div>
      <div class="fs-4 fw-800 text-primary"><?= money($kpis['ingresos_hoy'] - (float) $kpis['egresos_hoy']) ?></div>
    </div></div>
  </div>
</div>

<?php if ($open !== null): ?>
  <div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
          <span class="badge bg-success mb-1">Abierta</span>
          <div class="fw-800 fs-5">Caja #<?= (int) $open['id'] ?></div>
          <div class="small text-muted-2">Apertura: <?= date('d/m/Y H:i', strtotime($open['opening_date'])) ?> · Cajero: <?= esc($open['cajero'] ?? '') ?><?= ! empty($open['bodega']) ? ' · ' . esc($open['bodega']) : '' ?></div>
        </div>
        <div class="d-flex gap-3 text-end">
          <div><div class="small text-muted-2">Inicial</div><b><?= money($open['initial_amount']) ?></b></div>
          <div><div class="small text-muted-2">Ingresos</div><b class="text-success"><?= money($open['totals']['ingreso']) ?></b></div>
          <div><div class="small text-muted-2">Egresos</div><b class="text-danger"><?= money($open['totals']['egreso']) ?></b></div>
          <div><div class="small text-muted-2">Esperado</div><b class="text-primary"><?= money($open['expected']) ?></b></div>
        </div>
        <div class="d-flex gap-2">
          <?php if (user_can('cash.move')): ?>
            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalMovimiento">+ Movimiento</button>
          <?php endif; ?>
          <?php if (user_can('cash.close')): ?>
            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#modalCerrar">Cerrar caja</button>
          <?php endif; ?>
          <a href="<?= base_url('caja/' . (int) $open['id']) ?>" class="btn btn-light border">Ver detalle</a>
        </div>
      </div>
    </div>
  </div>
<?php else: ?>
  <div class="alert alert-light border py-2 mb-3">No tienes caja abierta. <button type="button" class="btn btn-sm btn-primary" <?= user_can('cash.open') ? '' : 'disabled' ?> data-bs-toggle="modal" data-bs-target="#modalAbrir">Abrir caja</button></div>
<?php endif; ?>

<div class="card border-0 shadow-sm mb-3">
  <div class="card-body py-3">
    <?= form_open(base_url('caja'), ['method' => 'get']) ?>
      <div class="row g-2 align-items-end">
        <div class="col-md-2">
          <label class="form-label mb-1">Estado</label>
          <select name="status" class="form-select">
            <option value="">Todos</option>
            <option value="open" <?= $f['status'] === 'open' ? 'selected' : '' ?>>Abierta</option>
            <option value="closed" <?= $f['status'] === 'closed' ? 'selected' : '' ?>>Cerrada</option>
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
          <tr><th>#</th><th>Cajero</th><th>Apertura</th><th>Cierre</th><th class="text-end">Inicial</th><th class="text-end">Esperado</th><th class="text-end">Real</th><th class="text-end">Diferencia</th><th>Estado</th><th></th></tr>
        </thead>
        <tbody>
          <?php if (empty($registers)): ?>
            <tr><td colspan="10" class="text-center text-muted-2 py-4">No hay cajas registradas.</td></tr>
          <?php endif; ?>
          <?php foreach ($registers as $r): ?>
            <?php
              $t = $totals[(int) $r['id']] ?? ['ingreso' => 0.0, 'egreso' => 0.0];
              $expected = (float) $r['initial_amount'] + (float) $t['ingreso'] - (float) $t['egreso'];
              $diff = (float) $r['difference'];
            ?>
            <tr>
              <td class="fw-700">#<?= (int) $r['id'] ?></td>
              <td><?= esc($r['cajero'] ?? '—') ?></td>
              <td class="small text-muted-2"><?= date('d/m/Y H:i', strtotime($r['opening_date'])) ?></td>
              <td class="small text-muted-2"><?= ! empty($r['closing_date']) ? date('d/m/Y H:i', strtotime($r['closing_date'])) : '—' ?></td>
              <td class="text-end"><?= money($r['initial_amount']) ?></td>
              <td class="text-end fw-700"><?= money($expected) ?></td>
              <td class="text-end"><?= $r['status'] === 'closed' ? money($r['real_amount']) : '—' ?></td>
              <td class="text-end fw-700 <?= $r['status'] === 'closed' ? ($diff < 0 ? 'text-danger' : ($diff > 0 ? 'text-warning' : 'text-success')) : '' ?>">
                <?= $r['status'] === 'closed' ? money($diff) : '—' ?>
              </td>
              <td><span class="badge bg-<?= $r['status'] === 'open' ? 'success' : 'secondary' ?>"><?= esc($r['status']) ?></span></td>
              <td class="text-end"><a href="<?= base_url('caja/' . (int) $r['id']) ?>" class="btn btn-sm btn-outline-primary">Ver</a></td>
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

<!-- Modal abrir -->
<div class="modal fade" id="modalAbrir" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <?= form_open(base_url('caja/abrir')) ?>
        <?= csrf_field() ?>
        <div class="modal-header"><h5 class="modal-title">Abrir caja</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Saldo inicial *</label>
            <input type="text" inputmode="decimal" name="initial_amount" data-miles class="form-control" value="0" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Bodega</label>
            <select name="warehouse_id" class="form-select">
              <option value="">— Sin bodega —</option>
              <?php foreach ($warehouses as $w): ?>
                <option value="<?= (int) $w['id'] ?>"><?= esc($w['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="form-label">Nota</label>
            <input type="text" name="note" class="form-control">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary">Abrir caja</button>
        </div>
      <?= form_close() ?>
    </div>
  </div>
</div>

<!-- Modal movimiento -->
<?php if ($open !== null): ?>
<div class="modal fade" id="modalMovimiento" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <?= form_open(base_url('caja/movimiento')) ?>
        <?= csrf_field() ?>
        <input type="hidden" name="cash_register_id" value="<?= (int) $open['id'] ?>">
        <div class="modal-header"><h5 class="modal-title">Registrar movimiento</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Tipo</label>
            <select name="type" class="form-select" required>
              <option value="ingreso">Ingreso</option>
              <option value="egreso">Egreso</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Concepto *</label>
            <input type="text" name="concept" class="form-control" required>
          </div>
          <div>
            <label class="form-label">Monto *</label>
            <input type="text" inputmode="decimal" name="amount" data-miles class="form-control" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary">Registrar</button>
        </div>
      <?= form_close() ?>
    </div>
  </div>
</div>

<!-- Modal cerrar -->
<div class="modal fade" id="modalCerrar" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <?= form_open(base_url('caja/cerrar')) ?>
        <?= csrf_field() ?>
        <input type="hidden" name="cash_register_id" value="<?= (int) $open['id'] ?>">
        <div class="modal-header"><h5 class="modal-title">Cerrar caja #<?= (int) $open['id'] ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <p class="text-muted-2 small mb-1">Efectivo esperado: <b class="text-primary"><?= money($open['expected']) ?></b></p>
          <p class="text-muted-2 small">Se calcula como inicial + ingresos − egresos.</p>
          <div class="mb-3">
            <label class="form-label">Arqueo (efectivo real) *</label>
            <input type="text" inputmode="decimal" name="real_amount" data-miles class="form-control" value="<?= number_format((float) $open['expected'], 2, '.', '') ?>" required>
          </div>
          <div>
            <label class="form-label">Observaciones</label>
            <input type="text" name="note" class="form-control">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-danger">Cerrar y arquear</button>
        </div>
      <?= form_close() ?>
    </div>
  </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>