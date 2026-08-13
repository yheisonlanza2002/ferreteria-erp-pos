<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $o = $orden; ?>
<?php
    $badge = [
        'pending'   => ['bg-secondary', 'Pendiente'],
        'approved'  => ['bg-info text-dark', 'Aprobada'],
        'received'  => ['bg-success', 'Recibida'],
        'cancelled' => ['bg-danger', 'Cancelada'],
    ][$o['status']];
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($o['order_number']) ?></div>
    <p class="page-subtitle"><?= esc($o['proveedor'] ?? '') ?> · <span class="badge <?= $badge[0] ?>"><?= $badge[1] ?></span></p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= base_url('ordenes-compra') ?>" class="btn btn-light border">Volver</a>
    <?php if ($o['status'] === 'pending' && user_can('purchase_orders.edit')): ?>
      <a href="<?= base_url('ordenes-compra/editar/' . $o['id']) ?>" class="btn btn-outline-primary">Editar</a>
    <?php endif; ?>
    <?php if ($o['status'] === 'pending' && user_can('purchase_orders.approve')): ?>
      <form method="post" action="<?= base_url('ordenes-compra/aprobar/' . $o['id']) ?>" class="d-inline">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-success">Aprobar orden</button>
      </form>
    <?php endif; ?>
    <?php if ($o['status'] === 'approved' && user_can('purchases.receive')): ?>
      <a href="<?= base_url('compras/recibir/' . $o['id']) ?>" class="btn btn-primary">Recibir mercancía</a>
    <?php endif; ?>
    <?php if ($o['status'] === 'pending' && user_can('purchase_orders.delete')): ?>
      <form method="post" action="<?= base_url('ordenes-compra/eliminar/' . $o['id']) ?>" class="d-inline" onsubmit="return confirm('¿Eliminar esta orden?');">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-outline-danger">Eliminar</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
          <div><span class="text-muted-2 small d-block">Fecha</span><span><?= date('d/m/Y H:i', strtotime($o['created_at'] ?? 'now')) ?></span></div>
          <div><span class="text-muted-2 small d-block">Fecha prevista</span><span><?= ! empty($o['expected_date']) ? date('d/m/Y', strtotime($o['expected_date'])) : '—' ?></span></div>
          <div><span class="text-muted-2 small d-block">Bodega</span><span><?= esc($o['warehouse_name'] ?? '—') ?></span></div>
          <div><span class="text-muted-2 small d-block">Creada por</span><span><?= esc($o['usuario'] ?? '—') ?></span></div>
        </div>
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
    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <h6 class="mb-3">Resumen</h6>
        <div class="d-flex justify-content-between mb-1"><span class="text-muted-2">Subtotal</span><b><?= money($o['subtotal'], 2) ?></b></div>
        <div class="d-flex justify-content-between mb-1"><span class="text-muted-2">Descuento</span><b>-<?= money($o['discount'], 2) ?></b></div>
        <div class="d-flex justify-content-between mb-1"><span class="text-muted-2">Impuesto</span><b><?= money($o['tax'], 2) ?></b></div>
        <hr class="my-2">
        <div class="d-flex justify-content-between fs-5"><span class="fw-800">TOTAL</span><b class="text-primary"><?= money($o['total'], 2) ?></b></div>
        <?php if (! empty($o['notes'])): ?>
          <div class="small mt-3 p-2 bg-light border rounded"><?= nl2br(esc($o['notes'])) ?></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>