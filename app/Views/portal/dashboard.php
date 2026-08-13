<?= $this->extend('layouts/portal') ?>

<?= $this->section('content') ?>
<header class="ui-portal-top">
  <div class="container-xl d-flex align-items-center justify-content-between gap-3 py-3">
    <div class="d-flex align-items-center gap-3">
      <span class="ui-portal-brand">
        <img src="<?= base_url('assets/images/logo.png') ?>" alt="<?= esc($empresa['name'] ?? 'Ferretería') ?>">
      </span>
      <div>
        <div class="fw-bold ui-portal-empresa"><?= esc($empresa['name'] ?? 'Ferretería') ?></div>
        <div class="small ui-portal-empresa-sub">Portal de clientes</div>
      </div>
    </div>
    <div class="d-flex align-items-center gap-2">
      <span class="small ui-portal-user d-none d-sm-inline"><?= esc($cliente['name']) ?></span>
      <?= form_open('portal/salir', ['class' => 'm-0']) ?>
        <button type="submit" class="btn btn-sm btn-outline-secondary">Salir</button>
      <?= form_close() ?>
    </div>
  </div>
</header>

<main class="container-xl py-4 ui-portal-body">

  <div class="mb-4">
    <h1 class="h3 mb-1 ui-portal-hello">Hola, <?= esc($cliente['name']) ?></h1>
    <p class="ui-portal-lead mb-0">Estado de tu cuenta, tus deudas y facturas al día.</p>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
      <div class="ui-portal-stat h-100">
        <div class="ui-portal-stat__label">Deuda total</div>
        <div class="ui-portal-stat__value text-danger"><?= money((float) $cliente['balance']) ?></div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="ui-portal-stat h-100">
        <div class="ui-portal-stat__label">Límite de crédito</div>
        <div class="ui-portal-stat__value"><?= money((float) ($account['credit_limit'] ?? 0)) ?></div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="ui-portal-stat h-100">
        <div class="ui-portal-stat__label">Facturas pendientes</div>
        <div class="ui-portal-stat__value text-warning"><?= count($pending) ?></div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="ui-portal-stat h-100">
        <div class="ui-portal-stat__label">Abonos registrados</div>
        <div class="ui-portal-stat__value text-success"><?= count($payments) ?></div>
      </div>
    </div>
  </div>

  <h2 class="h5 mb-3 ui-portal-section">Facturas pendientes</h2>
  <?php if (empty($pending)): ?>
    <div class="alert alert-success ui-portal-ok">¡No tienes deudas pendientes!</div>
  <?php else: ?>
    <?php foreach ($pending as $sale): ?>
      <div class="ui-portal-invoice card mb-3">
        <div class="card-body">
          <div class="d-flex flex-wrap justify-content-between gap-2">
            <div>
              <strong>Factura <?= esc($sale['invoice_number']) ?></strong>
              <span class="text-muted small ms-2"><?= date('d/m/Y', strtotime($sale['created_at'])) ?></span>
            </div>
            <div class="text-end">
              <span class="text-muted small d-block">Pendiente</span>
              <span class="fw-bold text-danger"><?= money($sale['pendiente']) ?></span>
            </div>
          </div>
          <div class="row small text-muted mt-3">
            <div class="col-4">Total: <b class="text-body"><?= money((float) $sale['total']) ?></b></div>
            <div class="col-4">Abonado: <b class="text-success"><?= money($sale['pagado']) ?></b></div>
            <div class="col-4">
              Estado:
              <b class="text-body"><?= $sale['payment_status'] === 'paid' ? 'Pagada' : ($sale['payment_status'] === 'credit' ? 'Crédito' : 'Parcial') ?></b>
            </div>
          </div>
          <?php if (! empty($sale['items'])): ?>
            <details class="mt-3">
              <summary class="small ui-portal-link">Ver productos de esta factura (<?= count($sale['items']) ?>)</summary>
              <div class="table-responsive mt-2">
                <table class="table table-sm mb-0">
                  <thead>
                    <tr><th>Producto</th><th class="text-end">Cant.</th><th class="text-end">P. unitario</th><th class="text-end">Subtotal</th></tr>
                  </thead>
                  <tbody>
                    <?php foreach ($sale['items'] as $item): ?>
                      <tr>
                        <td><?= esc($item['product_name']) ?></td>
                        <td class="text-end"><?= rtrim(rtrim(number_format((float) $item['quantity'], 4, '.', ''), '0'), '.') ?></td>
                        <td class="text-end"><?= money((float) $item['unit_price'], 2) ?></td>
                        <td class="text-end"><?= money((float) $item['subtotal'], 2) ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </details>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <h2 class="h5 mt-4 mb-3 ui-portal-section">Historial de abonos</h2>
  <?php if (empty($payments)): ?>
    <div class="alert alert-light ui-portal-ok">Aún no tienes abonos registrados.</div>
  <?php else: ?>
    <div class="card ui-portal-table">
      <div class="table-responsive">
        <table class="table mb-0">
          <thead>
            <tr><th>Fecha</th><th>Referencia</th><th>Método</th><th class="text-end">Monto</th></tr>
          </thead>
          <tbody>
            <?php foreach ($payments as $p): ?>
              <tr>
                <td><?= date('d/m/Y H:i', strtotime($p['created_at'])) ?></td>
                <td><?= esc($p['reference'] ?: '—') ?></td>
                <td><?= esc($p['method_name'] ?? '—') ?></td>
                <td class="text-end fw-bold text-success"><?= money((float) $p['amount'], 2) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>

  <p class="ui-portal-foot">¿Dudas sobre tu cuenta? Contáctanos al <?= esc($empresa['phone'] ?? 'establecimiento') ?>.</p>
</main>
<?= $this->endSection() ?>