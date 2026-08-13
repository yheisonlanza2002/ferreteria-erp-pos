<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php
    $usuarioId = $usuario['id'] ?? null;
    $isEdit    = $usuarioId !== null;
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= $isEdit ? 'Editar usuario' : 'Nuevo usuario' ?></div>
    <p class="page-subtitle"><?= $isEdit ? 'Modifica los datos de acceso.' : 'Crea una nueva cuenta de acceso.' ?></p>
  </div>
  <a href="<?= base_url('usuarios') ?>" class="btn btn-light border">Volver</a>
</div>

<div class="card border-0 shadow-sm" style="max-width:760px">
  <div class="card-body p-4">
    <?php if (! empty($errors)): ?>
      <div class="alert alert-danger">
        <ul class="mb-0">
          <?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <?= form_open($isEdit ? base_url('usuarios/actualizar/' . $usuarioId) : base_url('usuarios/guardar')) ?>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Nombre completo *</label>
          <input type="text" name="name" class="form-control" value="<?= esc(old('name', $usuario['name'] ?? '')) ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Rol *</label>
          <select name="role_id" class="form-select" required>
            <option value="">Seleccionar</option>
            <?php foreach ($roles as $r): ?>
              <option value="<?= $r['id'] ?>" <?= (int) ($usuario['role_id'] ?? 0) === (int) $r['id'] ? 'selected' : '' ?>><?= esc($r['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Usuario *</label>
          <input type="text" name="username" class="form-control" value="<?= esc(old('username', $usuario['username'] ?? '')) ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Email *</label>
          <input type="email" name="email" class="form-control" value="<?= esc(old('email', $usuario['email'] ?? '')) ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Teléfono</label>
          <input type="text" name="phone" class="form-control" value="<?= esc(old('phone', $usuario['phone'] ?? '')) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label"><?= $isEdit ? 'Nueva contraseña (dejar vacío para no cambiar)' : 'Contraseña *' ?></label>
          <input type="password" name="password" class="form-control" <?= $isEdit ? '' : 'required' ?> minlength="6">
        </div>
        <div class="col-12">
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1"
                   <?= isset($usuario['is_active']) && $usuario['is_active'] ? 'checked' : 'checked' ?>>
            <label class="form-check-label" for="is_active">Cuenta activa</label>
          </div>
        </div>
        <div class="col-12">
          <button type="submit" class="btn btn-primary px-4">Guardar</button>
        </div>
      </div>
    <?= form_close() ?>
  </div>
</div>
<?= $this->endSection() ?>