<?= $this->extend('layouts/dashboard') ?>
<?php
    $tipoLabel = [
        'unidad' => 'Unidad', 'longitud' => 'Longitud', 'masa' => 'Masa',
        'volumen' => 'Volumen', 'area' => 'Área', 'empaque' => 'Empaque',
    ];
?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0">Unidades de medida</div>
    <p class="page-subtitle">Unidades y conversiones (la base del inventario ferretero).</p>
  </div>
  <?php if (user_can('units.create')): ?>
    <a href="<?= base_url('unidades/nuevo') ?>" class="btn btn-primary">+ Nueva unidad</a>
  <?php endif; ?>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr><th>Unidad</th><th>Abrev.</th><th>Tipo</th><th>Conversión</th><th>Estado</th><th class="text-end">Acciones</th></tr>
        </thead>
        <tbody>
          <?php foreach ($unidades as $u): ?>
            <tr>
              <td><b><?= esc($u['name']) ?></b></td>
              <td><span class="badge bg-light text-dark border"><?= esc($u['abbreviation']) ?></span></td>
              <td><?= esc($tipoLabel[$u['type']] ?? $u['type']) ?></td>
              <td>
                <?php if ((int) $u['is_base']): ?>
                  <span class="badge bg-primary-subtle text-primary">Base</span>
                <?php else: ?>
                  <?= number_format((float) $u['factor'], 4, '.', '') ?> <?= esc($u['base_abbr'] ?? '') ?>
                <?php endif; ?>
              </td>
              <td>
                <?php if ((int) $u['is_active']): ?><span class="badge bg-success">Activa</span>
                <?php else: ?><span class="badge bg-secondary">Inactiva</span><?php endif; ?>
              </td>
              <td class="text-end">
                <?php if (user_can('units.edit')): ?>
                  <a href="<?= base_url('unidades/editar/' . $u['id']) ?>" class="btn btn-sm btn-light border">Editar</a>
                <?php endif; ?>
                <?php if (user_can('units.delete')): ?>
                  <form method="post" action="<?= base_url('unidades/eliminar/' . $u['id']) ?>" class="d-inline"
                        onsubmit="return confirm('¿Eliminar esta unidad?');">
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