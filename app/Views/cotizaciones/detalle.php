<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $q = $cotizacion; $status = $q['status']; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle"><?= esc($subtitle) ?></p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= base_url('cotizaciones') ?>" class="btn btn-light border">Volver</a>
    <a href="<?= base_url('cotizaciones/imprimir/' . $q['id']) ?>" class="btn btn-primary" target="_blank">Imprimir PDF</a>
    <?php if ($status === 'pending'): ?>
      <?php if (user_can('quotes.approve')): ?>
        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalAprobar">Aprobar y generar venta</button>
      <?php endif; ?>
      <?php if (user_can('quotes.approve')): ?>
        <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalRechazar">Rechazar</button>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<?php
    $badge = [
        'pending'  => 'bg-warning text-dark',
        'approved' => 'bg-success',
        'declined' => 'bg-danger',
    ];
?>
<div class="alert <?= $badge[$status] ?? 'bg-secondary' ?> py-2 mb-3">
  Cotización <b><?= esc($q['code']) ?></b> — estado: <b><?= esc($status) ?></b>
  <?php if ($status === 'approved' && ! empty($q['sale_id'])): ?>
    → se generó la venta <a class="text-decoration-underline" href="<?= base_url('ventas/' . $q['sale_id']) ?>">#<?= (int) $q['sale_id'] ?></a>
  <?php endif; ?>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2">
          <div>
            <div class="text-muted-2 small">Cotización</div>
            <div class="fs-5 fw-800"><?= esc($q['code']) ?></div>
          </div>
          <div class="text-end">
            <div class="text-muted-2 small">Fecha</div>
            <div><?= date('d/m/Y H:i', strtotime($q['created_at'] ?? 'now')) ?></div>
          </div>
          <div>
            <div class="text-muted-2 small">Cliente</div>
            <div class="fw-700"><?= esc($q['cliente'] ?? 'Consumidor Final') ?></div>
            <?php if (! empty($q['document_number'])): ?>
              <div class="small text-muted-2"><?= esc($q['document_type']) ?> <?= esc($q['document_number']) ?></div>
            <?php endif; ?>
          </div>
          <div>
            <div class="text-muted-2 small">Vigencia</div>
            <div><?= ! empty($q['valid_until']) ? date('d/m/Y', strtotime($q['valid_until'])) : '—' ?></div>
          </div>
          <div>
            <div class="text-muted-2 small">Elaboró</div>
            <div><?= esc($q['vendedor'] ?? '—') ?></div>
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
              <?php foreach ($q['items'] as $it): ?>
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
        <div class="d-flex justify-content-between mb-1"><span class="text-muted-2">Subtotal</span><b><?= money($q['subtotal'], 2) ?></b></div>
        <div class="d-flex justify-content-between mb-1"><span class="text-muted-2">Descuento</span><b>-<?= money($q['discount'], 2) ?></b></div>
        <div class="d-flex justify-content-between mb-1"><span class="text-muted-2">Impuesto</span><b><?= money($q['tax'], 2) ?></b></div>
        <hr class="my-2">
        <div class="d-flex justify-content-between fs-5"><span class="fw-800">TOTAL</span><b class="fw-800 text-primary"><?= money($q['total'], 2) ?></b></div>
        <?php if (! empty($q['notes'])): ?>
          <div class="small mt-3 p-2 bg-light border rounded"><?= nl2br(esc($q['notes'])) ?></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php if ($status === 'pending'): ?>
  <!-- Modal aprobar -->
  <div class="modal fade" id="modalAprobar" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <?= form_open(base_url('cotizaciones/aprobar/' . $q['id'])) ?>
          <?= csrf_field() ?>
          <div class="modal-header"><h5 class="modal-title">Aprobar y generar venta</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
          <div class="modal-body">
            <p class="text-muted-2">Se creará la venta completa (descuento, impuestos, salida de stock y pago).</p>
            <div class="mb-3">
              <label class="form-label">Método de pago</label>
              <select name="payment_method_id" class="form-select">
                <?php foreach ($methods as $m): ?>
                  <option value="<?= (int) $m['id'] ?>"><?= esc($m['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Monto</label>
              <input type="text" inputmode="decimal" name="amount" data-miles class="form-control" value="<?= (float) $q['total'] ?>">
            </div>
            <div class="mb-3">
              <label class="form-label">Referencia</label>
              <input type="text" name="reference" class="form-control" placeholder="Nº de transferencia, cheque…">
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-success">Confirmar y generar venta</button>
          </div>
        <?= form_close() ?>
      </div>
    </div>
  </div>

  <!-- Modal rechazar -->
  <div class="modal fade" id="modalRechazar" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <?= form_open(base_url('cotizaciones/rechazar/' . $q['id'])) ?>
          <?= csrf_field() ?>
          <div class="modal-header"><h5 class="modal-title">Rechazar cotización</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
          <div class="modal-body">
            <label class="form-label">Motivo del rechazo</label>
            <textarea name="motivo" class="form-control" rows="3" placeholder="Precio muy alto, cliente desistió…"></textarea>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-danger">Rechazar cotización</button>
          </div>
        <?= form_close() ?>
      </div>
    </div>
  </div>
<?php endif; ?>
<?= $this->endSection() ?>