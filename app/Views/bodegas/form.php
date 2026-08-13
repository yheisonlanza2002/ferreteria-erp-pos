<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $isEdit = ! empty($bodega['id']); ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= $isEdit ? 'Editar bodega' : 'Nueva bodega' ?></div>
    <p class="page-subtitle">Datos del lugar de almacenamiento.</p>
  </div>
  <a href="<?= base_url('bodegas') ?>" class="btn btn-light border">Volver</a>
</div>

<div class="card border-0 shadow-sm" style="max-width:680px">
  <div class="card-body p-4">
    <?php if (! empty($errors)): ?>
      <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <?= form_open($isEdit ? base_url('bodegas/actualizar/' . $bodega['id']) : base_url('bodegas/guardar')) ?>
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label">Nombre *</label>
        <input type="text" name="name" class="form-control" value="<?= esc(old('name', $bodega['name'] ?? '')) ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Código *</label>
        <input type="text" name="code" class="form-control" value="<?= esc(old('code', $bodega['code'] ?? '')) ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Dirección</label>
        <input type="text" name="address" class="form-control" value="<?= esc(old('address', $bodega['address'] ?? '')) ?>">
      </div>
      <div class="mb-3">
        <label class="form-label">Teléfono</label>
        <input type="text" name="phone" class="form-control" value="<?= esc(old('phone', $bodega['phone'] ?? '')) ?>">
      </div>
      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <div class="form-check">
            <input class="form-check-input" type="radio" name="is_main" value="1" id="is_main1"
                   <?= ! empty($bodega['is_main']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="is_main1">Bodega principal</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="radio" name="is_main" value="0" id="is_main0"
                   <?= empty($bodega['is_main']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="is_main0">Bodega secundaria</label>
          </div>
        </div>
        <div class="col-md-6 form-check form-switch">
          <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active"
                 <?= ! $isEdit || (int) $bodega['is_active'] === 1 ? 'checked' : '' ?>>
          <label class="form-check-label" for="is_active">Activa</label>
        </div>
      </div>
      <div class="mb-3">
        <label class="form-label">Notas</label>
        <textarea name="notes" class="form-control" rows="2"><?= esc(old('notes', $bodega['notes'] ?? '')) ?></textarea>
      </div>
      <button type="submit" class="btn btn-primary px-4">Guardar bodega</button>
    <?= form_close() ?>
  </div>
</div>
<?= $this->endSection() ?>