<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $c = $cliente; $bal = (float) $c['balance']; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle"><?= esc($subtitle) ?></p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= base_url('cuentas-cobrar') ?>" class="btn btn-light border">Volver</a>
    <?php if (user_can('customers.pay') && $bal > 0): ?>
      <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalAbonar">Registrar abono</button>
    <?php endif; ?>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <div class="fw-800 fs-5"><?= esc($c['name']) ?></div>
        <div class="small text-muted-2 mb-2"><?= esc($c['document_type']) ?> <?= esc($c['document_number'] ?? '—') ?></div>
        <?php if (! empty($c['phone'])): ?><div class="small"><b>Tel:</b> <?= esc($c['phone']) ?></div><?php endif; ?>
        <?php if (! empty($c['email'])): ?><div class="small"><b>Email:</b> <?= esc($c['email']) ?></div><?php endif; ?>
        <?php if (! empty($c['address'])): ?><div class="small"><b>Dir:</b> <?= esc($c['address']) ?></div><?php endif; ?>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <h6 class="mb-3">Cuenta por cobrar</h6>
        <div class="d-flex justify-content-between mb-1"><span class="text-muted-2">Saldo actual</span><b class="<?= $bal > 0 ? 'text-danger' : 'text-success' ?>"><?= money($bal, 2) ?></b></div>
        <div class="d-flex justify-content-between mb-1"><span class="text-muted-2">Cupo de crédito</span><b><?= money($c['credit_limit']) ?></b></div>
        <div class="d-flex justify-content-between"><span class="text-muted-2">Disponible</span><b><?= money(max(0, (float) $c['credit_limit'] - $bal)) ?></b></div>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-header border-0 bg-transparent py-3"><h6 class="fw-800 mb-0">Ventas</h6></div>
      <div class="card-body pt-0">
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead><tr><th>Factura</th><th>Fecha</th><th class="text-end">Total</th><th>Pago</th></tr></thead>
            <tbody>
              <?php if (empty($sales)): ?><tr><td colspan="4" class="text-center text-muted-2 py-4">Sin ventas.</td></tr><?php endif; ?>
              <?php foreach ($sales as $s): ?>
                <tr>
                  <td><a class="fw-700" href="<?= base_url('ventas/' . (int) $s['id']) ?>"><?= esc($s['invoice_number']) ?></a></td>
                  <td class="small text-muted-2"><?= date('d/m/Y', strtotime($s['created_at'] ?? 'now')) ?></td>
                  <td class="text-end fw-700"><?= money($s['total']) ?></td>
                  <td><span class="badge bg-<?= $s['payment_status'] === 'paid' ? 'success' : ($s['payment_status'] === 'partial' ? 'warning text-dark' : 'info text-dark') ?>"><?= esc($s['payment_status']) ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-header border-0 bg-transparent py-3"><h6 class="fw-800 mb-0">Abonos</h6></div>
      <div class="card-body pt-0">
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead><tr><th>Fecha</th><th>Método</th><th>Referencia</th><th>Usuario</th><th class="text-end">Monto</th></tr></thead>
            <tbody>
              <?php if (empty($payments)): ?><tr><td colspan="5" class="text-center text-muted-2 py-4">Sin abonos.</td></tr><?php endif; ?>
              <?php foreach ($payments as $p): ?>
                <tr>
                  <td class="small text-muted-2"><?= date('d/m/Y H:i', strtotime($p['created_at'])) ?></td>
                  <td><?= esc($p['method_name'] ?? '—') ?></td>
                  <td class="small text-muted-2"><?= esc($p['reference'] ?? '—') ?></td>
                  <td class="small text-muted-2"><?= esc($p['usuario'] ?? '') ?></td>
                  <td class="text-end fw-700 text-success"><?= money($p['amount'], 2) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Modal abono -->
<div class="modal fade" id="modalAbonar" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <?= form_open(base_url('cuentas-cobrar/abonar')) ?>
        <?= csrf_field() ?>
        <input type="hidden" name="customer_id" value="<?= (int) $c['id'] ?>">
        <div class="modal-header"><h5 class="modal-title">Abono de <?= esc($c['name']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <p class="text-muted-2 small">Saldo pendiente: <b class="text-danger"><?= money($bal, 2) ?></b></p>
          <div class="mb-3">
            <label class="form-label">Método de pago</label>
            <select name="payment_method_id" class="form-select" required>
              <?php foreach ($methods as $m): if ($m['is_credit'] == 1) { continue; } ?>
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
          <button type="submit" class="btn btn-primary">Registrar abono</button>
        </div>
      <?= form_close() ?>
    </div>
  </div>
</div>
<?= $this->endSection() ?>