<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('styles') ?>
<style>
  .perm-group { border: 1px solid #e6e8f0; border-radius: 12px; }
  .perm-group .perm-group-header {
    padding: 10px 14px; background: #f8f9fc; border-bottom: 1px solid #e6e8f0;
    font-weight: 800; font-size: 13.5px; border-radius: 12px 12px 0 0;
  }
  .perm-check { cursor: pointer; user-select: none; }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0">Permisos de <?= esc($role['name']) ?></div>
    <p class="page-subtitle">Marca los permisos que se otorgarán a este rol.</p>
  </div>
  <a href="<?= base_url('roles') ?>" class="btn btn-light border">Volver</a>
</div>

<?= form_open('roles/actualizar-permisos/' . $role['id']) ?>
  <?= csrf_field() ?>
  <div class="row g-3">
    <?php foreach ($grouped as $module => $items): ?>
      <div class="col-xl-3 col-md-4 col-sm-6">
        <div class="perm-group h-100">
          <div class="perm-group-header d-flex justify-content-between align-items-center">
            <span><?= esc(ucfirst($module)) ?></span>
            <span class="small text-muted-2"><?= count($items) ?></span>
          </div>
          <div class="p-2">
            <?php foreach ($items as $p): ?>
              <label class="perm-check d-flex align-items-center gap-2 px-2 py-1 rounded-2">
                <input class="form-check-input m-0" type="checkbox" name="perms[]" value="<?= esc($p['slug']) ?>"
                       <?= in_array($p['slug'], $assigned, true) ? 'checked' : '' ?>>
                <span class="small"><?= esc($p['action']) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="mt-3 d-flex gap-2">
    <button type="submit" class="btn btn-primary px-4">Guardar permisos</button>
    <button type="button" class="btn btn-light border" onclick="marcarTodo(true)">Marcar todo</button>
    <button type="button" class="btn btn-light border" onclick="marcarTodo(false)">Desmarcar todo</button>
  </div>
<?= form_close() ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
  function marcarTodo(on) {
    document.querySelectorAll('.perm-check input[type=checkbox]').forEach(function (cb) { cb.checked = on; });
  }
</script>
<?= $this->endSection() ?>