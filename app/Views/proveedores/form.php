<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $isEdit = ! empty($proveedor['id']); ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle">Datos del proveedor.</p>
  </div>
  <a href="<?= base_url('proveedores') ?>" class="btn btn-light border">Volver</a>
</div>

<div class="card border-0 shadow-sm" style="max-width:720px">
  <div class="card-body p-4">
    <?php if (! empty($errors)): ?>
      <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <?= form_open($isEdit ? base_url('proveedores/actualizar/' . $proveedor['id']) : base_url('proveedores/guardar')) ?>
      <?= csrf_field() ?>

      <div class="row g-3 mb-3">
        <div class="col-md-4">
          <label class="form-label">Tipo de documento</label>
          <select name="document_type" class="form-select">
            <?php foreach (['NIT' => 'NIT', 'CC' => 'C.C.', 'CE' => 'C.E.', 'OTRO' => 'Otro'] as $k => $lbl): ?>
              <option value="<?= $k ?>" <?= old('document_type', $proveedor['document_type'] ?? 'NIT') === $k ? 'selected' : '' ?>><?= $lbl ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-8">
          <label class="form-label">Nº documento</label>
          <input type="text" name="document_number" class="form-control" value="<?= esc(old('document_number', $proveedor['document_number'] ?? '')) ?>">
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label">Empresa *</label>
        <input type="text" name="company_name" class="form-control" value="<?= esc(old('company_name', $proveedor['company_name'] ?? '')) ?>" required>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <label class="form-label">Contacto</label>
          <input type="text" name="contact_name" class="form-control" value="<?= esc(old('contact_name', $proveedor['contact_name'] ?? '')) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Teléfono</label>
          <input type="text" name="phone" class="form-control" value="<?= esc(old('phone', $proveedor['phone'] ?? '')) ?>">
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" value="<?= esc(old('email', $proveedor['email'] ?? '')) ?>">
      </div>

      <div class="row g-3 mb-3">
        <div class="col-md-8">
          <label class="form-label">Dirección</label>
          <input type="text" name="address" class="form-control" value="<?= esc(old('address', $proveedor['address'] ?? '')) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Ciudad</label>
          <input type="text" name="city" class="form-control" value="<?= esc(old('city', $proveedor['city'] ?? '')) ?>">
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label">Notas</label>
        <textarea name="notes" class="form-control" rows="2"><?= esc(old('notes', $proveedor['notes'] ?? '')) ?></textarea>
      </div>

      <button type="submit" class="btn btn-primary px-4"><?= $isEdit ? 'Actualizar proveedor' : 'Guardar proveedor' ?></button>
    <?= form_close() ?>
  </div>
</div>
<?= $this->endSection() ?>