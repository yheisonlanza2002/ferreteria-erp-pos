<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle"><?= esc($subtitle) ?></p>
  </div>
  <?php if (user_can('suppliers.create')): ?>
    <a href="<?= base_url('proveedores/crear') ?>" class="btn btn-primary">+ Nuevo proveedor</a>
  <?php endif; ?>
</div>

<div class="card border-0 shadow-sm mb-3">
  <div class="card-body py-3">
    <?= form_open(base_url('proveedores'), ['method' => 'get', 'data-ajax-search' => '1']) ?>
      <div class="row g-2 align-items-end">
        <div class="col-md-4">
          <label class="form-label mb-1">Buscar</label>
          <input type="text" name="q" class="form-control" placeholder="Empresa, contacto o documento…" value="<?= esc($q) ?>">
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
          <tr><th>Proveedor</th><th>Contacto</th><th>Teléfono</th><th class="text-end">Cta. por pagar</th><th>Estado</th><th></th></tr>
        </thead>
        <tbody>
          <?php if (empty($proveedores)): ?>
            <tr><td colspan="6" class="text-center text-muted-2 py-4">No hay proveedores.</td></tr>
          <?php endif; ?>
          <?php foreach ($proveedores as $p): ?>
            <tr>
              <td>
                <a href="<?= base_url('proveedores/' . $p['id']) ?>" class="fw-700 text-decoration-none"><?= esc($p['company_name']) ?></a>
                <div class="small text-muted-2"><?= esc($p['document_type']) ?> <?= esc($p['document_number'] ?? '—') ?></div>
              </td>
              <td class="small"><?= esc($p['contact_name'] ?? '—') ?></td>
              <td class="small"><?= esc($p['phone'] ?? '—') ?></td>
              <td class="text-end fw-700 <?= (float) $p['balance'] > 0 ? 'text-danger' : 'text-success' ?>"><?= money($p['balance']) ?></td>
              <td>
                <span class="badge <?= (int) $p['is_active'] === 1 ? 'bg-success' : 'bg-secondary' ?>"><?= (int) $p['is_active'] === 1 ? 'Activo' : 'Inactivo' ?></span>
              </td>
              <td class="text-end">
                <?php if (user_can('suppliers.edit')): ?>
                  <a href="<?= base_url('proveedores/editar/' . $p['id']) ?>" class="btn btn-sm btn-outline-primary">Editar</a>
                <?php endif; ?>
                <?php if (user_can('suppliers.delete')): ?>
                  <form method="post" action="<?= base_url('proveedores/eliminar/' . $p['id']) ?>" class="d-inline"
                        onsubmit="return confirm('¿Eliminar este proveedor?');">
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