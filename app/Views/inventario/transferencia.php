<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle"><?= esc($subtitle) ?></p>
  </div>
  <a href="<?= base_url('inventario') ?>" class="btn btn-light border">Volver</a>
</div>

<div class="col-lg-6 mb-3">
  <div class="card border-0 shadow-sm">
    <div class="card-body py-2"><span class="text-muted-2 small">Existencia actual (origen):</span> <b id="currentStock">—</b></div>
  </div>
</div>

<div class="card border-0 shadow-sm" style="max-width:640px">
  <div class="card-body p-4">
    <?php if (! empty($errors)): ?>
      <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <?= form_open(base_url('inventario/transferencia')) ?>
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
      <div class="row g-3">
        <div class="col-md-6 mb-3">
          <label class="form-label">Bodega origen *</label>
          <select name="from_warehouse_id" class="form-select" id="from_warehouse_id" required>
            <option value="">Seleccionar…</option>
            <?php foreach ($warehouses as $w): ?>
              <option value="<?= $w['id'] ?>" <?= old('from_warehouse_id') == $w['id'] ? 'selected' : '' ?>><?= esc($w['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label">Bodega destino *</label>
          <select name="to_warehouse_id" class="form-select" id="to_warehouse_id" required>
            <option value="">Seleccionar…</option>
            <?php foreach ($warehouses as $w): ?>
              <option value="<?= $w['id'] ?>" <?= old('to_warehouse_id') == $w['id'] ? 'selected' : '' ?>><?= esc($w['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="mb-3">
        <label class="form-label">Cantidad a transferir *</label>
        <input type="number" name="quantity" step="any" min="0" class="form-control" value="<?= esc(old('quantity')) ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Nota</label>
        <textarea name="note" class="form-control" rows="2"><?= esc(old('note')) ?></textarea>
      </div>
      <button type="submit" class="btn btn-primary px-4">Transferir</button>
    <?= form_close() ?>
  </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
  var BASE = <?= json_encode(base_url()) ?>;
  var selectP = document.getElementById('product_id');
  var selectF = document.getElementById('from_warehouse_id');

  function refreshStock() {
    var p = selectP.value, w = selectF.value;
    if (!p || !w) { document.getElementById('currentStock').textContent = '—'; return; }
    fetch(BASE + 'inventario/stock/' + p + '/' + w)
      .then(function (r) { return r.json(); })
      .then(function (d) { document.getElementById('currentStock').textContent = d.quantity.toLocaleString('es-CO') + ' ' + d.unidad; })
      .catch(function () { document.getElementById('currentStock').textContent = '—'; });
  }

  selectP.addEventListener('change', refreshStock);
  selectF.addEventListener('change', refreshStock);
</script>
<?= $this->endSection() ?>