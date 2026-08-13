<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $isEdit = ! empty($unidad['id']); ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= $isEdit ? 'Editar unidad' : 'Nueva unidad' ?></div>
    <p class="page-subtitle">Si es derivada, define su equivalencia en la unidad base.</p>
  </div>
  <a href="<?= base_url('unidades') ?>" class="btn btn-light border">Volver</a>
</div>

<div class="card border-0 shadow-sm" style="max-width:640px">
  <div class="card-body p-4">
    <?php if (! empty($errors)): ?>
      <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <?= form_open($isEdit ? base_url('unidades/actualizar/' . $unidad['id']) : base_url('unidades/guardar')) ?>
      <div class="row g-3">
        <div class="col-md-7">
          <label class="form-label">Nombre *</label>
          <input type="text" name="name" class="form-control" value="<?= esc(old('name', $unidad['name'] ?? '')) ?>" required>
        </div>
        <div class="col-md-5">
          <label class="form-label">Abreviación *</label>
          <input type="text" name="abbreviation" class="form-control" value="<?= esc(old('abbreviation', $unidad['abbreviation'] ?? '')) ?>" maxlength="20" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Tipo *</label>
          <select name="type" class="form-select" required>
            <?php $types = ['unidad' => 'Unidad', 'longitud' => 'Longitud', 'masa' => 'Masa', 'volumen' => 'Volumen', 'area' => 'Área', 'empaque' => 'Empaque']; ?>
            <?php foreach ($types as $k => $v): ?>
              <option value="<?= $k ?>" <?= ($unidad['type'] ?? 'unidad') === $k ? 'selected' : '' ?>><?= $v ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6 d-flex align-items-end">
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_base" value="1" id="is_base"
                   onchange="toggleConversion()"
                   <?= ! $isEdit || (int) $unidad['is_base'] === 1 ? 'checked' : '' ?>>
            <label class="form-check-label" for="is_base">Es unidad base</label>
          </div>
        </div>

        <div class="col-md-7" id="row-base">
          <label class="form-label">Convertida desde (base)</label>
          <select name="base_unit_id" class="form-select">
            <option value="">Seleccionar</option>
            <?php foreach ($todas as $t): ?>
              <?php if ($isEdit && (int) $t['id'] === (int) $unidad['id']) continue; ?>
              <option value="<?= $t['id'] ?>"
                      <?= (int) ($unidad['base_unit_id'] ?? 0) === (int) $t['id'] ? 'selected' : '' ?>>
                <?= esc($t['name']) ?> (<?= esc($t['abbreviation']) ?> — <?= esc($t['type']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-5" id="row-factor">
          <label class="form-label">Factor (1 = ? base)</label>
          <input type="number" name="factor" step="any" min="0" class="form-control"
                 value="<?= esc(old('factor', $unidad['factor'] ?? '1')) ?>">
        </div>

        <div class="col-12 form-check form-switch">
          <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active"
                 <?= empty($unidad) || (int) $unidad['is_active'] === 1 ? 'checked' : '' ?>>
          <label class="form-check-label" for="is_active">Unidad activa</label>
        </div>
        <div class="col-12"><button type="submit" class="btn btn-primary px-4">Guardar</button></div>
      </div>
    <?= form_close() ?>
  </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
  function toggleConversion() {
    var base = document.getElementById('is_base').checked;
    document.getElementById('row-base').style.display = base ? 'none' : '';
    document.getElementById('row-factor').style.display = base ? 'none' : '';
  }
  toggleConversion();
</script>
<?= $this->endSection() ?>