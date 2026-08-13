<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0">Bodegas</div>
    <p class="page-subtitle">Lugares físicos donde se almacena el inventario.</p>
  </div>
  <?php if (user_can('warehouses.create')): ?>
    <a href="<?= base_url('bodegas/crear') ?>" class="btn btn-primary">+ Nueva bodega</a>
  <?php endif; ?>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr><th>Código</th><th>Bodega</th><th>Dirección</th><th>Teléfono</th><th class="text-end">Existencias</th><th>Principal</th><th>Estado</th><th class="text-end">Acciones</th></tr>
        </thead>
        <tbody>
          <?php foreach ($bodegas as $b): ?>
            <tr>
              <td><span class="badge bg-light text-dark border"><?= esc($b['code']) ?></span></td>
              <td><b><?= esc($b['name']) ?></b></td>
              <td class="text-muted-2"><?= esc($b['address'] ?? '—') ?></td>
              <td class="text-muted-2"><?= esc($b['phone'] ?? '—') ?></td>
              <td class="text-end"><?= number_format((float) $b['total_units'], 2) ?> ud.</td>
              <td>
                <?php if ((int) $b['is_main']): ?><span class="badge bg-primary">Principal</span>
                <?php else: ?><span class="badge bg-light text-dark border">No</span><?php endif; ?>
              </td>
              <td>
                <?php if ((int) $b['is_active']): ?><span class="badge bg-success">Activa</span>
                <?php else: ?><span class="badge bg-secondary">Inactiva</span><?php endif; ?>
              </td>
              <td class="text-end">
                <?php if (user_can('warehouses.edit')): ?>
                  <a href="<?= base_url('bodegas/editar/' . $b['id']) ?>" class="btn btn-sm btn-light border">Editar</a>
                <?php endif; ?>
                <?php if (user_can('warehouses.delete')): ?>
                  <form method="post" action="<?= base_url('bodegas/eliminar/' . $b['id']) ?>" class="d-inline"
                        onsubmit="return confirm('¿Eliminar esta bodega?');">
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
  </div>
</div>
<?= $this->endSection() ?>