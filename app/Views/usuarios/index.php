<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0">Usuarios</div>
    <p class="page-subtitle">Administra las cuentas de acceso al sistema.</p>
  </div>
  <?php if (user_can('users.create')): ?>
    <a href="<?= base_url('usuarios/nuevo') ?>" class="btn btn-primary">+ Nuevo usuario</a>
  <?php endif; ?>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr>
            <th>Usuario</th>
            <th>Nombre</th>
            <th>Email</th>
            <th>Rol</th>
            <th>Estado</th>
            <th>Último acceso</th>
            <th class="text-end">Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($usuarios as $u): ?>
            <tr>
              <td><b><?= esc($u['username']) ?></b></td>
              <td><?= esc($u['name']) ?></td>
              <td><?= esc($u['email']) ?></td>
              <td><span class="badge bg-primary-subtle text-primary"><?= esc($u['role_name'] ?? 'Sin rol') ?></span></td>
              <td>
                <?php if ((int) $u['is_active']): ?>
                  <span class="badge bg-success">Activo</span>
                <?php else: ?>
                  <span class="badge bg-secondary">Inactivo</span>
                <?php endif; ?>
              </td>
              <td class="text-muted-2"><?= $u['last_login_at'] ? esc(date('d/m/Y H:i', strtotime($u['last_login_at']))) : '—' ?></td>
              <td class="text-end">
                <?php if (user_can('users.edit')): ?>
                  <a href="<?= base_url('usuarios/editar/' . $u['id']) ?>" class="btn btn-sm btn-light border">Editar</a>
                <?php endif; ?>
                <?php if (user_can('users.delete') && (int) $u['id'] !== (int) ($user['id'] ?? 0)): ?>
                  <form method="post" action="<?= base_url('usuarios/eliminar/' . $u['id']) ?>" class="d-inline"
                        onsubmit="return confirm('¿Eliminar este usuario?');">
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