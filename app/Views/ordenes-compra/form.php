<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php
    $isEdit = ! empty($orden['id']);
    $rows = [];
    if ($isEdit) {
        foreach ($orden['items'] as $it) {
            $rows[] = [
                'product_id' => $it['product_id'], 'unit_id' => $it['unit_id'],
                'quantity' => $it['quantity'], 'unit_price' => $it['unit_price'],
            ];
        }
    } else {
        $rows[] = ['product_id' => null, 'unit_id' => null, 'quantity' => 1, 'unit_price' => ''];
    }
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle">Productos, cantidades y precios de compra acordados.</p>
  </div>
  <a href="<?= base_url('ordenes-compra') ?>" class="btn btn-light border">Volver</a>
</div>

<?php if (! empty($errors)): ?>
  <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<?= form_open($isEdit ? base_url('ordenes-compra/actualizar/' . $orden['id']) : base_url('ordenes-compra/guardar')) ?>
  <?= csrf_field() ?>

  <div class="card border-0 shadow-sm mb-3">
    <div class="card-header border-0 bg-transparent py-3"><h6 class="fw-800 mb-0">Datos de la orden</h6></div>
    <div class="card-body pt-0">
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Proveedor *</label>
          <select name="supplier_id" class="form-select" required>
            <option value="">Seleccionar</option>
            <?php $selSupplier = (int) ($orden['supplier_id'] ?? old('supplier_id')); ?>
            <?php foreach ($suppliers as $s): ?>
              <option value="<?= (int) $s['id'] ?>" <?= $selSupplier === (int) $s['id'] ? 'selected' : '' ?>><?= esc($s['company_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Bodega de destino</label>
          <select name="warehouse_id" class="form-select">
            <?php $selWh = (int) ($orden['warehouse_id'] ?? old('warehouse_id')); ?>
            <?php foreach ($warehouses as $w): ?>
              <option value="<?= (int) $w['id'] ?>" <?= $selWh === (int) $w['id'] ? 'selected' : '' ?>><?= esc($w['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Fecha prevista</label>
          <input type="date" name="expected_date" class="form-control" value="<?= esc(old('expected_date', $orden['expected_date'] ?? '')) ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Descuento global (%)</label>
          <input type="number" name="discount_percent" step="0.01" min="0" max="100" class="form-control" value="<?= esc(old('discount_percent', $orden['discount_percent'] ?? '0')) ?>">
        </div>
        <div class="col-md-9">
          <label class="form-label">Notas</label>
          <input type="text" name="notes" class="form-control" value="<?= esc(old('notes', $orden['notes'] ?? '')) ?>">
        </div>
      </div>
    </div>
  </div>

  <div class="card border-0 shadow-sm">
    <div class="card-header border-0 bg-transparent py-3 d-flex justify-content-between align-items-center">
      <h6 class="fw-800 mb-0">Líneas de la orden</h6>
      <button type="button" class="btn btn-sm btn-primary" onclick="addLine()">+ Agregar línea</button>
    </div>
    <div class="card-body pt-0">
      <div class="table-responsive">
        <table class="table align-middle" id="linesTable">
          <thead>
            <tr><th style="width:34%">Producto</th><th style="width:14%">Unidad</th><th style="width:12%">Cantidad</th><th style="width:16%">P. unitario</th><th style="width:14%" class="text-end">Subtotal</th><th style="width:4%"></th></tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $i => $r): ?>
              <tr data-index="<?= $i ?>">
                <td>
                  <select name="product_id[]" class="form-select" onchange="onProductChange(this)">
                    <option value="">— seleccionar —</option>
                    <?php foreach ($catalogo as $cp): ?>
                      <option value="<?= (int) $cp['id'] ?>" data-tax="<?= (float) $cp['tax_rate'] ?>" data-price="<?= (float) $cp['purchase_price'] ?>"
                        <?= (int) ($r['product_id'] ?? 0) === (int) $cp['id'] ? 'selected' : '' ?>><?= esc($cp['code']) ?> — <?= esc($cp['name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
<td><select name="unit_id[]" class="form-select" data-prev-unit="<?= (int) ($r['unit_id'] ?? 0) ?>"></select></td>
                <td><input type="number" name="quantity[]" step="any" min="0.01" class="form-control" value="<?= esc($r['quantity'] ?? 1) ?>"></td>
                <td><input type="text" inputmode="decimal" name="unit_price[]" data-miles class="form-control" value="<?= esc($r['unit_price'] ?? '') ?>"></td>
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

      <button type="submit" class="btn btn-primary px-5 mt-3"><?= $isEdit ? 'Actualizar orden' : 'Guardar orden' ?></button>
    </div>
  </div>
<?= form_close() ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
  var catalogo = <?= json_encode(array_values($catalogo)) ?>;
  var lineIndex = document.querySelectorAll('#linesTable tbody tr').length;

  function optionsForProduct(prodId) {
    var prod = catalogo.find(function (p) { return p.id == prodId; });
    return prod || null;
  }

  function fillUnits(sel, prod, prevUnit) {
    sel.innerHTML = '';
    var prod2 = optionsForProduct(prod);
    if (!prod2) return;
    prod2.units.forEach(function (u) {
      var o = document.createElement('option');
      o.value = u.unit_id;
      o.text = u.abbr + ' (x' + u.factor + ')';
      o.setAttribute('data-price', u.purchase_price);
      if ((prevUnit && u.unit_id == prevUnit) || prod2.units.length === 1 && !prevUnit) o.selected = true;
      sel.appendChild(o);
    });
  }

  function onProductChange(select) {
    var tr = select.closest('tr');
    var prodEls = select.options[select.selectedIndex];
    var prod = optionsForProduct(select.value);
    var unitSel = tr.querySelector('select[name="unit_id[]"]');
    fillUnits(unitSel, select.value, unitSel.dataset.prev || '');
    if (prod) {
      var priceInput = tr.querySelector('input[name="unit_price[]"]');
      if (!priceInput.value) {
        var p = unitSel.options[unitSel.selectedIndex] ? unitSel.options[unitSel.selectedIndex].dataset.price : prod.purchase_price;
        priceInput.value = p;
      }
      window.formatMiles && window.formatMiles(priceInput);
      tr.querySelector('input[name="unit_price[]"]').dataset.tax = prod.tax_rate;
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
      var lineTax = lineSub * taxRate / 100;
      sub += lineSub;
      tax += lineTax;
      tr.querySelector('.subtotal-cell').textContent = lineSub.toLocaleString('es-CO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    });
    document.getElementById('sumSubtotal').textContent = sub.toLocaleString('es-CO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('sumTax').textContent = tax.toLocaleString('es-CO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('sumTotal').textContent = (sub + tax).toLocaleString('es-CO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('#linesTable tbody tr').forEach(function (tr) {
      var sel = tr.querySelector('select[name="product_id[]"]');
      var unitSel = tr.querySelector('select[name="unit_id[]"]');
      var prevUnit = unitSel.dataset.prevUnit || '';
      if (sel.value) {
        fillUnits(unitSel, sel.value, prevUnit);
        var priceInput = tr.querySelector('input[name="unit_price[]"]');
        priceInput.dataset.tax = sel.options[sel.selectedIndex].dataset.tax;
      }
      tr.querySelectorAll('input').forEach(function (inp) {
        inp.addEventListener('input', calcTotals);
      });
      calcTotals();
    });
  });
</script>
<?= $this->endSection() ?>