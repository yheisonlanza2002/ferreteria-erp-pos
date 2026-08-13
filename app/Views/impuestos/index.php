<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0">Impuestos</div>
    <p class="page-subtitle">Impuestos disponibles para asignar a productos.</p>
  </div>
  <?php if (user_can('settings.edit')): ?>
    <a href="<?= base_url('impuestos/nuevo') ?>" class="btn btn-primary">+ Nuevo impuesto</a>
  <?php endif; ?>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr><th>Impuesto</th><th>Tarifa</th><th>Estado</th><th class="text-end">Acciones</th></tr>
        </thead>
        <tbody>
          <?php foreach ($impuestos as $i): ?>
            <tr>
              <td><b><?= esc($i['name']) ?></b></td>
              <td><span class="badge bg-light text-dark border"><?= number_format((float) $i['rate'], 2) ?> %</span></td>
              <td>
                <?php if ((int) $i['is_active']): ?><span class="badge bg-success">Activo</span>
                <?php else: ?><span class="badge bg-secondary">Inactivo</span><?php endif; ?>
              </td>
              <td class="text-end">
                <?php if (user_can('settings.edit')): ?>
                  <a href="<?= base_url('impuestos/editar/' . $i['id']) ?>" class="btn btn-sm btn-light border">Editar</a>
                  <form method="post" action="<?= base_url('impuestos/eliminar/' . $i['id']) ?>" class="d-inline"
                        onsubmit="return confirm('¿Eliminar este impuesto?');">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-outline-danger">Eliminar</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?= $this->endSection() ?>