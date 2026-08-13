<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0">Categorías</div>
    <p class="page-subtitle">Clasifica tus productos por familias o subgrupos.</p>
  </div>
  <?php if (user_can('categories.create')): ?>
    <a href="<?= base_url('categorias/nuevo') ?>" class="btn btn-primary">+ Nueva categoría</a>
  <?php endif; ?>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr>
            <th>Categoría</th>
            <th>Depende de</th>
            <th>Descripción</th>
            <th>Estado</th>
            <th class="text-end">Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($categorias as $c): ?>
            <tr>
              <td><b><?= esc($c['name']) ?></b></td>
              <td><?= esc($c['padre'] ?? '—') ?></td>
              <td class="text-muted-2"><?= esc($c['description'] ?? '—') ?></td>
              <td>
                <?php if ((int) $c['is_active']): ?><span class="badge bg-success">Activa</span>
                <?php else: ?><span class="badge bg-secondary">Inactiva</span><?php endif; ?>
              </td>
              <td class="text-end">
                <?php if (user_can('categories.edit')): ?>
                  <a href="<?= base_url('categorias/editar/' . $c['id']) ?>" class="btn btn-sm btn-light border">Editar</a>
                <?php endif; ?>
                <?php if (user_can('categories.delete')): ?>
                  <form method="post" action="<?= base_url('categorias/eliminar/' . $c['id']) ?>" class="d-inline"
                        onsubmit="return confirm('¿Eliminar esta categoría?');">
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