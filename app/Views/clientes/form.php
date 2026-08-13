<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $isEdit = ! empty($cliente['id']); ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle">Datos del cliente.</p>
  </div>
  <a href="<?= base_url('clientes') ?>" class="btn btn-light border">Volver</a>
</div>

<div class="card border-0 shadow-sm" style="max-width:720px">
  <div class="card-body p-4">
    <?php if (! empty($errors)): ?>
      <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <?= form_open($isEdit ? base_url('clientes/actualizar/' . $cliente['id']) : base_url('clientes/guardar')) ?>
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label">Nombre *</label>
        <input type="text" name="name" class="form-control" value="<?= esc(old('name', $cliente['name'] ?? '')) ?>" required>
      </div>
      <div class="row g-3 mb-3">
        <div class="col-md-4">
          <label class="form-label">Tipo de documento</label>
          <select name="document_type" class="form-select">
            <?php foreach (['CC' => 'C.C.', 'NIT' => 'NIT', 'CE' => 'C.E.', 'PP' => 'Pasaporte', 'OTRO' => 'Otro'] as $k => $lbl): ?>
              <option value="<?= $k ?>" <?= old('document_type', $cliente['document_type'] ?? 'CC') === $k ? 'selected' : '' ?>><?= $lbl ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-8">
          <label class="form-label">Nº documento</label>
          <input type="text" name="document_number" class="form-control" value="<?= esc(old('document_number', $cliente['document_number'] ?? '')) ?>">
        </div>
      </div>
      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <label class="form-label">Teléfono</label>
          <input type="text" name="phone" class="form-control" value="<?= esc(old('phone', $cliente['phone'] ?? '')) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" value="<?= esc(old('email', $cliente['email'] ?? '')) ?>">
        </div>
      </div>
      <div class="mb-3">
        <label class="form-label">Dirección</label>
        <input type="text" name="address" class="form-control" value="<?= esc(old('address', $cliente['address'] ?? '')) ?>">
      </div>
      <div class="mb-3">
        <label class="form-label">Ciudad</label>
        <input type="text" name="city" class="form-control" value="<?= esc(old('city', $cliente['city'] ?? '')) ?>">
      </div>
      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_credit" value="1" id="is_credit"
                   <?= old('is_credit', $cliente['is_credit'] ?? 0) ? 'checked' : '' ?>>
            <label class="form-check-label" for="is_credit">Cliente con crédito</label>
          </div>
        </div>
        <div class="col-md-6">
          <label class="form-label">Cupo de crédito</label>
          <input type="text" inputmode="decimal" name="credit_limit" data-miles class="form-control" value="<?= esc(old('credit_limit', $cliente['credit_limit'] ?? 0)) ?>">
        </div>
      </div>
      <div class="mb-3">
        <label class="form-label">Notas</label>
        <textarea name="notes" class="form-control" rows="2"><?= esc(old('notes', $cliente['notes'] ?? '')) ?></textarea>
      </div>
      <button type="submit" class="btn btn-primary px-4"><?= $isEdit ? 'Actualizar cliente' : 'Guardar cliente' ?></button>
    <?= form_close() ?>
  </div>
</div>
<?= $this->endSection() ?>