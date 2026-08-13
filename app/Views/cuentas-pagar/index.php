<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle"><?= esc($subtitle) ?></p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= base_url('proveedores') ?>" class="btn btn-light border">Proveedores</a>
    <?php if (user_can('suppliers.create')): ?>
      <a href="<?= base_url('proveedores/crear') ?>" class="btn btn-outline-primary">+ Nuevo proveedor</a>
    <?php endif; ?>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-md-6">
    <div class="card border-0 shadow-sm"><div class="card-body">
      <div class="text-muted-2 small">Total por pagar</div>
      <div class="fs-4 fw-800 text-danger"><?= money($total) ?></div>
    </div></div>
  </div>
  <div class="col-md-6">
    <div class="card border-0 shadow-sm"><div class="card-body">
      <div class="text-muted-2 small">Proveedores con deuda</div>
      <div class="fs-4 fw-800"><?= (int) $count ?></div>
    </div></div>
  </div>
</div>

<div class="card border-0 shadow-sm mb-3">
  <div class="card-body py-3">
    <?= form_open(base_url('cuentas-pagar'), ['method' => 'get', 'data-ajax-search' => '1']) ?>
      <div class="row g-2 align-items-end">
        <div class="col-md-4">
          <label class="form-label mb-1">Buscar</label>
          <input type="text" name="q" class="form-control" placeholder="Proveedor o documento…" value="<?= esc($q) ?>">
        </div>
        <div class="col-md-2">
          <button class="btn btn-primary w-100" type="submit">Filtrar</button>
        </div>
      </div>
    <?= form_close() ?>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body" data-ajax-results>
    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr><th>Proveedor</th><th>Documento</th><th>Teléfono</th><th class="text-end">Saldo</th><th></th></tr>
        </thead>
        <tbody>
          <?php if (empty($acreedores)): ?>
            <tr><td colspan="5" class="text-center text-muted-2 py-4">Sin cuentas por pagar pendientes.</td></tr>
          <?php endif; ?>
          <?php foreach ($acreedores as $s): ?>
            <tr>
              <td class="fw-700"><?= esc($s['company_name']) ?></td>
              <td class="small text-muted-2"><?= esc($s['document_type']) ?> <?= esc($s['document_number'] ?? '—') ?></td>
              <td class="small text-muted-2"><?= esc($s['phone'] ?? '—') ?></td>
              <td class="text-end fw-700 text-danger"><?= money($s['balance']) ?></td>
              <td class="text-end">
                <a href="<?= base_url('cuentas-pagar/' . (int) $s['id']) ?>" class="btn btn-sm btn-outline-primary">Ver cuenta</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if (! empty($pager)): ?>
      <div class="d-flex justify-content-end"><?= $pager->links() ?></div>
    <?php endif; ?>
  </div>
</div>
<?= $this->endSection() ?>