<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php
    $isEdit  = ! empty($producto['id']);
    $baseSel = (int) ($producto['base_unit_id'] ?? old('base_unit_id'));

    // Filas iniciales de presentaciones/unidades
    $rows = [];
    if (old('pu_unit')) {
        $ou   = old('pu_unit');
        $of   = old('pu_factor');
        $os   = old('pu_sale');
        $op   = old('pu_purchase');
        $ob   = old('pu_barcode');
        $odd  = (array) old('pu_default');
        foreach ($ou as $i => $u) {
            $rows[] = [
                'unit_id' => $u, 'factor' => $of[$i] ?? '', 'sale_price' => $os[$i] ?? '',
                'purchase_price' => $op[$i] ?? '', 'barcode' => $ob[$i] ?? '', 'is_default' => in_array((string) $i, $odd, true),
            ];
        }
    } elseif ($isEdit) {
        $rows = $unidadesP;
    } else {
        $rows[] = ['unit_id' => null, 'factor' => 1, 'sale_price' => '', 'purchase_price' => '', 'barcode' => '', 'is_default' => true];
    }
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= $isEdit ? 'Editar producto' : 'Nuevo producto' ?></div>
    <p class="page-subtitle">Si el producto se vende por metro, kilo o caja, agrega sus presentaciones abajo.</p>
  </div>
  <a href="<?= base_url('productos') ?>" class="btn btn-light border">Volver</a>
</div>

