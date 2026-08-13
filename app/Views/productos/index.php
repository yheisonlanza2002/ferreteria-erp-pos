<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0">Productos</div>
    <p class="page-subtitle">Catálogo con precios, unidades y presentaciones.</p>
  </div>
  <?php if (user_can('products.create')): ?>
    <a href="<?= base_url('productos/nuevo') ?>" class="btn btn-primary">+ Nuevo producto</a>
  <?php endif; ?>
</div>

<div class="card border-0 shadow-sm mb-3">
  <div class="card-body py-3">
    <?= form_open(base_url('productos'), ['method' => 'get', 'data-ajax-search' => '1']) ?>
      <div class="input-group" style="max-width:460px">
        <input type="text" name="q" class="form-control" placeholder="Buscar por código, nombre o código de barras…"
               value="<?= esc($q) ?>">
        <button class="btn btn-primary" type="submit">Buscar</button>
        <?php if ($q): ?><a href="<?= base_url('productos') ?>" class="btn btn-light border">Limpiar</a><?php endif; ?>
      </div>
    <?= form_close() ?>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body" data-ajax-results>
    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr>
            <th style="width:52px"></th><th>Código</th><th>Producto</th><th>Categoría</th><th>Marca</th>
            <th class="text-center">Unidad base</th><th class="text-end">Venta</th>
            <th class="text-end">Stock</th><th>Estado</th><th class="text-end">Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($productos as $p): ?>
            <tr>
              <td>
                <?php if (! empty($p['image'])): ?>
                  <img src="<?= base_url($p['image']) ?>" alt="" style="width:44px;height:44px;object-fit:cover;border-radius:8px;border:1px solid #eee">
                <?php else: ?>
                  <span class="d-inline-flex align-items-center justify-content-center bg-light text-muted-2" style="width:44px;height:44px;border-radius:8px">🧱</span>
                <?php endif; ?>
              </td>
              <td><span class="badge bg-light text-dark border"><?= esc($p['code']) ?></span></td>
              <td><b><?= esc($p['name']) ?></b>
                <?php if ($p['barcode']): ?><div class="small text-muted-2">EAN: <?= esc($p['barcode']) ?></div><?php endif; ?>
              </td>
              <td><?= esc($p['categoria'] ?? '—') ?></td>
              <td><?= esc($p['marca'] ?? '—') ?></td>
              <td class="text-center"><span class="badge bg-info-subtle text-info"><?= esc($p['unidad_base'] ?? '—') ?></span></td>
              <td class="text-end fw-800"><?= money($p['sale_price']) ?></td>
              <td class="text-end">
                <span class="badge <?= (float) $p['stock'] <= (float) $p['min_stock'] && (float) $p['min_stock'] > 0 ? 'bg-danger' : 'bg-success' ?>">
                  <?= number_format((float) $p['stock'], 2) ?> <?= esc($p['unidad_base'] ?? '') ?>
                </span>
              </td>
              <td>
                <?php if ((int) $p['is_active']): ?><span class="badge bg-success">Activo</span>
                <?php else: ?><span class="badge bg-secondary">Inactivo</span><?php endif; ?>
              </td>
              <td class="text-end">
                <?php if (user_can('products.edit')): ?>
                  <a href="<?= base_url('productos/editar/' . $p['id']) ?>" class="btn btn-sm btn-light border">Editar</a>
                <?php endif; ?>
                <?php if (user_can('products.delete')): ?>
                  <form method="post" action="<?= base_url('productos/eliminar/' . $p['id']) ?>" class="d-inline"
                        onsubmit="return confirm('¿Eliminar este producto?');">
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

    <?php if (! empty($pager)): ?>
      <div class="d-flex justify-content-end">
        <?= $pager->links() ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<?= $this->endSection() ?>