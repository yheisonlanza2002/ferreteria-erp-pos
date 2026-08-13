<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0">Roles y permisos</div>
    <p class="page-subtitle">Define qué puede hacer cada rol dentro del sistema.</p>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr>
            <th>Rol</th>
            <th>Descripción</th>
            <th class="text-center">Permisos</th>
            <th class="text-center">Sistema</th>
            <th class="text-end">Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($roles as $r): ?>
            <tr>
              <td><b><?= esc($r['name']) ?></b></td>
              <td><?= esc($r['description']) ?></td>
              <td class="text-center"><span class="badge bg-primary-subtle text-primary"><?= (int) $r['count_perms'] ?></span></td>
              <td class="text-center"><?= $r['is_system'] ? '<span class="badge bg-secondary">Sistema</span>' : '<span class="badge bg-light text-dark">Normal</span>' ?></td>
              <td class="text-end">
                <?php if (user_can('roles.assign')): ?>
                  <a href="<?= base_url('roles/permisos/' . $r['id']) ?>" class="btn btn-sm btn-primary">Administrar permisos</a>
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