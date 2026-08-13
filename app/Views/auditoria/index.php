<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="page-title-row d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle"><?= esc($subtitle) ?></p>
  </div>
</div>

<div class="card border-0 shadow-sm mb-3">
  <div class="card-body">
    <form method="get" class="row g-2 align-items-end">
      <div class="col-md-3">
        <label class="form-label mb-1">Módulo / tabla</label>
        <select name="module" class="form-select">
          <option value="">Todos</option>
          <?php foreach ($modulos as $m): ?>
            <option value="<?= esc($m['module']) ?>" <?= $filters['module'] === $m['module'] ? 'selected' : '' ?>><?= esc($m['module']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label mb-1">Acción</label>
        <select name="action" class="form-select">
          <option value="">Todas</option>
          <?php foreach (['create', 'update', 'delete'] as $a): ?>
            <option value="<?= $a ?>" <?= $filters['action'] === $a ? 'selected' : '' ?>><?= ucfirst($a) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label mb-1">Usuario</label>
        <select name="user" class="form-select">
          <option value="0">Todos</option>
          <?php foreach ($usuarios as $u): ?>
            <option value="<?= (int) $u['id'] ?>" <?= (int) $filters['user'] === (int) $u['id'] ? 'selected' : '' ?>><?= esc($u['name']) ?> (<?= esc($u['username']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label mb-1">Desde</label>
        <input type="date" name="from" value="<?= esc($filters['from']) ?>" class="form-control">
      </div>
      <div class="col-md-2">
        <label class="form-label mb-1">Hasta</label>
        <input type="date" name="to" value="<?= esc($filters['to']) ?>" class="form-control">
      </div>
      <div class="col-12 d-flex gap-2">
        <button class="btn btn-primary">Filtrar</button>
        <a href="<?= base_url('auditoria') ?>" class="btn btn-light border">Limpiar</a>
      </div>
    </form>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <?php if (empty($logs)): ?>
      <div class="text-muted-2">No hay registros de auditoría con ese filtro.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead>
            <tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Módulo</th><th>ID</th><th>IP</th></tr>
          </thead>
          <tbody>
          <?php foreach ($logs as $l): ?>
            <tr>
              <td class="text-muted-2"><?= esc(date('d/m/Y H:i:s', strtotime($l['created_at']))) ?></td>
              <td><?= esc($l['usuario'] ?? '—') ?></td>
              <td>
                <span class="badge <?= $l['action'] === 'create' ? 'bg-success' : ($l['action'] === 'delete' ? 'bg-danger' : 'bg-primary') ?>">
                  <?= ucfirst(esc($l['action'])) ?>
                </span>
              </td>
              <td><code><?= esc($l['module']) ?></code></td>
              <td><?= esc($l['entity_id'] ?? '—') ?></td>
              <td class="text-muted-2"><?= esc($l['ip_address'] ?? '—') ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?= $pager->links() ?>
    <?php endif; ?>
  </div>
</div>
<?= $this->endSection() ?>