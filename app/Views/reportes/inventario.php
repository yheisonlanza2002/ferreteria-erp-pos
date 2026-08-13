<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?= view('reportes/_cabecera', [
    'title' => $title, 'subtitle' => $subtitle,
    'exportTables' => [
        'Existencias valorizadas'  => '#tbl-inv-existencias',
        'Movimientos por tipo'     => '#tbl-inv-movimientos',
    ],
]) ?>

<?php
    $r = $resumen;
    $signClass = function (string $t): string {
        return in_array($t, ['salida', 'salida_venta', 'salida_devolucion', 'transferencia_salida'], true) ? 'text-danger' : 'text-success';
    };
    $sign = function (string $t): string {
        return in_array($t, ['salida', 'salida_venta', 'salida_devolucion', 'transferencia_salida'], true) ? '−' : '+';
    };

    $_movLabels = array_map(fn ($m) => $labels[$m['movement_type']] ?? $m['movement_type'], $movimientos);
    $_movValues = array_map(fn ($m) => (float) $m['cantidad'], $movimientos);
    $_movDecimals = 2;
?>

<div class="row g-3 mb-3">
  <div class="col-md-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small">Productos</div>
        <div class="fw-800 fs-5"><?= (int) $r['n'] ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small">Unidades existentes</div>
        <div class="fw-800 fs-5"><?= number_format((float) $r['uds'], 0, ',', '.') ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small">Valor al costo</div>
        <div class="fw-800 fs-5"><?= money($r['valor_costo']) ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-muted-2 small">Valor a precio de venta</div>
        <div class="fw-800 fs-5"><?= money($r['valor_venta']) ?></div>
      </div>
    </div>
  </div>
</div>

<?php
    ob_start();
?>
<div class="col-md-4">
  <label class="form-label mb-1">Bodega</label>
  <select name="warehouse_id" class="form-select">
    <option value="">Todas</option>
    <?php foreach ($warehouses as $w): ?>
      <option value="<?= $w['id'] ?>" <?= $warehouseId == $w['id'] ? 'selected' : '' ?>><?= esc($w['name']) ?></option>
    <?php endforeach; ?>
  </select>
</div>
<div class="col-md-4">
  <label class="form-label mb-1">Buscar producto</label>
  <input type="text" name="q" class="form-control" placeholder="Código o nombre…" value="<?= esc($q) ?>">
</div>
<?php $extra = ob_get_clean(); ?>

<?= view('reportes/_rango', ['action' => base_url('reportes/inventario'), 'from' => $from, 'to' => $to, 'extra' => $extra]) ?>

<div data-ajax-results>
<div class="card border-0 shadow-sm mb-3">
  <div class="card-body">
    <h6 class="fw-700 mb-3">Existencias valorizadas</h6>
    <div class="table-responsive">
      <table class="table align-middle" id="tbl-inv-existencias" data-export-table data-export="inventario-existencias">
        <thead>
          <tr><th>Código</th><th>Producto</th><th class="text-end">Existencia</th><th class="text-end">Costo u.</th><th class="text-end">Precio</th><th class="text-end">Valor costo</th><th class="text-end">Valor venta</th><th></th></tr>
        </thead>
        <tbody>
          <?php if (empty($rows)): ?>
            <tr><td colspan="8" class="text-center text-muted-2 py-4">Sin resultados.</td></tr>
          <?php endif; ?>
          <?php foreach ($rows as $row): ?>
            <tr>
              <td class="small text-muted-2"><?= esc($row['code']) ?></td>
              <td>
                <b><?= esc($row['name']) ?></b>
                <?php if ((float) $row['cantidad'] <= (float) $row['min_stock'] && (float) $row['min_stock'] > 0): ?>
                  <span class="badge bg-danger ms-1">bajo stock</span>
                <?php endif; ?>
              </td>
              <td class="text-end"><?= number_format((float) $row['cantidad'], 2, ',', '.') ?> <?= esc($row['unidad'] ?? '') ?></td>
              <td class="text-end"><?= money($row['costo']) ?></td>
              <td class="text-end"><?= money($row['precio']) ?></td>
              <td class="text-end"><?= money($row['valor_costo']) ?></td>
              <td class="text-end fw-700"><?= money($row['valor_venta']) ?></td>
              <td class="text-end"><a href="<?= base_url('inventario/kardex/' . $row['id']) ?>" class="btn btn-sm btn-outline-primary">Kardex</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="card border-0 shadow-sm mb-3 reporte-chart">
  <div class="card-body">
    <h6 class="fw-700 mb-3">Movimientos netos por tipo (<?= date('d/m/Y', strtotime($from)) ?> a <?= date('d/m/Y', strtotime($to)) ?>)</h6>
    <div id="chart-inv-movimientos" data-chart-json='<?= esc(json_encode([
        'type' => 'bar',
        'name' => 'Cantidad neta',
        'labels' => $_movLabels,
        'values' => $_movValues,
        'horizontal' => true,
        'money' => false,
        'decimals' => true,
        'suffix' => '',
    ]), 'attr') ?>'></div>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <h6 class="fw-700 mb-3">Movimientos por tipo (<?= date('d/m/Y', strtotime($from)) ?> a <?= date('d/m/Y', strtotime($to)) ?>)</h6>
    <div class="table-responsive">
      <table class="table align-middle" id="tbl-inv-movimientos" data-export-table data-export="inventario-movimientos">
        <thead><tr><th>Tipo</th><th class="text-end">Nº</th><th class="text-end">Cantidad neta</th></tr></thead>
        <tbody>
          <?php if (empty($movimientos)): ?>
            <tr><td colspan="3" class="text-center text-muted-2 py-3">Sin movimientos en el período.</td></tr>
          <?php endif; ?>
          <?php foreach ($movimientos as $m): ?>
            <tr>
              <td><?= esc($labels[$m['movement_type']] ?? $m['movement_type']) ?></td>
              <td class="text-end"><?= (int) $m['n'] ?></td>
              <td class="text-end fw-700 <?= $signClass($m['movement_type']) ?>"><?= $sign($m['movement_type']) ?> <?= number_format((float) $m['cantidad'], 2, ',', '.') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/reportes.js?v=1.0.0') ?>"></script>
<?= $this->endSection() ?>