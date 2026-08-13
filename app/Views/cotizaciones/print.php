<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Cotización <?= esc($cotizacion['code']) ?></title>
  <style>
    * { box-sizing: border-box; }
    body { font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif; color: #1a1a1a; font-size: 12px; margin: 0; }
    .encabezado { width: 100%; border-bottom: 2px solid #6f42c1; padding-bottom: 10px; margin-bottom: 14px; }
    .encabezado table { width: 100%; }
    .logo-cell { width: 100px; vertical-align: top; }
    .logo-cell img { max-width: 96px; max-height: 80px; object-fit: contain; }
    .empresa-cell { vertical-align: top; }
    .empresa { font-size: 20px; font-weight: 700; color: #6f42c1; }
    .empresa-sub { color: #444; font-size: 11px; line-height: 1.45; }
    .doc-cell { text-align: right; vertical-align: top; }
    .doc-title { font-size: 22px; font-weight: 700; letter-spacing: 1px; color: #333; }
    .doc-no { font-size: 14px; font-weight: 700; }
    .box { border: 1px solid #d5d5d5; border-radius: 6px; padding: 8px 10px; }
    .box b { display: block; font-size: 10px; text-transform: uppercase; color: #777; margin-bottom: 2px; }
    table.partes { width: 100%; margin: 10px 0; border-collapse: collapse; }
    table.partes td { vertical-align: top; }
    table.items { width: 100%; border-collapse: collapse; margin-top: 12px; }
    table.items th { background: #6f42c1; color: #fff; padding: 7px 8px; font-size: 11px; text-align: left; }
    table.items td { padding: 7px 8px; border-bottom: 1px solid #e5e5e5; font-size: 11px; }
    table.items tr:nth-child(even) td { background: #faf7ff; }
    .right { text-align: right; }
    .center { text-align: center; }
    .totales { width: 320px; margin-left: auto; border-collapse: collapse; margin-top: 12px; }
    .totales td { padding: 5px 8px; font-size: 12px; }
    .totales td.k { color: #555; }
    .totales tr.gran td { border-top: 2px solid #6f42c1; font-size: 15px; font-weight: 700; }
    .status { margin-top: 10px; padding: 6px 10px; border: 1px solid #e0b64a; background: #fff7e0; border-radius: 5px; font-size: 11px; color: #7a5c00; text-align: center; }
    .pie { margin-top: 28px; font-size: 10px; color: #888; border-top: 1px solid #ddd; padding-top: 8px; }
    .firma { margin-top: 46px; font-size: 11px; text-align: center; color: #666; }
    .firma:before { content: ''; display: block; width: 200px; border-top: 1px solid #999; margin: 0 auto 6px; }
  </style>
</head>
<body>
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
          <?php if (! empty($empresa['email'])): ?> · <?= esc($empresa['email']) ?><?php endif; ?>
          <?php if (! empty($empresa['city'])): ?><br><?= esc($empresa['city']) ?><?php endif; ?>
        </div>
      </td>
      <td class="doc-cell">
        <div class="doc-title">COTIZACIÓN</div>
        <div class="doc-no"><?= esc($cotizacion['code']) ?></div>
        <div style="color:#555;font-size:11px"><?= date('d/m/Y H:i', strtotime($cotizacion['created_at'] ?? 'now')) ?></div>
      </td>
    </tr></table>
  </div>

  <table class="partes">
    <tr>
      <td style="width:50%">
        <div class="box">
          <b>Cliente</b>
          <?= esc($cotizacion['cliente'] ?? 'Consumidor Final') ?>
          <?php if (! empty($cotizacion['document_number'])): ?>
            <div style="color:#666;font-size:10px"><?= esc($cotizacion['document_type']) ?> <?= esc($cotizacion['document_number']) ?></div>
          <?php endif; ?>
          <?php if (! empty($cotizacion['phone'])): ?>
            <div style="color:#666;font-size:10px"><?= esc($cotizacion['phone']) ?></div>
          <?php endif; ?>
        </div>
      </td>
      <td style="width:25%">
        <div class="box">
          <b>Fechas</b>
          Emisión: <?= date('d/m/Y', strtotime($cotizacion['created_at'] ?? 'now')) ?><br>
          Vigencia: <?= ! empty($cotizacion['valid_until']) ? date('d/m/Y', strtotime($cotizacion['valid_until'])) : '—' ?>
        </div>
      </td>
      <td style="width:25%">
        <div class="box">
          <b>Atiende</b>
          <?= esc($cotizacion['vendedor'] ?? '—') ?>
        </div>
      </td>
    </tr>
  </table>

  <table class="items">
    <thead>
      <tr><th style="width:44%">Producto</th><th class="center">Cant.</th><th class="right">P. unitario</th><th class="right">Subtotal</th></tr>
    </thead>
    <tbody>
      <?php foreach ($cotizacion['items'] as $it): ?>
        <tr>
          <td><b><?= esc($it['product_name']) ?></b><div style="color:#666;font-size:10px"><?= esc($it['product_code']) ?> · <?= esc($it['unit_abbr'] ?? '') ?></div></td>
          <td class="center"><?= rtrim(rtrim(number_format((float) $it['quantity'], 4, '.', ''), '0'), '.') ?></td>
          <td class="right"><?= money($it['unit_price'], 2) ?></td>
          <td class="right fw-bold"><?= money($it['subtotal'], 2) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <table class="totales">
    <tr><td class="k">Subtotal</td><td class="right"><?= money($cotizacion['subtotal'], 2) ?></td></tr>
    <tr><td class="k">Descuento</td><td class="right">-<?= money($cotizacion['discount'], 2) ?></td></tr>
    <tr><td class="k">Impuesto</td><td class="right"><?= money($cotizacion['tax'], 2) ?></td></tr>
    <tr class="gran"><td>TOTAL</td><td class="right"><?= money($cotizacion['total'], 2) ?></td></tr>
  </table>

  <?php if (! empty($cotizacion['notes'])): ?>
    <div style="margin-top:14px;border:1px solid #e0e0e0;border-radius:5px;padding:8px 10px;font-size:10px;color:#555">
      <b>Condiciones:</b> <?= nl2br(esc($cotizacion['notes'])) ?>
    </div>
  <?php endif; ?>

  <?php if ($cotizacion['status'] !== 'pending'): ?>
    <div class="status">
      STATUS: <?= strtoupper($cotizacion['status']) ?>
      <?php if ($cotizacion['status'] === 'approved' && ! empty($cotizacion['approved_at'])): ?>
        · Aprobada el <?= date('d/m/Y H:i', strtotime($cotizacion['approved_at'])) ?>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <div class="firma"><?= esc($empresa['name'] ?? '') ?></div>

  <div class="pie">
    Documento general de cotización — no constituye factura. Precios sujetos a cambios según vigencia.
  </div>
</body>
</html>