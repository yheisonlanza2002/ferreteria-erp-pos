<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $isEdit = ! empty($marca['id']); ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= $isEdit ? 'Editar marca' : 'Nueva marca' ?></div>
    <p class="page-subtitle">Registra la marca del producto.</p>
  </div>
  <a href="<?= base_url('marcas') ?>" class="btn btn-light border">Volver</a>
</div>

<div class="card border-0 shadow-sm" style="max-width:640px">
  <div class="card-body p-4">
    <?php if (! empty($errors)): ?>
      <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <?= form_open($isEdit ? base_url('marcas/actualizar/' . $marca['id']) : base_url('marcas/guardar')) ?>
      <div class="mb-3">
        <label class="form-label">Nombre *</label>
        <input type="text" name="name" class="form-control" value="<?= esc(old('name', $marca['name'] ?? '')) ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Descripción</label>
        <textarea name="description" class="form-control" rows="2"><?= esc($marca['description'] ?? '') ?></textarea>
      </div>
      <div class="mb-3 form-check form-switch">
        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active"
               <?= empty($marca) || (int) $marca['is_active'] === 1 ? 'checked' : '' ?>>
        <label class="form-check-label" for="is_active">Marca activa</label>
      </div>
      <button type="submit" class="btn btn-primary px-4">Guardar</button>
    <?= form_close() ?>
  </div>
</div>
<?= $this->endSection() ?>