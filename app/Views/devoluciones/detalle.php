<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $d = $devolucion; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle"><?= esc($subtitle) ?></p>
  </div>
  <a href="<?= base_url('devoluciones') ?>" class="btn btn-light border">Volver</a>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2">
          <div>
            <div class="text-muted-2 small">Devolución</div>
            <div class="fs-5 fw-800"><?= esc($d['code']) ?></div>
            <div>
              <?= $d['type'] === 'purchase' ? '<span class="badge bg-primary">Compra</span>' : '<span class="badge bg-info text-dark">Venta</span>' ?>
              <?= $d['status'] === 'cancelled' ? '<span class="badge bg-danger">Anulada</span>' : '<span class="badge bg-success">Completada</span>' ?>
            </div>
          </div>
          <div class="text-end">
            <div class="text-muted-2 small">Fecha</div>
            <div><?= date('d/m/Y H:i', strtotime($d['created_at'] ?? 'now')) ?></div>
          </div>
          <div>
            <div class="text-muted-2 small">Documento origen</div>
            <div class="fw-700"><?= esc($d['type'] === 'sale' ? ($d['sale_number'] ?? '—') : ($d['purchase_number'] ?? '—')) ?></div>
            <div class="small text-muted-2">
              <?= $d['type'] === 'sale'
                  ? esc($d['cliente'] ?? 'Consumidor Final')
                  : esc($d['proveedor'] ?? '—') ?>
            </div>
          </div>
          <div>
            <div class="text-muted-2 small">Usuario</div>
            <div><?= esc($d['usuario'] ?? '—') ?></div>
            <div class="small text-muted-2"><?= esc($d['bodega'] ?? '') ?></div>
          </div>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead><tr><th>Producto</th><th>Unidad</th><th class="text-end">Cant.</th><th class="text-end">P. unit.</th><th class="text-end">Subtotal</th></tr></thead>
            <tbody>
              <?php foreach ($d['items'] as $it): ?>
                <tr>
                  <td><b><?= esc($it['product_name']) ?></b><div class="small text-muted-2"><?= esc($it['product_code']) ?></div></td>
                  <td><?= esc($it['unit_abbr'] ?? '') ?></td>
                  <td class="text-end"><?= rtrim(rtrim(number_format((float) $it['quantity'], 4, '.', ''), '0'), '.') ?></td>
                  <td class="text-end"><?= money($it['unit_price'], 2) ?></td>
                  <td class="text-end fw-700"><?= money($it['subtotal'], 2) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="d-flex justify-content-end gap-4 mt-3">
          <div><span class="text-muted-2">Subtotal</span> <b><?= money($d['subtotal'], 2) ?></b></div>
          <div><span class="text-muted-2">Impuesto</span> <b><?= money($d['tax'], 2) ?></b></div>
          <div class="fs-5"><span class="fw-800">TOTAL</span> <b class="text-primary fw-800"><?= money($d['total'], 2) ?></b></div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <h6 class="mb-3">Motivo</h6>
        <?php if (! empty($d['reason'])): ?>
          <div class="p-2 bg-light border rounded"><?= nl2br(esc($d['reason'])) ?></div>
        <?php else: ?>
          <p class="text-muted-2 mb-0">Sin motivo registrado.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
