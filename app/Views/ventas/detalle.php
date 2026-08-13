<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $v = $venta; $cancelled = $v['status'] === 'cancelled'; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle"><?= esc($subtitle) ?></p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= base_url('ventas') ?>" class="btn btn-light border">Volver</a>
    <a href="<?= base_url('ventas/imprimir/' . $v['id']) ?>" class="btn btn-primary" target="_blank">Factura PDF</a>
    <a href="<?= base_url('ventas/boucher/' . $v['id']) ?>" class="btn btn-outline-primary" target="_blank">Boucher</a>
    <?php if (! $cancelled && user_can('sales.annul')): ?>
      <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalAnular">Anular venta</button>
    <?php endif; ?>
  </div>
</div>

<?php if ($cancelled): ?>
  <div class="alert alert-danger py-2 mb-3">
    Venta <b>ANULADA</b> el <?= date('d/m/Y H:i', strtotime($v['cancelled_at'] ?? 'now')) ?> — stock restaurado a los productos.
  </div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2">
          <div>
            <div class="text-muted-2 small">Factura</div>
            <div class="fs-5 fw-800"><?= esc($v['invoice_number']) ?></div>
          </div>
          <div class="text-end">
            <div class="text-muted-2 small">Fecha</div>
            <div><?= date('d/m/Y H:i', strtotime($v['created_at'] ?? 'now')) ?></div>
          </div>
          <div>
            <div class="text-muted-2 small">Cliente</div>
            <div class="fw-700"><?= esc($v['cliente'] ?? 'Consumidor Final') ?></div>
            <?php if (! empty($v['document_number'])): ?>
              <div class="small text-muted-2"><?= esc($v['document_type']) ?> <?= esc($v['document_number']) ?></div>
            <?php endif; ?>
          </div>
          <div>
            <div class="text-muted-2 small">Vendedor</div>
            <div><?= esc($v['vendedor'] ?? '—') ?></div>
          </div>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead><tr><th>Producto</th><th>Cant.</th><th class="text-end">P. unit.</th><th class="text-end">Dscto</th><th class="text-end">Impuesto</th><th class="text-end">Total</th></tr></thead>
            <tbody>
              <?php foreach ($v['items'] as $it): ?>
                <tr>
                  <td><b><?= esc($it['product_name']) ?></b><div class="small text-muted-2"><?= esc($it['product_code']) ?> · <?= esc($it['unit_abbr'] ?? '') ?></div></td>
                  <td><?= rtrim(rtrim(number_format((float) $it['quantity'], 4, '.', ''), '0'), '.') ?></td>
                  <td class="text-end"><?= money($it['unit_price'], 2) ?></td>
                  <td class="text-end"><?= money($it['discount'], 2) ?></td>
                  <td class="text-end"><?= money($it['tax'], 2) ?></td>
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
        <div class="d-flex justify-content-between mb-1"><span class="text-muted-2">Subtotal</span><b><?= money($v['subtotal'], 2) ?></b></div>
        <div class="d-flex justify-content-between mb-1"><span class="text-muted-2">Descuento</span><b>-<?= money($v['discount'], 2) ?></b></div>
        <div class="d-flex justify-content-between mb-1"><span class="text-muted-2">Impuesto</span><b><?= money($v['tax'], 2) ?></b></div>
        <hr class="my-2">
        <div class="d-flex justify-content-between fs-5"><span class="fw-800">TOTAL</span><b class="fw-800 text-primary"><?= money($v['total'], 2) ?></b></div>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <h6 class="mb-3">Pagos</h6>
        <?php foreach ($v['payments'] as $p): ?>
          <div class="d-flex justify-content-between align-items-center bg-light border rounded p-2 px-3 mb-2">
            <span><?= esc($p['method_name']) ?></span>
            <?php if (! empty($p['reference'])): ?><span class="small text-muted-2"><?= esc($p['reference']) ?></span><?php endif; ?>
            <b><?= money($p['amount'], 2) ?></b>
          </div>
        <?php endforeach; ?>
        <div class="text-muted-2 small mt-2">Costo de venta estimado: <?= money($v['cost_total'], 2) ?></div>
        <?php if (! empty($v['notes'])): ?>
          <div class="small mt-2 p-2 bg-light border rounded"><?= nl2br(esc($v['notes'])) ?></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Modal anular -->
<div class="modal fade" id="modalAnular" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <?= form_open(base_url('ventas/anular/' . $v['id'])) ?>
        <?= csrf_field() ?>
        <div class="modal-header"><h5 class="modal-title">Anular venta <?= esc($v['invoice_number']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <p class="text-muted-2">Se devolverá el stock de todos los productos y se revertirán los pagos/crédito.</p>
          <label class="form-label">Motivo</label>
          <textarea name="motivo" class="form-control" rows="2" placeholder="Error de tipeo, devolución total…"></textarea>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-danger">Confirmar anulación</button>
        </div>
      <?= form_close() ?>
    </div>
  </div>
</div>
<?= $this->endSection() ?>