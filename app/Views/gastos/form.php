<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $isEdit = ! empty($gasto['id']); ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= $isEdit ? 'Editar gasto' : 'Nuevo gasto' ?></div>
    <p class="page-subtitle">Registra un egreso operativo que<br>autoafectará tu caja abierta.</p>
  </div>
  <a href="<?= base_url('gastos') ?>" class="btn btn-light border">Volver</a>
</div>

<?php if ($open === null): ?>
  <div class="alert alert-warning border">No tienes caja abierta: el gasto se guardará sin modificar el efectivo.</div>
<?php elseif ($isEdit): ?>
  <div class="alert alert-success border">Se actualizará el egreso ya registrado en tu caja #<?= (int) $open['id'] ?>.</div>
<?php else: ?>
  <div class="alert alert-success border">Se aplicará automáticamente como egreso en tu caja #<?= (int) $open['id'] ?>.</div>
<?php endif; ?>

<div class="card border-0 shadow-sm" style="max-width:640px">
  <div class="card-body p-4">
    <?php if (! empty($errors)): ?>
      <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <?= form_open($isEdit ? base_url('gastos/actualizar/' . (int) $gasto['id']) : base_url('gastos/guardar')) ?>
      <div class="mb-3">
        <label class="form-label">Categoría *</label>
        <select name="category_id" class="form-select" required>
          <option value="">— Selecciona —</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= (int) ($gasto['category_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="row g-3">
        <div class="col-md-8 mb-3">
          <label class="form-label">Concepto *</label>
          <input type="text" name="description" class="form-control" value="<?= esc(old('description', $gasto['description'] ?? '')) ?>" placeholder="Ej: Recibo de luz de julio" required>
        </div>
        <div class="col-md-4 mb-3">
          <label class="form-label">Monto *</label>
          <input type="text" inputmode="decimal" name="amount" data-miles class="form-control" value="<?= esc(old('amount', $gasto['amount'] ?? '')) ?>" required>
        </div>
      </div>
      <div class="row g-3">
        <div class="col-md-6 mb-3">
          <label class="form-label">Fecha *</label>
          <input type="date" name="expense_date" class="form-control" value="<?= esc(old('expense_date', $gasto['expense_date'] ?? date('Y-m-d'))) ?>" required>
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label">Proveedor</label>
          <select name="supplier_id" class="form-select">
            <option value="">— Sin proveedor —</option>
            <?php foreach ($suppliers as $s): ?>
              <option value="<?= (int) $s['id'] ?>" <?= (int) ($gasto['supplier_id'] ?? 0) === (int) $s['id'] ? 'selected' : '' ?>><?= esc($s['company_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="mb-3">
        <label class="form-label">Nota</label>
        <textarea name="note" class="form-control" rows="2"><?= esc(old('note', $gasto['note'] ?? '')) ?></textarea>
      </div>
      <button type="submit" class="btn btn-primary px-4"><?= $isEdit ? 'Guardar cambios' : 'Registrar gasto' ?></button>
    <?= form_close() ?>
  </div>
</div>
<?= $this->endSection() ?>