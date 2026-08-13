<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $isEdit = ! empty($impuesto['id']); ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= $isEdit ? 'Editar impuesto' : 'Nuevo impuesto' ?></div>
    <p class="page-subtitle">Define nombre y tarifa del impuesto.</p>
  </div>
  <a href="<?= base_url('impuestos') ?>" class="btn btn-light border">Volver</a>
</div>

<div class="card border-0 shadow-sm" style="max-width:640px">
  <div class="card-body p-4">
    <?php if (! empty($errors)): ?>
      <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <?= form_open($isEdit ? base_url('impuestos/actualizar/' . $impuesto['id']) : base_url('impuestos/guardar')) ?>
      <div class="mb-3">
        <label class="form-label">Nombre *</label>
        <input type="text" name="name" class="form-control" value="<?= esc(old('name', $impuesto['name'] ?? '')) ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Tarifa (%) *</label>
        <input type="number" name="rate" step="0.01" min="0" max="100" class="form-control"
               value="<?= esc(old('rate', $impuesto['rate'] ?? '')) ?>" required>
      </div>
      <div class="mb-3 form-check form-switch">
        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active"
               <?= empty($impuesto) || (int) $impuesto['is_active'] === 1 ? 'checked' : '' ?>>
        <label class="form-check-label" for="is_active">Impuesto activo</label>
      </div>
      <button type="submit" class="btn btn-primary px-4">Guardar</button>
    <?= form_close() ?>
  </div>
</div>
<?= $this->endSection() ?>