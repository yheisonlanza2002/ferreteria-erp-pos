<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $o = $orden; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle"><?= esc($subtitle) ?></p>
  </div>
  <a href="<?= base_url('ordenes-compra/' . $o['id']) ?>" class="btn btn-light border">Volver</a>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card border-0 shadow-sm">
      <div class="card-header border-0 bg-transparent py-3"><h6 class="fw-800 mb-0">Líneas a recibir — <?= esc($o['order_number']) ?></h6></div>
      <div class="card-body pt-0">
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead><tr><th>Producto</th><th>Cant.</th><th class="text-end">P. unit.</th><th class="text-end">Subtotal</th></tr></thead>
            <tbody>
              <?php foreach ($o['items'] as $it): ?>
                <tr>
                  <td><b><?= esc($it['product_name']) ?></b><div class="small text-muted-2"><?= esc($it['product_code']) ?> · <?= esc($it['unit_abbr'] ?? '') ?></div></td>
                  <td><?= rtrim(rtrim(number_format((float) $it['quantity'], 4, '.', ''), '0'), '.') ?></td>
                  <td class="text-end"><?= money($it['unit_price'], 2) ?></td>
                  <td class="text-end fw-700"><?= money($it['subtotal'], 2) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <h6 class="mb-3">Resumen de la orden</h6>
        <div class="d-flex justify-content-between mb-1"><span class="text-muted-2">Subtotal</span><b><?= money($o['subtotal'], 2) ?></b></div>
        <div class="d-flex justify-content-between mb-1"><span class="text-muted-2">Descuento</span><b>-<?= money($o['discount'], 2) ?></b></div>
        <div class="d-flex justify-content-between mb-1"><span class="text-muted-2">Impuesto</span><b><?= money($o['tax'], 2) ?></b></div>
        <hr class="my-2">
        <div class="d-flex justify-content-between fs-5"><span class="fw-800">TOTAL</span><b class="text-primary"><?= money($o['total'], 2) ?></b></div>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <?php if (! empty($errors)): ?>
          <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>

        <?= form_open(base_url('compras/recepcion')) ?>
          <?= csrf_field() ?>
          <input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>">
          <h6 class="mb-3">Registrar recepción</h6>
          <div class="mb-3">
            <label class="form-label">Factura del proveedor</label>
            <input type="text" name="invoice_number" class="form-control" placeholder="Opcional — se genera CXP-0001">
          </div>
          <div class="mb-3">
            <label class="form-label">Pago inicial</label>
            <select name="payment_method_id[]" class="form-select mb-2">
              <option value="">Sin pago inicial (a crédito)</option>
              <?php foreach ($methods as $m): ?>
                <option value="<?= (int) $m['id'] ?>"><?= esc($m['name']) ?></option>
              <?php endforeach; ?>
            </select>
            <div class="input-group">
              <span class="input-group-text">$</span>
              <input type="text" inputmode="decimal" name="amount[]" data-miles class="form-control" value="0" placeholder="Monto">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Notas</label>
            <input type="text" name="notes" class="form-control">
          </div>
          <button type="submit" class="btn btn-success w-100">Confirmar recepción y entrada a bodega</button>
        <?= form_close() ?>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>