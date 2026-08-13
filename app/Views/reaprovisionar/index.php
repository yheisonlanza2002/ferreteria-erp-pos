<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $whId = (int) $warehouse_id; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle"><?= esc($subtitle) ?></p>
  </div>
  <a href="<?= base_url('ordenes-compra') ?>" class="btn btn-light border">Órdenes de compra</a>
</div>

<div class="card border-0 shadow-sm mb-3">
  <div class="card-body py-3">
    <?= form_open(base_url('reaprovisionar'), ['method' => 'get']) ?>
      <div class="row g-2 align-items-end">
        <div class="col-md-4">
          <label class="form-label mb-1">Bodega</label>
          <select name="warehouse_id" class="form-select" onchange="this.form.submit()">
            <option value="">Todas las bodegas</option>
            <?php foreach ($warehouses as $w): ?>
              <option value="<?= (int) $w['id'] ?>" <?= $whId === (int) $w['id'] ? 'selected' : '' ?>><?= esc($w['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-8">
          <div class="alert alert-warning py-2 mb-0">
            Productos cuyo stock está por debajo del <b>stock mínimo</b>. La cantidad sugerida llena hasta el <b>stock máximo</b>.
          </div>
        </div>
      </div>
    <?= form_close() ?>
  </div>
</div>

<?php if (empty($bajoStock)): ?>
  <div class="card border-0 shadow-sm">
    <div class="card-body text-center text-muted-2 py-5">
      No hay productos bajo el stock mínimo en esta bodega.
    </div>
  </div>
<?php else: ?>
  <?= form_open(base_url('reaprovisionar/generar')) ?>
    <?= csrf_field() ?>
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-header border-0 bg-transparent py-3"><h6 class="fw-800 mb-0">Productos por reaprovisionar</h6></div>
      <div class="card-body pt-0">
        <div class="table-responsive">
          <table class="table align-middle" id="sugTable">
            <thead>
              <tr>
                <th style="width:5%"></th>
                <th>Producto</th>
                <th style="width:10%" class="text-end">Stock</th>
                <th style="width:9%" class="text-end">Mín.</th>
                <th style="width:9%" class="text-end">Máx.</th>
                <th style="width:13%">Cantidad a pedir</th>
                <th style="width:14%">Proveedor sugerido</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($bajoStock as $r): ?>
                <tr>
                  <td class="text-center">
                    <input type="checkbox" name="product_id[]" value="<?= (int) $r['id'] ?>" class="form-check-input" checked>
                  </td>
                  <td>
                    <b><?= esc($r['name']) ?></b>
                    <div class="small text-muted-2"><?= esc($r['code']) ?> · <?= esc($r['unidad']) ?></div>
                  </td>
                  <td class="text-end fw-700 text-danger"><?= rtrim(rtrim(number_format((float) $r['stock'], 4, '.', ''), '0'), '.') ?></td>
                  <td class="text-end"><?= rtrim(rtrim(number_format((float) $r['min_stock'], 4, '.', ''), '0'), '.') ?></td>
                  <td class="text-end"><?= $r['max_stock'] > 0 ? rtrim(rtrim(number_format((float) $r['max_stock'], 4, '.', ''), '0'), '.') : '—' ?></td>
                  <td>
                    <input type="number" name="quantity[<?= (int) $r['id'] ?>]" class="form-control" step="any" min="0.01" value="<?= (float) $r['sugerido'] ?>">
                  </td>
                  <td>
                    <?php $prov = (int) ($r['proveedor_sugerido'] ?? 0); ?>
                    <select name="supplier_for[<?= (int) $r['id'] ?>]" class="form-select form-select-sm" disabled>
                      <option value="">—</option>
                      <?php foreach ($suppliers as $s): ?>
                        <option value="<?= (int) $s['id'] ?>" <?= $prov === (int) $s['id'] ? 'selected' : '' ?>><?= esc($s['company_name']) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
      <div class="card-header border-0 bg-transparent py-3"><h6 class="fw-800 mb-0">Datos de la orden de compra</h6></div>
      <div class="card-body pt-0">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">Proveedor *</label>
            <select name="supplier_id" class="form-select" required>
              <option value="">Seleccionar</option>
              <?php foreach ($suppliers as $s): ?>
                <option value="<?= (int) $s['id'] ?>"><?= esc($s['company_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Bodega de destino</label>
            <select name="warehouse_id" class="form-select">
              <?php foreach ($warehouses as $w): ?>
                <option value="<?= (int) $w['id'] ?>" <?= $whId === (int) $w['id'] ? 'selected' : '' ?>><?= esc($w['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Fecha esperada</label>
            <input type="date" name="expected_date" class="form-control">
          </div>
          <div class="col-md-2">
            <label class="form-label">Descuento (%)</label>
            <input type="number" name="discount_percent" class="form-control" value="0" min="0" max="100" step="0.01">
          </div>
          <div class="col-md-12">
            <label class="form-label">Notas</label>
            <input type="text" name="notes" class="form-control" placeholder="Sugerencia de reaprovisionamiento automática…">
          </div>
        </div>
      </div>
    </div>

    <div class="d-flex gap-2 mb-4">
      <button type="button" class="btn btn-outline-primary" onclick="toggleAll(true)">Seleccionar todo</button>
      <button type="button" class="btn btn-outline-secondary" onclick="toggleAll(false)">Ninguno</button>
      <button type="submit" class="btn btn-primary ms-auto">Generar orden de compra</button>
    </div>
  <?= form_close() ?>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
  function toggleAll(checked) {
    document.querySelectorAll('#sugTable input[type="checkbox"]').forEach(function (c) { c.checked = checked; });
  }
</script>
<?= $this->endSection() ?>