<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0">Inventario</div>
    <p class="page-subtitle">Kardex, movimientos y existencias.</p>
  </div>
  <div class="d-flex gap-2">
    <?php if (user_can('inventory.create')): ?>
      <a href="<?= base_url('inventario/entrada') ?>" class="btn btn-success">+ Entrada</a>
    <?php endif; ?>
    <?php if (user_can('inventory.edit')): ?>
      <a href="<?= base_url('inventario/salida') ?>" class="btn btn-warning">- Salida</a>
    <?php endif; ?>
    <?php if (user_can('inventory.adjust')): ?>
      <a href="<?= base_url('inventario/ajuste') ?>" class="btn btn-light border">Ajuste</a>
    <?php endif; ?>
    <?php if (user_can('inventory.transfer')): ?>
      <a href="<?= base_url('inventario/transferencia') ?>" class="btn btn-primary">Transferir</a>
    <?php endif; ?>
  </div>
</div>

<?php
    $f = $filters;
    $signClass = fn(string $t): string => in_array($t, ['salida', 'salida_venta', 'salida_devolucion', 'transferencia_salida'], true) ? 'text-danger' : 'text-success';
    $sign      = fn(string $t): string => in_array($t, ['salida', 'salida_venta', 'salida_devolucion', 'transferencia_salida'], true) ? '−' : '+';
?>

<div class="row g-3 mb-3">
  <div class="col-md-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small">Existencias totales</div>
        <div class="fw-800 fs-5"><?= number_format((float) $totals['total'], 2) ?> <small class="text-muted-2">uds.</small></div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small">Productos con existencias</div>
        <div class="fw-800 fs-5"><?= (int) $totals['products'] ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small">Stock bajo mínimos</div>
        <div class="fw-800 fs-5 <?= $lowStockCount > 0 ? 'text-danger' : 'text-success' ?>"><?= $lowStockCount ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small">Bodegas activas</div>
        <div class="fw-800 fs-5"><?= count($warehouses) ?></div>
      </div>
    </div>
  </div>
</div>

<?php if (! empty($lowStock)): ?>
<div class="card border-0 shadow-sm mb-3">
  <div class="card-header border-0 bg-transparent py-3">
    <h6 class="fw-800 mb-0">Productos con stock bajo / agotado <span class="badge bg-danger ms-1"><?= count($lowStock) ?></span></h6>
  </div>
  <div class="card-body pt-0">
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead>
          <tr><th>Código</th><th>Producto</th><th class="text-end">Existencias</th><th class="text-end">Mínimo</th><th>Unidad</th><th></th></tr>
        </thead>
        <tbody>
          <?php foreach ($lowStock as $ls): ?>
            <tr>
              <td class="small text-muted-2"><?= esc($ls['code']) ?></td>
              <td><b><?= esc($ls['name']) ?></b></td>
              <td class="text-end fw-800 <?= (float) $ls['stock_total'] > 0 ? 'text-warning' : 'text-danger' ?>"><?= number_format((float) $ls['stock_total'], 2) ?></td>
              <td class="text-end small"><?= number_format((float) $ls['min_stock'], 2) ?></td>
              <td class="small"><?= esc($ls['unidad_base'] ?? '') ?></td>
              <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= base_url('inventario/kardex/' . (int) $ls['id']) ?>">Ver kardex</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="card border-0 shadow-sm mb-3">
  <div class="card-body py-3">
    <?= form_open(base_url('inventario'), ['method' => 'get', 'data-ajax-search' => '1']) ?>
      <div class="row g-2 align-items-end">
        <div class="col-md-3">
          <label class="form-label mb-1">Buscar producto</label>
          <input type="text" name="q" class="form-control" placeholder="Código o nombre…" value="<?= esc($f['q']) ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label mb-1">Bodega</label>
          <select name="warehouse_id" class="form-select">
            <option value="">Todas</option>
            <?php foreach ($warehouses as $w): ?>
              <option value="<?= $w['id'] ?>" <?= $f['warehouse_id'] == $w['id'] ? 'selected' : '' ?>><?= esc($w['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label mb-1">Tipo</label>
          <select name="movement_type" class="form-select">
            <option value="">Todos</option>
            <?php foreach ($movementLabels as $k => $lbl): ?>
              <option value="<?= $k ?>" <?= $f['movement_type'] === $k ? 'selected' : '' ?>><?= $lbl ?></option>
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
          <tr><th>Fecha</th><th>Producto</th><th>Bodega</th><th>Tipo</th><th class="text-end">Cantidad</th><th class="text-end">Costo</th><th>Usuario</th><th>Nota</th></tr>
        </thead>
        <tbody>
          <?php foreach ($movements as $m): ?>
            <tr>
              <td class="text-muted-2 small"><?= date('d/m/Y H:i', strtotime($m['created_at'] ?? 'now')) ?></td>
              <td><a href="<?= base_url('inventario/kardex/' . $m['product_id']) ?>" class="text-decoration-none"><b><?= esc($m['product_name'] ?? '—') ?></b></a>
                <div class="small text-muted-2"><?= esc($m['product_code'] ?? '') ?></div>
              </td>
              <td class="small"><?= esc($m['warehouse_name'] ?? '—') ?></td>
              <td><span class="badge bg-light text-dark border"><?= esc($movementLabels[$m['movement_type']] ?? $m['movement_type']) ?></span></td>
              <td class="text-end fw-800 <?= $signClass($m['movement_type']) ?>"><?= $sign($m['movement_type']) ?> <?= number_format((float) $m['quantity'], 2) ?> <?= esc($m['unidad_base'] ?? '') ?></td>
              <td class="text-end small"><?= money($m['unit_cost']) ?></td>
              <td class="small"><?= esc($m['user_name'] ?? 'Sistema') ?></td>
              <td class="small text-muted-2"><?= esc($m['note'] ?? '') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if (! empty($pager)): ?>
      <div class="d-flex justify-content-end">
        <?= $pager->links() ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<?= $this->endSection() ?>