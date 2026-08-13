<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0">Marcas</div>
    <p class="page-subtitle">Marcas de los productos.</p>
  </div>
  <?php if (user_can('brands.create')): ?>
    <a href="<?= base_url('marcas/nuevo') ?>" class="btn btn-primary">+ Nueva marca</a>
  <?php endif; ?>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr><th>Marca</th><th>Descripción</th><th>Estado</th><th class="text-end">Acciones</th></tr>
        </thead>
        <tbody>
          <?php foreach ($marcas as $m): ?>
            <tr>
              <td><b><?= esc($m['name']) ?></b></td>
              <td class="text-muted-2"><?= esc($m['description'] ?? '—') ?></td>
              <td>
                <?php if ((int) $m['is_active']): ?><span class="badge bg-success">Activa</span>
                <?php else: ?><span class="badge bg-secondary">Inactiva</span><?php endif; ?>
              </td>
              <td class="text-end">
                <?php if (user_can('brands.edit')): ?>
                  <a href="<?= base_url('marcas/editar/' . $m['id']) ?>" class="btn btn-sm btn-light border">Editar</a>
                <?php endif; ?>
                <?php if (user_can('brands.delete')): ?>
                  <form method="post" action="<?= base_url('marcas/eliminar/' . $m['id']) ?>" class="d-inline"
                        onsubmit="return confirm('¿Eliminar esta marca?');">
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