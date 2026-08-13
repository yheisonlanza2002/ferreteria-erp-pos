<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $c = $compra; $cancelled = $c['status'] === 'cancelled'; ?>
<?php
    $paid = 0.0;
    foreach ($c['payments'] as $pay) { $paid += (float) $pay['amount']; }
    $outstanding = max(0, (float) $c['total'] - $paid);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle"><?= esc($subtitle) ?></p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= base_url('compras') ?>" class="btn btn-light border">Volver</a>
    <a href="<?= base_url('compras/imprimir/' . $c['id']) ?>" class="btn btn-primary" target="_blank">Imprimir PDF</a>
    <?php if (! $cancelled && $outstanding > 0.01 && user_can('purchases.edit')): ?>
      <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalPago">Registrar pago</button>
    <?php endif; ?>
    <?php if (! $cancelled && user_can('purchases.annul')): ?>
      <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalAnular">Anular compra</button>
    <?php endif; ?>
  </div>
</div>

<?php if ($cancelled): ?>
  <div class="alert alert-danger py-2 mb-3">Compra <b>ANULADA</b> — stock, pagos y cuentas por pagar revertidos.</div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2">
          <div>
            <div class="text-muted-2 small">Factura</div>
            <div class="fs-5 fw-800"><?= esc($c['invoice_number']) ?></div>
            <?php if (! empty($c['order_number'])): ?>
              <div class="small text-muted-2">OC <?= esc($c['order_number']) ?></div>
            <?php endif; ?>
          </div>
          <div class="text-end">
            <div class="text-muted-2 small">Fecha</div>
            <div><?= date('d/m/Y H:i', strtotime($c['created_at'] ?? 'now')) ?></div>
          </div>
          <div>
            <div class="text-muted-2 small">Proveedor</div>
            <div class="fw-700"><?= esc($c['proveedor'] ?? '—') ?></div>
            <?php if (! empty($c['document_number'])): ?>
              <div class="small text-muted-2"><?= esc($c['document_type']) ?> <?= esc($c['document_number']) ?></div>
            <?php endif; ?>
          </div>
          <div>
            <div class="text-muted-2 small">Bodega</div>
            <div><?= esc($c['warehouse_name'] ?? '—') ?></div>
            <div class="small text-muted-2"><?= esc($c['usuario'] ?? '') ?></div>
          </div>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead><tr><th>Producto</th><th>Cant.</th><th class="text-end">P. unit.</th><th class="text-end">Subtotal</th></tr></thead>
            <tbody>
              <?php foreach ($c['items'] as $it): ?>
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
        <h6 class="mb-3">Resumen</h6>
        <div class="d-flex justify-content-between mb-1"><span class="text-muted-2">Subtotal</span><b><?= money($c['subtotal'], 2) ?></b></div>
        <div class="d-flex justify-content-between mb-1"><span class="text-muted-2">Descuento</span><b>-<?= money($c['discount'], 2) ?></b></div>
        <div class="d-flex justify-content-between mb-1"><span class="text-muted-2">Impuesto</span><b><?= money($c['tax'], 2) ?></b></div>
        <hr class="my-2">
        <div class="d-flex justify-content-between fs-5"><span class="fw-800">TOTAL</span><b class="text-primary"><?= money($c['total'], 2) ?></b></div>
        <div class="d-flex justify-content-between mt-2"><span class="text-muted-2">Pagado</span><b class="text-success"><?= money($paid, 2) ?></b></div>
        <div class="d-flex justify-content-between"><span class="text-muted-2">Por pagar</span><b class="<?= $outstanding > 0 ? 'text-danger' : 'text-success' ?>"><?= money($outstanding, 2) ?></b></div>
      </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <h6 class="mb-3">Pagos</h6>
        <?php foreach ($c['payments'] as $p): ?>
          <div class="d-flex justify-content-between align-items-center bg-light border rounded p-2 px-3 mb-2">
            <span><?= esc($p['method_name']) ?></span>
            <b><?= money($p['amount'], 2) ?></b>
          </div>
        <?php endforeach; ?>
        <?php if (empty($c['payments'])): ?><p class="text-muted-2 small mb-0">Sin pagos registrados.</p><?php endif; ?>
        <?php if (! empty($c['notes'])): ?>
          <div class="small mt-2 p-2 bg-light border rounded"><?= nl2br(esc($c['notes'])) ?></div>
        <?php endif; ?>
      </div>
    </div>

    <a href="<?= base_url('proveedores/' . $c['supplier_id']) ?>" class="btn btn-light border w-100">Ver cuenta del proveedor</a>
  </div>
</div>

<!-- Modal pago -->
<?php if (! $cancelled): ?>
<div class="modal fade" id="modalPago" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <?= form_open(base_url('compras/registrar-pago')) ?>
        <?= csrf_field() ?>
        <input type="hidden" name="purchase_id" value="<?= (int) $c['id'] ?>">
        <div class="modal-header"><h5 class="modal-title">Registrar pago — <?= esc($c['invoice_number']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <p class="text-muted-2 small">Saldo pendiente: <b><?= money($outstanding, 2) ?></b></p>
          <div class="mb-3">
            <label class="form-label">Método de pago</label>
            <select name="payment_method_id" class="form-select" required>
              <?php foreach ($methods as $m): ?>
                <option value="<?= (int) $m['id'] ?>"><?= esc($m['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Monto *</label>
            <input type="text" inputmode="decimal" name="amount" data-miles class="form-control" value="<?= $outstanding == (int) $outstanding ? (int) $outstanding : $outstanding ?>" required>
          </div>
          <div>
            <label class="form-label">Referencia</label>
            <input type="text" name="reference" class="form-control">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary">Registrar pago</button>
        </div>
      <?= form_close() ?>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Modal anular -->
<?php if (! $cancelled): ?>
<div class="modal fade" id="modalAnular" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <?= form_open(base_url('compras/anular/' . $c['id'])) ?>
        <?= csrf_field() ?>
        <div class="modal-header"><h5 class="modal-title">Anular compra <?= esc($c['invoice_number']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <p class="text-muted-2">Se revertirá la entrada de stock, los pagos y las cuentas por pagar.</p>
          <label class="form-label">Motivo</label>
          <textarea name="motivo" class="form-control" rows="2" placeholder="Mercancía devuelta, error de facturación…"></textarea>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-danger">Confirmar anulación</button>
        </div>
      <?= form_close() ?>
    </div>
  </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>