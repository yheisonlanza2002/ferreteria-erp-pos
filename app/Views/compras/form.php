<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php
    $rows = [['product_id' => null, 'unit_id' => null, 'quantity' => 1, 'unit_price' => '']];
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle">Registra la compra con entrada inmediata a bodega.</p>
  </div>
  <a href="<?= base_url('compras') ?>" class="btn btn-light border">Volver</a>
</div>

<?php if (! empty($errors)): ?>
  <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<?= form_open(base_url('compras/guardar')) ?>
  <?= csrf_field() ?>

  <div class="card border-0 shadow-sm mb-3">
    <div class="card-header border-0 bg-transparent py-3"><h6 class="fw-800 mb-0">Datos de la compra</h6></div>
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
        <div class="col-md-4">
          <label class="form-label">Bodega</label>
          <select name="warehouse_id" class="form-select">
            <?php foreach ($warehouses as $w): ?>
              <option value="<?= (int) $w['id'] ?>"><?= esc($w['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Factura del proveedor</label>
          <input type="text" name="invoice_number" class="form-control" placeholder="Opcional (se auto-genera CXP-0001)">
        </div>
        <div class="col-md-3">
          <label class="form-label">Descuento global (%)</label>
          <input type="number" name="discount_percent" step="0.01" min="0" max="100" class="form-control" value="0">
        </div>
        <div class="col-md-9">
          <label class="form-label">Notas</label>
          <input type="text" name="notes" class="form-control">
        </div>
      </div>
    </div>
  </div>

  <div class="card border-0 shadow-sm mb-3">
    <div class="card-header border-0 bg-transparent py-3 d-flex justify-content-between align-items-center">
      <h6 class="fw-800 mb-0">Productos recibidos</h6>
      <button type="button" class="btn btn-sm btn-primary" onclick="addLine()">+ Agregar línea</button>
    </div>
    <div class="card-body pt-0">
      <div class="table-responsive">
        <table class="table align-middle" id="linesTable">
          <thead>
            <tr><th style="width:32%">Producto</th><th style="width:13%">Unidad</th><th style="width:11%">Cantidad</th><th style="width:15%">P. unitario</th><th style="width:14%" class="text-end">Subtotal</th><th style="width:4%"></th></tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $i => $r): ?>
              <tr data-index="<?= $i ?>">
                <td>
                  <select name="product_id[]" class="form-select" onchange="onProductChange(this)">
                    <option value="">— seleccionar —</option>
                    <?php foreach ($catalogo as $cp): ?>
                      <option value="<?= (int) $cp['id'] ?>" data-tax="<?= (float) $cp['tax_rate'] ?>" data-price="<?= (float) $cp['purchase_price'] ?>"><?= esc($cp['code']) ?> — <?= esc($cp['name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td><select name="unit_id[]" class="form-select"></select></td>
                <td><input type="number" name="quantity[]" step="any" min="0.01" class="form-control" value="1"></td>
<td><input type="text" inputmode="decimal" name="unit_price[]" data-miles class="form-control"></td>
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

  <div class="card border-0 shadow-sm mb-3">
    <div class="card-header border-0 bg-transparent py-3"><h6 class="fw-800 mb-0">Pago inicial (opcional)</h6></div>
    <div class="card-body pt-0">
      <p class="text-muted-2 small">Si no registras pago, la compra queda a crédito (cuenta por pagar).</p>
      <div class="row g-3">
        <div class="col-md-5">
          <label class="form-label">Método de pago</label>
          <select name="payment_method_id[]" class="form-select">
            <option value="">Sin pago inicial</option>
            <?php foreach ($methods as $m): ?>
              <option value="<?= (int) $m['id'] ?>"><?= esc($m['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Monto</label>
          <input type="text" inputmode="decimal" name="amount[]" data-miles class="form-control" value="0">
        </div>
      </div>
      <button type="submit" class="btn btn-primary px-5 mt-3">Registrar compra</button>
    </div>
  </div>
<?= form_close() ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
  var catalogo = <?= json_encode(array_values($catalogo)) ?>;
  var lineIndex = document.querySelectorAll('#linesTable tbody tr').length;

  function optionsForProduct(prodId) {
    return catalogo.find(function (p) { return p.id == prodId; }) || null;
  }

  function fillUnits(sel, prodId) {
    sel.innerHTML = '';
    var prod = optionsForProduct(prodId);
    if (!prod) return;
    prod.units.forEach(function (u) {
      var o = document.createElement('option');
      o.value = u.unit_id;
      o.text = u.abbr + ' (x' + u.factor + ')';
      o.setAttribute('data-price', u.purchase_price);
      if (prod.units.length === 1) o.selected = true;
      sel.appendChild(o);
    });
  }

  function onProductChange(select) {
    var tr = select.closest('tr');
    var prod = optionsForProduct(select.value);
    var unitSel = tr.querySelector('select[name="unit_id[]"]');
    fillUnits(unitSel, select.value);
    if (prod) {
      var priceInput = tr.querySelector('input[name="unit_price[]"]');
      if (!priceInput.value) {
        var p = unitSel.options[unitSel.selectedIndex] ? unitSel.options[unitSel.selectedIndex].dataset.price : prod.purchase_price;
        priceInput.value = p;
      }
      window.formatMiles && window.formatMiles(priceInput);
      priceInput.dataset.tax = prod.tax_rate;
    }
    calcTotals();
  }

  function addLine() {
    var opts = '<option value="">— seleccionar —</option>';
    catalogo.forEach(function (p) {
      opts += '<option value="' + p.id + '" data-tax="' + p.tax_rate + '" data-price="' + p.purchase_price + '">' + p.code + ' — ' + p.name + '</option>';
    });
    var tr = document.createElement('tr');
    tr.setAttribute('data-index', lineIndex);
    tr.innerHTML =
      '<td><select name="product_id[]" class="form-select" onchange="onProductChange(this)">' + opts + '</select></td>' +
      '<td><select name="unit_id[]" class="form-select"></select></td>' +
      '<td><input type="number" name="quantity[]" step="any" min="0.01" class="form-control" value="1"></td>' +
      '<td><input type="text" inputmode="decimal" name="unit_price[]" data-miles class="form-control"></td>' +
      '<td class="text-end subtotal-cell fw-700">0</td>' +
      '<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest(\'tr\').remove(); calcTotals()">x</button></td>';
    document.querySelector('#linesTable tbody').appendChild(tr);
    lineIndex++;
  }

  function calcTotals() {
    var sub = 0, tax = 0;
    document.querySelectorAll('#linesTable tbody tr').forEach(function (tr) {
      var qty = parseFloat(tr.querySelector('input[name="quantity[]"]').value) || 0;
      var price = parseMiles(tr.querySelector('input[name="unit_price[]"]').value) || 0;
      var taxRate = parseFloat(tr.querySelector('input[name="unit_price[]"]').dataset.tax) || 0;
      var lineSub = qty * price;
      sub += lineSub;
      tax += lineSub * taxRate / 100;
      tr.querySelector('.subtotal-cell').textContent = lineSub.toLocaleString('es-CO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    });
    document.getElementById('sumSubtotal').textContent = sub.toLocaleString('es-CO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('sumTax').textContent = tax.toLocaleString('es-CO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('sumTotal').textContent = (sub + tax).toLocaleString('es-CO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('#linesTable tbody tr').forEach(function (tr) {
      var sel = tr.querySelector('select[name="product_id[]"]');
      tr.querySelectorAll('input').forEach(function (inp) { inp.addEventListener('input', calcTotals); });
      if (sel.value) onProductChange(sel);
      calcTotals();
    });
  });
</script>
<?= $this->endSection() ?>