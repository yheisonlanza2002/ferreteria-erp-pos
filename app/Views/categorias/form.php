<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $isEdit = ! empty($categoria['id']); ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= $isEdit ? 'Editar categoría' : 'Nueva categoría' ?></div>
    <p class="page-subtitle">Registra la familia a la que pertenece el producto.</p>
  </div>
  <a href="<?= base_url('categorias') ?>" class="btn btn-light border">Volver</a>
</div>

<div class="card border-0 shadow-sm" style="max-width:640px">
  <div class="card-body p-4">
    <?php if (! empty($errors)): ?>
      <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <?= form_open($isEdit ? base_url('categorias/actualizar/' . $categoria['id']) : base_url('categorias/guardar')) ?>
      <div class="mb-3">
        <label class="form-label">Nombre *</label>
        <input type="text" name="name" class="form-control" value="<?= esc(old('name', $categoria['name'] ?? '')) ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Categoría padre</label>
        <select name="parent_id" class="form-select">
          <option value="">Sin padre (raíz)</option>
          <?php foreach ($categorias as $c): ?>
            <?php if ($isEdit && (int) $c['id'] === (int) $categoria['id']) continue; ?>
            <option value="<?= $c['id'] ?>" <?= (int) ($categoria['parent_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label">Descripción</label>
        <textarea name="description" class="form-control" rows="2"><?= esc($categoria['description'] ?? '') ?></textarea>
      </div>
      <div class="mb-3 form-check form-switch">
        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" checked
               <?= isset($categoria['is_active']) && (int) $categoria['is_active'] === 0 ? '' : 'checked' ?>>
        <label class="form-check-label" for="is_active">Categoría activa</label>
      </div>
      <button type="submit" class="btn btn-primary px-4">Guardar</button>
    <?= form_close() ?>
  </div>
</div>
<?= $this->endSection() ?>