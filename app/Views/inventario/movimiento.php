<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php
    $esAjuste = $tipo === 'ajuste';
    $esSalida = $tipo === 'salida';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle"><?= esc($subtitle) ?></p>
  </div>
  <a href="<?= base_url('inventario') ?>" class="btn btn-light border">Volver</a>
</div>

<div class="col-lg-6 mb-3">
  <div class="card border-0 shadow-sm">
    <div class="card-body py-2"><span class="text-muted-2 small">Existencia actual en bodega:</span> <b id="currentStock">—</b></div>
  </div>
</div>

<div class="card border-0 shadow-sm" style="max-width:640px">
  <div class="card-body p-4">
    <?php if (! empty($errors)): ?>
      <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <?= form_open(base_url('inventario/' . $tipo)) ?>
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label">Producto *</label>
        <select name="product_id" class="form-select" id="product_id" required>
          <option value="">Seleccionar…</option>
          <?php foreach ($productos as $p): ?>
            <option value="<?= $p['id'] ?>" <?= old('product_id') == $p['id'] ? 'selected' : '' ?>><?= esc($p['code']) ?> — <?= esc($p['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label">Bodega *</label>
        <select name="warehouse_id" class="form-select" id="warehouse_id" required>
          <option value="">Seleccionar…</option>
          <?php foreach ($warehouses as $w): ?>
            <option value="<?= $w['id'] ?>" <?= old('warehouse_id') == $w['id'] ? 'selected' : '' ?>><?= esc($w['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label"><?= $esAjuste ? 'Nueva existencia (unidad base) *' : ($esSalida ? 'Cantidad a sacar *' : 'Cantidad a ingresar *') ?></label>
        <input type="number" name="quantity" step="any" min="0" class="form-control" value="<?= esc(old('quantity')) ?>" required id="quantity">
      </div>
      <?php if (! $esAjuste): ?>
        <div class="mb-3">
          <label class="form-label">Costo unitario <?= $esSalida ? '(opcional)' : '' ?></label>
          <input type="text" inputmode="decimal" name="unit_cost" data-miles class="form-control" value="<?= esc(old('unit_cost', '0')) ?>">
        </div>
      <?php endif; ?>
      <div class="mb-3">
        <label class="form-label">Motivo / nota</label>
        <textarea name="note" class="form-control" rows="2"><?= esc(old('note')) ?></textarea>
      </div>
      <button type="submit" class="btn btn-primary px-4"><?= $esAjuste ? 'Aplicar ajuste' : ($esSalida ? 'Registrar salida' : 'Registrar entrada') ?></button>
    <?= form_close() ?>
  </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
  var BASE = <?= json_encode(base_url()) ?>;
  var selectP = document.getElementById('product_id');
  var selectW = document.getElementById('warehouse_id');

  function refreshStock() {
    var p = selectP.value, w = selectW.value;
    if (!p || !w) { document.getElementById('currentStock').textContent = '—'; return; }
    fetch(BASE + 'inventario/stock/' + p + '/' + w)
      .then(function (r) { return r.json(); })
      .then(function (d) {
        document.getElementById('currentStock').textContent = d.quantity.toLocaleString('es-CO') + ' ' + d.unidad;
      })
      .catch(function () { document.getElementById('currentStock').textContent = '—'; });
  }

  selectP.addEventListener('change', refreshStock);
  selectW.addEventListener('change', refreshStock);
</script>
<?= $this->endSection() ?>