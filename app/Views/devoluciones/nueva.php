<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $t = $tipo; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle"><?= esc($subtitle) ?></p>
  </div>
  <a href="<?= base_url('devoluciones') ?>" class="btn btn-light border">Volver</a>
</div>

<div class="card border-0 shadow-sm mb-3">
  <div class="card-body py-3">
    <div class="btn-group mb-3">
      <a href="<?= base_url('devoluciones/nueva?tipo=sale') ?>" class="btn <?= $t === 'sale' ? 'btn-primary' : 'btn-light border' ?>">Devolución de venta</a>
      <a href="<?= base_url('devoluciones/nueva?tipo=purchase') ?>" class="btn <?= $t === 'purchase' ? 'btn-primary' : 'btn-light border' ?>">Devolución de compra</a>
    </div>

    <?= form_open(base_url('devoluciones/nueva'), ['method' => 'get']) ?>
      <input type="hidden" name="tipo" value="<?= $t ?>">
      <div class="row g-2 align-items-end">
        <div class="col-md-8">
          <label class="form-label mb-1">Documento a devolver *</label>
          <?php if ($t === 'sale'): ?>
            <select name="sale_id" class="form-select" required>
              <option value="">— seleccionar venta —</option>
              <?php foreach ($ventas as $v): ?>
                <option value="<?= (int) $v['id'] ?>" <?= isset($document) && (int) $document['id'] === (int) $v['id'] ? 'selected' : '' ?>>
                  <?= esc($v['invoice_number']) ?> — <?= esc($v['cliente'] ?? 'Consumidor Final') ?> — <?= money($v['total'], 2) ?>
                </option>
              <?php endforeach; ?>
            </select>
          <?php else: ?>
            <select name="purchase_id" class="form-select" required>
              <option value="">— seleccionar compra —</option>
              <?php foreach ($compras as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= isset($document) && (int) $document['id'] === (int) $c['id'] ? 'selected' : '' ?>>
                  <?= esc($c['invoice_number']) ?> — <?= esc($c['proveedor'] ?? '—') ?> — <?= money($c['total'], 2) ?>
                </option>
              <?php endforeach; ?>
            </select>
          <?php endif; ?>
        </div>
        <div class="col-md-2">
          <button class="btn btn-primary w-100" type="submit">Cargar ítems</button>
        </div>
      </div>
    <?= form_close() ?>
  </div>
</div>

<?php if (empty($document)): ?>
  <div class="card border-0 shadow-sm">
    <div class="card-body text-center py-5 text-muted-2">
      Selecciona el documento del cual deseas devolver mercancía.
    </div>
  </div>
<?php elseif (empty($items)): ?>
  <div class="card border-0 shadow-sm">
    <div class="card-body text-center py-5 text-muted-2">
      No hay ítems disponibles para devolver en este documento.
    </div>
  </div>
<?php else: ?>
  <?= form_open(base_url('devoluciones/guardar')) ?>
    <?= csrf_field() ?>
    <input type="hidden" name="tipo" value="<?= $t ?>">
    <input type="hidden" name="sale_id" value="<?= $t === 'sale' ? (int) $document['id'] : '' ?>">
    <input type="hidden" name="purchase_id" value="<?= $t === 'purchase' ? (int) $document['id'] : '' ?>">

    <div class="card border-0 shadow-sm mb-3">
      <div class="card-header border-0 bg-transparent py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-800 mb-0">
          Ítems a devolver
          <?php if ($t === 'sale'): ?>
            — <?= esc($document['invoice_number'] ?? '') ?>
            <span class="text-muted-2 fw-400">(<?= esc($document['cliente'] ?? 'Consumidor Final') ?>)</span>
          <?php else: ?>
            — <?= esc($document['invoice_number'] ?? '') ?>
            <span class="text-muted-2 fw-400">(<?= esc($document['proveedor'] ?? '') ?>)</span>
          <?php endif; ?>
        </h6>
        <?php if ($t === 'sale'): ?>
          <div class="d-flex align-items-center gap-2">
            <label class="form-label mb-0 small text-muted-2">Bodega de reingreso</label>
            <select name="warehouse_id" class="form-select form-select-sm" style="width:220px">
              <?php foreach ($warehouses as $w): ?>
                <option value="<?= (int) $w['id'] ?>"><?= esc($w['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php endif; ?>
      </div>
      <div class="card-body pt-0">
        <div class="table-responsive">
          <table class="table align-middle">
            <thead>
              <tr>
                <th>Producto</th><th>Unidad</th><th class="text-end">Vendido/Recibido</th>
                <th class="text-end">Disponible</th><th class="text-end">P. unit.</th>
                <th style="width:140px">Cant. a devolver</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($items as $it): ?>
                <?php if ((float) $it['avail_qty'] <= 0) continue; ?>
                <tr>
                  <td><b><?= esc($it['product_name']) ?></b><div class="small text-muted-2"><?= esc($it['product_code']) ?></div></td>
                  <td><?= esc($it['unit_abbr'] ?? '') ?></td>
                  <td class="text-end"><?= rtrim(rtrim(number_format((float) $it['sold_qty'], 4, '.', ''), '0'), '.') ?></td>
                  <td class="text-end fw-700 text-success"><?= rtrim(rtrim(number_format((float) $it['avail_qty'], 4, '.', ''), '0'), '.') ?></td>
                  <td class="text-end"><?= money($it['unit_price'], 2) ?></td>
                  <td>
                    <input type="hidden" name="product_id[]" value="<?= (int) $it['product_id'] ?>">
                    <input type="hidden" name="unit_id[]" value="<?= (int) $it['unit_id'] ?>">
                    <input type="number" name="quantity[]" class="form-control" step="any" min="0"
                           max="<?= rtrim(rtrim(number_format((float) $it['avail_qty'], 4, '.', ''), '0'), '.') ?>"
                           data-avail="<?= (float) $it['avail_qty'] ?>" value="0">
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="row mt-3">
          <div class="col-md-8">
            <label class="form-label">Motivo de la devolución</label>
            <textarea name="reason" class="form-control" rows="2" placeholder="Cliente devolvió mercancía por defecto, sobrante, etc."></textarea>
          </div>
          <div class="col-md-4 d-flex align-items-end justify-content-end">
            <button type="submit" class="btn btn-primary px-5">Registrar devolución</button>
          </div>
        </div>
      </div>
    </div>
  <?= form_close() ?>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('input[name="quantity[]"]').forEach(function (inp) {
      inp.addEventListener('change', function () {
        var max = parseFloat(this.dataset.avail) || 0;
        if (parseFloat(this.value) > max) {
          this.value = max;
        }
        if (parseFloat(this.value) < 0) {
          this.value = 0;
        }
      });
    });
  });
</script>
<?= $this->endSection() ?>
