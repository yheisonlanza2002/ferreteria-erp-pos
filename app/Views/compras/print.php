<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Compra <?= esc($compra['invoice_number']) ?></title>
  <style>
    * { box-sizing: border-box; }
    body { font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif; color: #1a1a1a; font-size: 12px; margin: 0; }
    .encabezado { width: 100%; border-bottom: 2px solid #198754; padding-bottom: 10px; margin-bottom: 14px; }
    .encabezado table { width: 100%; }
    .logo-cell { width: 100px; vertical-align: top; }
    .logo-cell img { max-width: 96px; max-height: 80px; object-fit: contain; }
    .empresa-cell { vertical-align: top; }
    .empresa { font-size: 20px; font-weight: 700; color: #198754; }
    .empresa-sub { color: #444; font-size: 11px; line-height: 1.45; }
    .doc-cell { text-align: right; vertical-align: top; }
    .doc-title { font-size: 22px; font-weight: 700; letter-spacing: 1px; color: #333; }
    .doc-no { font-size: 14px; font-weight: 700; }
    .box { border: 1px solid #d5d5d5; border-radius: 6px; padding: 8px 10px; }
    .box b { display: block; font-size: 10px; text-transform: uppercase; color: #777; margin-bottom: 2px; }
    table.partes { width: 100%; margin: 10px 0; border-collapse: collapse; }
    table.partes td { vertical-align: top; }
    table.items { width: 100%; border-collapse: collapse; margin-top: 12px; }
    table.items th { background: #198754; color: #fff; padding: 7px 8px; font-size: 11px; text-align: left; }
    table.items td { padding: 7px 8px; border-bottom: 1px solid #e5e5e5; font-size: 11px; }
    table.items tr:nth-child(even) td { background: #f7f9fc; }
    .right { text-align: right; }
    .center { text-align: center; }
    .totales { width: 320px; margin-left: auto; border-collapse: collapse; margin-top: 12px; }
    .totales td { padding: 5px 8px; font-size: 12px; }
    .totales td.k { color: #555; }
    .totales tr.gran td { border-top: 2px solid #198754; font-size: 15px; font-weight: 700; }
    .pagos { margin-top: 16px; }
    .pagos table { width: 320px; border-collapse: collapse; }
    .pagos td { padding: 4px 8px; border: 1px solid #e5e5e5; font-size: 11px; }
    .pagos th { background: #f1f3f7; padding: 5px 8px; font-size: 11px; text-align: left; }
    .pie { margin-top: 28px; font-size: 10px; color: #888; border-top: 1px solid #ddd; padding-top: 8px; }
    .anulada { color: #dc3545; font-size: 28px; font-weight: 800; text-align: center; border: 3px solid #dc3545; padding: 6px; margin-top: 8px; letter-spacing: 2px; }
  </style>
</head>
<body>
  <?php $cancelled = ($compra['status'] ?? '') === 'cancelled'; ?>

  <div class="encabezado">
    <table><tr>
      <td class="logo-cell">
        <?php if (! empty($logo_b64)): ?><img src="<?= $logo_b64 ?>"><?php endif; ?>
      </td>
      <td class="empresa-cell">
        <div class="empresa"><?= esc($empresa['name'] ?? 'Empresa') ?></div>
        <div class="empresa-sub">
          <?php if (! empty($empresa['document_number'])): ?>
            <?= esc(($empresa['document_type'] ?? 'NIT') . ' ' . $empresa['document_number']) ?><br>
          <?php endif; ?>
          <?php if (! empty($empresa['address'])): ?><?= esc($empresa['address']) ?><br><?php endif; ?>
          <?php if (! empty($empresa['phone'])): ?>Tel: <?= esc($empresa['phone']) ?><?php endif; ?>
          <?php if (! empty($empresa['city'])): ?><br><?= esc($empresa['city']) ?><?php endif; ?>
        </div>
      </td>
      <td class="doc-cell">
        <div class="doc-title">COMPRA</div>
        <div class="doc-no"><?= esc($compra['invoice_number']) ?></div>
        <div style="color:#555;font-size:11px"><?= date('d/m/Y H:i', strtotime($compra['created_at'] ?? 'now')) ?></div>
        <?php if (! empty($compra['order_number'])): ?>
          <div style="font-size:10px;color:#888">OC <?= esc($compra['order_number']) ?></div>
        <?php endif; ?>
      </td>
    </tr></table>
  </div>

  <?php if ($cancelled): ?><div class="anulada">ANULADA</div><?php endif; ?>

  <table class="partes">
    <tr>
      <td style="width:55%">
        <div class="box">
          <b>Proveedor</b>
          <?= esc($compra['proveedor'] ?? '—') ?>
          <?php if (! empty($compra['document_number'])): ?>
            <div style="font-size:10px;color:#666">
              <?= esc(($compra['document_type'] ?? '') . ' ' . $compra['document_number']) ?>
            </div>
          <?php endif; ?>
        </div>
      </td>
      <td style="width:10%">&nbsp;</td>
      <td>
        <div class="box">
          <b>Bodega</b>
          <?= esc($compra['warehouse_name'] ?? '—') ?>
          <div style="font-size:10px;color:#666">Usuario: <?= esc($compra['usuario'] ?? '—') ?></div>
        </div>
      </td>
    </tr>
  </table>

  <table class="items">
    <thead>
      <tr>
        <th style="width:32px">#</th>
        <th>Producto</th>
        <th style="width:60px" class="center">Cant.</th>
        <th style="width:70px" class="center">Und.</th>
        <th class="right">P. Unitario</th>
        <th class="right">Subtotal</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($compra['items'] as $i => $it): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td>
            <?= esc($it['product_name'] ?? $it['name'] ?? '—') ?>
            <div style="font-size:9px;color:#888"><?= esc($it['product_code'] ?? '') ?></div>
          </td>
          <td class="center"><?= rtrim(rtrim(number_format((float) $it['quantity'], 4, '.', ''), '0'), '.') ?></td>
          <td class="center"><?= esc($it['unit_abbr'] ?? '—') ?></td>
          <td class="right"><?= money($it['unit_price'], 2) ?></td>
          <td class="right"><?= money($it['subtotal'], 2) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <table class="totales">
    <tr><td class="k">Subtotal</td><td class="right"><?= money($compra['subtotal'], 2) ?></td></tr>
    <?php if ((float) $compra['discount'] > 0): ?>
      <tr><td class="k">Descuento</td><td class="right">-<?= money($compra['discount'], 2) ?></td></tr>
    <?php endif; ?>
    <?php if ((float) $compra['tax'] > 0): ?>
      <tr><td class="k">Impuesto</td><td class="right"><?= money($compra['tax'], 2) ?></td></tr>
    <?php endif; ?>
    <tr class="gran"><td>TOTAL</td><td class="right"><?= money($compra['total'], 2) ?> <?= esc($empresa['currency'] ?? '') ?></td></tr>
  </table>

  <div class="pagos">
    <b style="font-size:11px">PAGOS</b>
    <table style="width:320px;margin-top:4px">
      <tr><th>Método</th><th class="right">Monto</th></tr>
      <?php foreach ($compra['payments'] as $p): ?>
        <tr>
          <td><?= esc($p['method_name']) ?><?= ! empty($p['reference']) ? ' · ' . esc($p['reference']) : '' ?></td>
          <td class="right"><?= money($p['amount'], 2) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($compra['payments'])): ?><tr><td colspan="2">—</td></tr><?php endif; ?>
    </table>
  </div>

  <?php if (! empty($compra['notes'])): ?>
    <div style="margin-top:14px;font-size:11px;border-left:3px solid #198754;padding-left:8px">
      <b>Observaciones:</b> <?= nl2br(esc($compra['notes'])) ?>
    </div>
  <?php endif; ?>

  <div class="pie">
    <?= esc($empresa['name'] ?? '') ?> · Documento generado por el sistema ERP · <?= date('Y-m-d H:i') ?>
  </div>
</body>
</html>
