<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title ?? 'Backups') ?></div>
    <p class="page-subtitle"><?= esc($subtitle ?? 'Copias de seguridad de la base de datos (.sql / .sql.gz) en writable/backups.') ?></p>
  </div>
</div>

<div class="card border-0 shadow-sm mb-3">
  <div class="card-body">
    <div class="d-flex flex-wrap gap-2 align-items-end">
      <form action="<?= base_url('backups/crear') ?>" method="post" style="display:inline">
        <?= csrf_field() ?>
        <button class="btn btn-primary">Generar copia ahora</button>
      </form>
      <form action="<?= base_url('backups/upload') ?>" method="post" enctype="multipart/form-data" class="d-flex flex-wrap gap-2 align-items-center ms-md-3">
        <?= csrf_field() ?>
        <div>
          <label class="form-label mb-1">Subir backup (.sql o .sql.gz)</label>
          <input type="file" name="backup" class="form-control" required />
        </div>
        <button class="btn btn-outline-primary">Subir</button>
      </form>
    </div>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-header border-0 bg-transparent py-3">
    <h6 class="fw-800 mb-0">Archivos guardados (<?= count($files) ?>)</h6>
  </div>
  <div class="card-body pt-2">
    <?php if (empty($files)): ?>
      <div class="text-muted-2">Aún no hay copias. Genera una desde el botón «Generar copia ahora».</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead>
            <tr><th>Archivo</th><th class="text-end">Tamaño</th><th>Fecha</th><th class="text-end">Acciones</th></tr>
          </thead>
          <tbody>
          <?php foreach ($files as $f): ?>
            <tr>
              <td class="fw-700"><?= esc($f['name']) ?></td>
              <td class="text-end"><?= number_format($f['size'] / 1024, 2, ',', '.') ?> KB</td>
              <td class="text-muted-2"><?= esc(date('d/m/Y H:i:s', $f['mtime'])) ?></td>
              <td class="text-end">
                <a href="<?= base_url('backups/download/' . rawurlencode($f['name'])) ?>" class="btn btn-sm btn-outline-primary">Descargar</a>
                <?php if (user_can('backups.restore')): ?>
                  <form action="<?= base_url('backups/restore/' . rawurlencode($f['name'])) ?>" method="post" style="display:inline" onsubmit="return confirm('Restaurar reemplazará la base de datos actual por esta copia. ¿Continuar?')">
                    <?= csrf_field() ?>
                    <button class="btn btn-sm btn-danger">Restaurar</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
<?= $this->endSection() ?>