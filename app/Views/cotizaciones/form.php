<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $rows = old('product_id') ? array_fill(0, count((array) old('product_id')), null) : [null]; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle"><?= esc($subtitle) ?></p>
  </div>
  <a href="<?= base_url('cotizaciones') ?>" class="btn btn-light border">Volver</a>
</div>

<?php if (session('errors')): ?>
  <div class="alert alert-danger"><ul class="mb-0"><?php foreach (session('errors') as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<?= form_open(base_url('cotizaciones/guardar')) ?>
  <?= csrf_field() ?>

  <div class="card border-0 shadow-sm mb-3">
    <div class="card-header border-0 bg-transparent py-3"><h6 class="fw-800 mb-0">Datos de la cotización</h6></div>
    <div class="card-body pt-0">
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Cliente</label>
          <select name="customer_id" class="form-select">
            <option value="">Consumidor final</option>
            <?php foreach ($customers as $c): ?>
              <option value="<?= (int) $c['id'] ?>" <?= (int) old('customer_id') === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Bodega</label>
          <select name="warehouse_id" class="form-select">
            <?php foreach ($warehouses as $w): ?>
              <option value="<?= (int) $w['id'] ?>"><?= esc($w['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Vigencia</label>
          <input type="date" name="valid_until" class="form-control" value="<?= date('Y-m-d', strtotime('+30 days')) ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Descuento global (%)</label>
          <input type="number" name="discount_percent" step="0.01" min="0" max="100" class="form-control" value="0">
        </div>
        <div class="col-md-9">
          <label class="form-label">Notas</label>
          <input type="text" name="notes" class="form-control" placeholder="Condiciones, plazo de entrega, observaciones…">
        </div>
      </div>
    </div>
  </div>

  <div class="card border-0 shadow-sm mb-3">
    <div class="card-header border-0 bg-transparent py-3 d-flex justify-content-between align-items-center">
      <h6 class="fw-800 mb-0">Productos</h6>
      <button type="button" class="btn btn-sm btn-primary" onclick="addLine()">+ Agregar línea</button>
    </div>
    <div class="card-body pt-0">
      <div class="table-responsive">
        <table class="table align-middle" id="linesTable">
          <thead>
            <tr><th style="width:34%">Producto</th><th style="width:14%">Unidad</th><th style="width:11%">Cantidad</th><th style="width:15%">P. unitario</th><th style="width:13%" class="text-end">Subtotal</th><th style="width:4%"></th></tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $i => $r): ?>
              <tr data-index="<?= $i ?>">
                <td>
                  <select name="product_id[]" class="form-select" onchange="onProductChange(this)">
                    <option value="">— seleccionar —</option>
                    <?php foreach ($catalogo as $cp): ?>
                      <option value="<?= (int) $cp['id'] ?>"><?= esc($cp['code']) ?> — <?= esc($cp['name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td><select name="unit_id[]" class="form-select"></select></td>
                <td><input type="number" name="quantity[]" step="any" min="0.01" class="form-control" value="1"></td>
                <td class="price-cell"></td>
                <td class="text-end subtotal-cell fw-700">0</td>
                <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('tr').remove(); calcTotals()">x</button></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="d-flex justify-content-end gap-4">
        <div><span class="text-muted-2">Subtotal</span> <b id="sumSubtotal">0</b></div>
        <div><span class="text-muted-2">Impuesto</span> <b id="sumTax">0</b></div>
        <div class="fs-5"><span class="fw-800">TOTAL</span> <b class="text-primary" id="sumTotal">0</b></div>
      </div>
    </div>
  </div>

  <button type="submit" class="btn btn-primary px-5">Guardar cotización</button>
<?= form_close() ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
  var catalogo = <?= json_encode(array_values($catalogo)) ?>;
  var lineIndex = document.querySelectorAll('#linesTable tbody tr').length;

  function optionsForProduct(prodId) {
    return catalogo.find(function (p) { return String(p.id) === String(prodId); }) || null;
  }

  function fillUnits(sel, prodId) {
    sel.innerHTML = '';
    var prod = optionsForProduct(prodId);
    if (!prod) return;
    prod.units.forEach(function (u) {
      var o = document.createElement('option');
      o.value = u.unit_id;
      o.text = u.abbr + ' (x' + u.factor + ')';
      o.setAttribute('data-price', u.sale_price);
      if (prod.units.length === 1) o.selected = true;
      sel.appendChild(o);
    });
    calcTotals();
  }

  function onProductChange(select) {
    var tr = select.closest('tr');
    fillUnits(tr.querySelector('select[name="unit_id[]"]'), select.value);
    calcTotals();
  }

  function addLine() {
    var tbody = document.querySelector('#linesTable tbody');
    var tr = document.createElement('tr');
    tr.dataset.index = lineIndex++;
    tr.innerHTML = '<td><select name="product_id[]" class="form-select" onchange="onProductChange(this)"><option value="">— seleccionar —</option>' +
      catalogo.map(function (p) { return '<option value="' + p.id + '">' + p.code + ' — ' + p.name + '</option>'; }).join('') +
      '</select></td>' +
      '<td><select name="unit_id[]" class="form-select"></select></td>' +
      '<td><input type="number" name="quantity[]" step="any" min="0.01" class="form-control" value="1"></td>' +
      '<td class="price-cell"></td>' +
      '<td class="text-end subtotal-cell fw-700">0</td>' +
      '<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest(\'tr\').remove(); calcTotals()">x</button></td>';
    tbody.appendChild(tr);
  }

  function lineTotals() {
    var discountPct = parseFloat(document.querySelector('[name="discount_percent"]').value) || 0;
    document.querySelectorAll('#linesTable tbody tr').forEach(function (tr) {
      var qty = parseFloat(tr.querySelector('[name="quantity[]"]').value) || 0;
      var unitSel = tr.querySelector('[name="unit_id[]"]');
      var price = 0, tax = 0;
      if (unitSel) {
        var opt = unitSel.options[unitSel.selectedIndex];
        if (opt && opt.dataset.price) price = parseFloat(opt.dataset.price) || 0;
      }
      tr.querySelector('.price-cell').textContent = price.toFixed(2);
      var prod = optionsForProduct(tr.querySelector('[name="product_id[]"]').value);
      if (prod) tax = prod.tax_rate;
      var sub = price * qty * (1 - discountPct / 100);
      tr.querySelector('.subtotal-cell').textContent = sub.toFixed(2);
    });
  }

  function calcTotals() {
    lineTotals();
    var sub = 0;
    document.querySelectorAll('.subtotal-cell').forEach(function (c) {
      sub += parseFloat(c.textContent) || 0;
    });
    document.getElementById('sumSubtotal').textContent = sub.toFixed(2);
    document.getElementById('sumTax').textContent = '0.00';
    document.getElementById('sumTotal').textContent = sub.toFixed(2);
  }

  document.querySelector('[name="discount_percent"]').addEventListener('input', calcTotals);
  document.querySelector('#linesTable').addEventListener('input', calcTotals);
  document.querySelector('#linesTable').addEventListener('change', calcTotals);
  document.querySelectorAll('#linesTable tbody tr').forEach(function (tr) {
    var prodSel = tr.querySelector('[name="product_id[]"]');
    if (prodSel && prodSel.value) onProductChange(prodSel);
  });
</script>
<?= $this->endSection() ?>