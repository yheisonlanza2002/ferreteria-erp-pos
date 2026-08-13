<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $p = $proveedor; $account = $p['account'] ?? null; $bal = (float) $p['balance']; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle"><?= esc($subtitle) ?></p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= base_url('proveedores') ?>" class="btn btn-light border">Volver</a>
    <?php if (user_can('suppliers.edit')): ?>
      <a href="<?= base_url('proveedores/editar/' . $p['id']) ?>" class="btn btn-outline-primary">Editar</a>
    <?php endif; ?>
    <?php if (user_can('suppliers.pay') && $bal > 0): ?>
      <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalPagar">Registrar pago</button>
    <?php endif; ?>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <div class="fw-800 fs-5"><?= esc($p['company_name']) ?></div>
        <div class="small text-muted-2 mb-2"><?= esc($p['document_type']) ?> <?= esc($p['document_number'] ?? '—') ?></div>
        <?php if (! empty($p['contact_name'])): ?><div class="small"><b>Contacto:</b> <?= esc($p['contact_name']) ?></div><?php endif; ?>
        <?php if (! empty($p['phone'])): ?><div class="small"><b>Tel:</b> <?= esc($p['phone']) ?></div><?php endif; ?>
        <?php if (! empty($p['email'])): ?><div class="small"><b>Email:</b> <?= esc($p['email']) ?></div><?php endif; ?>
        <?php if (! empty($p['address'])): ?><div class="small"><b>Dir:</b> <?= esc($p['address']) ?></div><?php endif; ?>
        <?php if (! empty($p['notes'])): ?><div class="small mt-2 p-2 bg-light border rounded"><?= nl2br(esc($p['notes'])) ?></div><?php endif; ?>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <h6 class="mb-3">Cuenta por pagar</h6>
        <div class="d-flex justify-content-between mb-1"><span class="text-muted-2">Saldo actual</span><b class="<?= $bal > 0 ? 'text-danger' : 'text-success' ?>"><?= money($bal, 2) ?></b></div>
        <div class="d-flex justify-content-between mb-1"><span class="text-muted-2">Cupo de crédito</span><b><?= money(($account['credit_limit'] ?? 0)) ?></b></div>
        <div class="d-flex justify-content-between"><span class="text-muted-2">Disponible</span><b><?= money(max(0, (float) ($account['credit_limit'] ?? 0) - $bal)) ?></b></div>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-header border-0 bg-transparent py-3"><h6 class="fw-800 mb-0">Compras</h6></div>
      <div class="card-body pt-0">
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead><tr><th>Factura</th><th>Fecha</th><th class="text-end">Total</th><th>Pago</th><th>Estado</th></tr></thead>
            <tbody>
              <?php if (empty($purchases)): ?><tr><td colspan="5" class="text-center text-muted-2 py-4">Sin compras registradas.</td></tr><?php endif; ?>
              <?php foreach ($purchases as $c): ?>
                <tr>
                  <td><a class="fw-700" href="<?= base_url('compras/' . $c['id']) ?>"><?= esc($c['invoice_number']) ?></a></td>
                  <td class="small text-muted-2"><?= date('d/m/Y', strtotime($c['created_at'] ?? 'now')) ?></td>
                  <td class="text-end fw-700"><?= money($c['total']) ?></td>
                  <td><span class="badge bg-<?= $c['payment_status'] === 'paid' ? 'success' : ($c['payment_status'] === 'partial' ? 'warning text-dark' : 'info text-dark') ?>"><?= esc($c['payment_status']) ?></span></td>
                  <td><span class="badge bg-<?= $c['status'] === 'received' ? 'success' : 'danger' ?>"><?= esc($c['status']) ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php if (! empty($pager)): ?><div class="d-flex justify-content-end"><?= $pager->links() ?></div><?php endif; ?>
      </div>
    </div>

    <div class="row g-3">
      <div class="col-md-6">
        <div class="card border-0 shadow-sm">
          <div class="card-header border-0 bg-transparent py-3"><h6 class="fw-800 mb-0">Órdenes de compra</h6></div>
          <div class="card-body pt-0">
            <?php if (empty($orders)): ?><p class="text-muted-2 small mb-0">Sin órdenes.</p><?php endif; ?>
            <?php foreach ($orders as $o): ?>
              <a class="d-flex justify-content-between align-items-center text-decoration-none py-1" href="<?= base_url('ordenes-compra/' . $o['id']) ?>">
                <span class="fw-700"><?= esc($o['order_number']) ?></span>
                <span class="badge bg-<?= $o['status'] === 'pending' ? 'secondary' : ($o['status'] === 'approved' ? 'info' : ($o['status'] === 'received' ? 'success' : 'danger')) ?>"><?= esc($o['status']) ?></span>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="card border-0 shadow-sm">
          <div class="card-header border-0 bg-transparent py-3"><h6 class="fw-800 mb-0">Pagos recientes</h6></div>
          <div class="card-body pt-0">
            <?php if (empty($payments)): ?><p class="text-muted-2 small mb-0">Sin pagos.</p><?php endif; ?>
            <?php foreach ($payments as $pay): ?>
              <div class="d-flex justify-content-between align-items-center py-1">
                <span class="small"><?= esc($pay['method_name'] ?? '—') ?><?= ! empty($pay['invoice_number']) ? ' · ' . esc($pay['invoice_number']) : '' ?></span>
                <b class="text-success"><?= money($pay['amount']) ?></b>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Modal registrar pago -->
<div class="modal fade" id="modalPagar" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <?= form_open(base_url('proveedores/pagar')) ?>
        <?= csrf_field() ?>
        <input type="hidden" name="supplier_id" value="<?= (int) $p['id'] ?>">
        <div class="modal-header"><h5 class="modal-title">Pago a <?= esc($p['company_name']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Método de pago</label>
            <select name="payment_method_id" class="form-select" required>
              <?php
                $pm = new \App\Models\PaymentMethodModel();
                foreach ($pm->activeList() as $m):
                  if ($m['is_credit'] == 1) { continue; }
              ?>
                <option value="<?= (int) $m['id'] ?>"><?= esc($m['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Monto *</label>
            <input type="text" inputmode="decimal" name="amount" data-miles class="form-control" value="<?= $bal == (int) $bal ? (int) $bal : $bal ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Referencia</label>
            <input type="text" name="reference" class="form-control">
          </div>
          <div>
            <label class="form-label">Nota</label>
            <input type="text" name="note" class="form-control">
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
<?= $this->endSection() ?>