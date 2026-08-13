<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle"><?= esc($subtitle) ?></p>
  </div>
  <?php if (user_can('customers.create')): ?>
    <a href="<?= base_url('clientes/crear') ?>" class="btn btn-primary">+ Nuevo cliente</a>
  <?php endif; ?>
</div>

<div class="card border-0 shadow-sm mb-3">
  <div class="card-body py-3">
    <?= form_open(base_url('clientes'), ['method' => 'get', 'data-ajax-search' => '1']) ?>
      <div class="row g-2 align-items-end">
        <div class="col-md-4">
          <label class="form-label mb-1">Buscar</label>
          <input type="text" name="q" class="form-control" placeholder="Nombre, documento o teléfono…" value="<?= esc($q) ?>">
        </div>
        <div class="col-md-2">
          <button class="btn btn-primary w-100" type="submit">Buscar</button>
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
          <tr><th>Cliente</th><th>Documento</th><th>Teléfono</th><th class="text-end">Crédito</th><th class="text-end">Saldo</th><th>Estado</th><th></th></tr>
        </thead>
        <tbody>
          <?php if (empty($clientes)): ?>
            <tr><td colspan="7" class="text-center text-muted-2 py-4">No hay clientes.</td></tr>
          <?php endif; ?>
          <?php foreach ($clientes as $c): ?>
            <tr>
              <td class="fw-700"><?= esc($c['name']) ?></td>
              <td class="small text-muted-2"><?= esc($c['document_type']) ?> <?= esc($c['document_number'] ?? '—') ?></td>
              <td class="small"><?= esc($c['phone'] ?? '—') ?></td>
              <td class="text-end"><?= money($c['credit_limit']) ?></td>
              <td class="text-end fw-700 <?= (float) $c['balance'] > 0 ? 'text-danger' : '' ?>"><?= money($c['balance']) ?></td>
              <td>
                <?php if ((int) $c['is_credit'] === 1): ?><span class="badge bg-info text-dark">Crédito</span><?php endif; ?>
                <span class="badge <?= (int) $c['is_active'] === 1 ? 'bg-success' : 'bg-secondary' ?>"><?= (int) $c['is_active'] === 1 ? 'Activo' : 'Inactivo' ?></span>
              </td>
              <td class="text-end">
                <?php if (user_can('customers.edit')): ?>
                  <a href="<?= base_url('clientes/editar/' . $c['id']) ?>" class="btn btn-sm btn-outline-primary">Editar</a>
                <?php endif; ?>
                <?php if (user_can('customers.delete')): ?>
                  <form method="post" action="<?= base_url('clientes/eliminar/' . $c['id']) ?>" class="d-inline"
                        onsubmit="return confirm('¿Eliminar este cliente?');">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-outline-danger">Eliminar</button>
                  </form>
                <?php endif; ?>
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