<?php if (! empty($errors)): ?>
  <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<?= form_open($isEdit ? base_url('productos/actualizar/' . $producto['id']) : base_url('productos/guardar'), ['enctype' => 'multipart/form-data']) ?>
  <?= csrf_field() ?>
  <div class="row g-3">

    <!-- Datos generales -->
    <div class="col-lg-7">
      <div class="card border-0 shadow-sm">
        <div class="card-header border-0 bg-transparent py-3"><h6 class="fw-800 mb-0">Datos generales</h6></div>
        <div class="card-body pt-0">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Código *</label>
              <input type="text" name="code" class="form-control" value="<?= esc(old('code', $producto['code'] ?? '')) ?>" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">Código de barras</label>
              <input type="text" name="barcode" class="form-control" value="<?= esc(old('barcode', $producto['barcode'] ?? '')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Imagen</label>
              <input type="file" name="image" accept="image/*" class="form-control" id="prodImage">
              <div class="form-text">JPG o PNG. Opcional.</div>
            </div>
            <div class="col-md-4">
              <label class="form-label">Tipo</label>
              <select name="type" class="form-select">
                <option value="product" <?= ($producto['type'] ?? 'product') === 'product' ? 'selected' : '' ?>>Producto (con inventario)</option>
                <option value="service" <?= ($producto['type'] ?? '') === 'service' ? 'selected' : '' ?>>Servicio</option>
              </select>
            </div>
            <?php if (! empty($producto['image'])): ?>
              <div class="col-md-4 text-end">
                <label class="form-label d-block">&nbsp;</label>
                <img src="<?= base_url($producto['image']) ?>" alt="" style="width:56px;height:56px;object-fit:cover;border-radius:8px;border:1px solid #eee">
              </div>
            <?php endif; ?>
            <div class="col-12">
              <label class="form-label">Nombre *</label>
              <input type="text" name="name" class="form-control" value="<?= esc(old('name', $producto['name'] ?? '')) ?>" required>
            </div>
            <div class="col-12">
              <label class="form-label">Descripción</label>
              <textarea name="description" class="form-control" rows="2"><?= esc(old('description', $producto['description'] ?? '')) ?></textarea>
            </div>
            <div class="col-md-4">
              <label class="form-label">Categoría</label>
              <select name="category_id" class="form-select">
                <option value="">Sin categoría</option>
                <?php foreach ($categorias as $c): ?>
                  <option value="<?= $c['id'] ?>" <?= (int) ($producto['category_id'] ?? old('category_id')) === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Marca</label>
              <select name="brand_id" class="form-select">
                <option value="">Sin marca</option>
                <?php foreach ($marcas as $m): ?>
                  <option value="<?= $m['id'] ?>" <?= (int) ($producto['brand_id'] ?? old('brand_id')) === (int) $m['id'] ? 'selected' : '' ?>><?= esc($m['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Impuesto</label>
              <select name="tax_id" class="form-select">
                <option value="">Sin impuesto</option>
                <?php foreach ($impuestos as $t): ?>
                  <option value="<?= $t['id'] ?>" <?= (int) ($producto['tax_id'] ?? old('tax_id')) === (int) $t['id'] ? 'selected' : '' ?>><?= esc($t['name']) ?> (<?= number_format((float) $t['rate'], 1) ?>%)</option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Precios y stock -->
    <div class="col-lg-5">
      <div class="card border-0 shadow-sm">
        <div class="card-header border-0 bg-transparent py-3"><h6 class="fw-800 mb-0">Precios y existencias</h6></div>
        <div class="card-body pt-0">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Unidad base *</label>
              <select name="base_unit_id" class="form-select" required>
                <option value="">Seleccionar</option>
                <?php foreach ($unidades as $u): ?>
                  <option value="<?= $u['id'] ?>" <?= $baseSel === (int) $u['id'] ? 'selected' : '' ?>>
                    <?= esc($u['name']) ?> (<?= esc($u['abbreviation']) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Precio de venta (base) *</label>
              <input type="text" inputmode="decimal" name="sale_price" data-miles class="form-control"
                     value="<?= esc(old('sale_price', $producto['sale_price'] ?? '')) ?>" required id="basePrice">
            </div>
            <div class="col-md-6">
              <label class="form-label">Precio de compra (base)</label>
              <input type="text" inputmode="decimal" name="purchase_price" data-miles class="form-control"
                     value="<?= esc(old('purchase_price', $producto['purchase_price'] ?? '')) ?>" id="basePurchasePrice">
            </div>
            <div class="col-md-3">
              <label class="form-label">Stock mín.</label>
              <input type="number" name="min_stock" step="any" min="0" class="form-control"
                     value="<?= esc(old('min_stock', $producto['min_stock'] ?? '0')) ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label">Stock máx.</label>
              <input type="number" name="max_stock" step="any" min="0" class="form-control"
                     value="<?= esc(old('max_stock', $producto['max_stock'] ?? '0')) ?>">
            </div>
            <?php if ($isEdit): ?>
              <div class="col-12">
                <span class="badge bg-light border text-dark">Existencia actual:</span>
                <b><?= number_format((float) ($stock ?? 0), 2) ?> <?= esc($producto['unidad_base'] ?? '') ?></b>
              </div>
            <?php else: ?>
              <div class="col-12">
                <label class="form-label">Existencia inicial (en unidad base)</label>
                <input type="number" name="stock_inicial" step="any" min="0" class="form-control"
                       value="<?= esc(old('stock_inicial', '0')) ?>">
                <div class="form-text">Se registrará un movimiento de stock inicial en la bodega principal.</div>
              </div>
            <?php endif; ?>
            <div class="col-12 form-check form-switch">
              <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active"
                     <?= ! $isEdit || (int) $producto['is_active'] === 1 ? 'checked' : '' ?>>
              <label class="form-check-label" for="is_active">Producto activo</label>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Presentaciones / unidades -->
    <div class="col-12">
      <div class="card border-0 shadow-sm">
        <div class="card-header border-0 bg-transparent py-3 d-flex justify-content-between align-items-center">
          <h6 class="fw-800 mb-0">Presentaciones (venta por unidad, metro, caja, rollo…)</h6>
          <button type="button" class="btn btn-sm btn-primary" onclick="addUnitRow()">+ Agregar presentación</button>
        </div>
        <div class="card-body pt-0">
          <div class="table-responsive">
            <table class="table align-middle" id="unitsTable">
              <thead>
                <tr>
                  <th style="width:24%">Unidad</th>
                  <th style="width:12%">Factor (1 present. = ? base)</th>
                  <th style="width:15%">Precio venta</th>
                  <th style="width:15%">Precio compra</th>
                  <th style="width:18%">Código de barras</th>
                  <th style="width:8%">Predet.</th>
                  <th style="width:4%"></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($rows as $i => $r): ?>
                  <tr data-index="<?= $i ?>">
                    <td>
                      <select name="pu_unit[]" class="form-select">
                        <option value="">—</option>
                        <?php foreach ($unidades as $u): ?>
                          <option value="<?= $u['id'] ?>" <?= (int) ($r['unit_id'] ?? 0) === (int) $u['id'] ? 'selected' : '' ?>>
                            <?= esc($u['name']) ?> (<?= esc($u['abbreviation']) ?>)
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </td>
                    <td><input type="number" name="pu_factor[]" step="any" min="0" class="form-control" value="<?= esc($r['factor'] ?? 1) ?>"></td>
                    <td><input type="text" inputmode="decimal" name="pu_sale[]" data-miles class="form-control" value="<?= esc($r['sale_price'] ?? '') ?>"></td>
                    <td><input type="text" inputmode="decimal" name="pu_purchase[]" data-miles class="form-control" value="<?= esc($r['purchase_price'] ?? '') ?>"></td>
                    <td><input type="text" name="pu_barcode[]" class="form-control" value="<?= esc($r['barcode'] ?? '') ?>"></td>
                    <td class="text-center">
                      <input class="form-check-input" type="radio" name="pu_default" value="<?= $i ?>"
                             <?= ! empty($r['is_default']) ? 'checked' : '' ?>>
                    </td>
                    <td class="text-center">
                      <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeUnitRow(this)">x</button>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <p class="text-muted-2 small mb-0">
            <b>Factor:</b> cuántas unidades base equivalen a 1 de esa presentación.
            Ej.: Cable base <i>Metro</i> → presentación <i>Rollo</i> con factor 100 y precio 320.000.
          </p>
        </div>
      </div>
    </div>

    <div class="col-12">
      <button type="submit" class="btn btn-primary px-5">Guardar producto</button>
    </div>
  </div>
<?= form_close() ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
  var unitOptions = [
    <?php foreach ($unidades as $u): ?>
      { id: <?= (int) $u['id'] ?>, label: "<?= esc($u['name']) ?> (<?= esc($u['abbreviation']) ?>)" },
    <?php endforeach; ?>
  ];
  var rowCount = document.querySelectorAll('#unitsTable tbody tr').length;

  // Preview de imagen seleccionada al elegir archivo
  document.getElementById('prodImage').addEventListener('change', function () {
    if (this.files && this.files[0]) {
      var url = URL.createObjectURL(this.files[0]);
      var prev = document.getElementById('prodImagePrev');
      if (!prev) {
        prev = document.createElement('img');
        prev.id = 'prodImagePrev';
        prev.alt = 'preview';
        prev.style.cssText = 'width:56px;height:56px;object-fit:cover;border-radius:8px;border:1px solid #eee;margin-top:8px';
        this.parentNode.appendChild(prev);
      }
      prev.src = url;
    }
  });

  function addUnitRow() {
    var opts = '<option value="">—</option>' + unitOptions.map(function (o) {
      return '<option value="' + o.id + '">' + o.label + '</option>';
    }).join('');
    var tr = document.createElement('tr');
    tr.setAttribute('data-index', rowCount);
    tr.innerHTML =
      '<td><select name="pu_unit[]" class="form-select">' + opts + '</select></td>' +
      '<td><input type="number" name="pu_factor[]" step="any" min="0" class="form-control" value="1"></td>' +
      '<td><input type="text" inputmode="decimal" name="pu_sale[]" data-miles class="form-control"></td>' +
      '<td><input type="text" inputmode="decimal" name="pu_purchase[]" data-miles class="form-control"></td>' +
      '<td><input type="text" name="pu_barcode[]" class="form-control"></td>' +
      '<td class="text-center"><input class="form-check-input" type="radio" name="pu_default" value="' + rowCount + '"></td>' +
      '<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeUnitRow(this)">x</button></td>';
    document.querySelector('#unitsTable tbody').appendChild(tr);
    rowCount++;
  }

  function removeUnitRow(btn) {
    btn.closest('tr').remove();
  }
</script>
<?= $this->endSection() ?>