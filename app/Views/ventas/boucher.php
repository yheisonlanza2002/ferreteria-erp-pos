<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Boucher <?= esc($venta['invoice_number']) ?></title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    html, body { background: #ececec; }
    body { font-family: Arial, 'Helvetica Neue', Helvetica, 'Segoe UI', sans-serif; color: #111; font-size: 11px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }

    .toolbar { position: sticky; top: 0; z-index: 10; background: #0d6efd; padding: 8px 12px; display: flex; gap: 8px; align-items: center; }
    .toolbar .btn { border: 0; border-radius: 6px; padding: 8px 14px; font-size: 13px; font-weight: 700; cursor: pointer; }
    .toolbar .btn-primary { background: #fff; color: #0d6efd; }
    .toolbar .btn-light { background: rgba(255,255,255,.85); color: #333; }
    .toolbar .hint { color: #fff; font-size: 12px; margin-left: auto; }

    .ticket { width: 72mm; margin: 10px auto; background: #fff; padding: 3mm 2.5mm; box-shadow: 0 2px 10px rgba(0,0,0,.18); }

    .center { text-align: center; }
    .empresa { font-size: 14px; font-weight: 700; letter-spacing: .3px; }
    .sub { font-size: 9.5px; color: #444; line-height: 1.4; }
    img.logo { max-width: 38mm; max-height: 30mm; object-fit: contain; margin-bottom: 1mm; }
    .sep { border-top: 1px dashed #999; margin: 3mm 0; }
    .doc { font-size: 13px; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; }
    .invno { font-size: 12px; font-weight: 700; }

    .meta { width: 100%; font-size: 9.5px; }
    .meta td { vertical-align: top; padding: 1px 0; }
    .meta .k { color: #555; }

    table.items { width: 100%; border-collapse: collapse; }
    table.items td { vertical-align: top; padding: 1.5mm 0; }
    table.items .pname { font-weight: 700; font-size: 10.5px; line-height: 1.25; }
    table.items .pcode { color: #888; font-size: 8.5px; }
    table.items .qpu { color: #444; font-size: 9px; }
    .r { text-align: right; }
    .l { text-align: left; }

    table.tot { width: 100%; border-collapse: collapse; }
    table.tot td { padding: 1px 0; font-size: 11px; }
    table.tot .k { color: #555; }
    table.tot tr.gran td { font-size: 13px; font-weight: 700; border-top: 1px solid #111; padding-top: 1.5mm; }
    table.tot tr.cambio td { color: #0d6efd; font-size: 12px; font-weight: 700; padding-top: 1mm; border-top: 1px dashed #999; margin-top: 1mm; }

    .anulada { color: #dc3545; font-size: 18px; font-weight: 800; letter-spacing: 3px; text-align: center; border: 2px solid #dc3545; padding: 1mm; margin-top: 2mm; }
    .pie { margin-top: 3mm; font-size: 9px; color: #555; text-align: center; line-height: 1.45; }

    @media print {
      html, body { background: #fff; }
      .toolbar { display: none !important; }
      .ticket { width: auto; margin: 0; box-shadow: none; padding: 0; }
      @page { size: 80mm auto; margin: 3mm; }
    }
  </style>
</head>
<body>
  <div class="toolbar">
    <button type="button" class="btn btn-primary" onclick="window.print()">🖨 Imprimir</button>
    <button type="button" class="btn btn-light" onclick="window.close()">✕ Cerrar</button>
    <span class="hint">Boucher <?= esc($venta['invoice_number']) ?></span>
  </div>

  <div class="ticket">
    <?php $cancelled = ($venta['status'] ?? '') === 'cancelled'; ?>

    <div class="center">
      <?php if (! empty($logo_b64)): ?><img class="logo" src="<?= $logo_b64 ?>"><br><?php endif; ?>
      <div class="empresa"><?= esc($empresa['name'] ?? 'Empresa') ?></div>
      <?php if (! empty($empresa['document_number'])): ?>
        <div class="sub"><?= esc(($empresa['document_type'] ?? 'NIT') . ': ' . $empresa['document_number']) ?></div>
      <?php endif; ?>
      <?php if (! empty($empresa['address'])): ?><div class="sub"><?= esc($empresa['address']) ?></div><?php endif; ?>
      <?php if (! empty($empresa['phone'])): ?><div class="sub">Tel: <?= esc($empresa['phone']) ?></div><?php endif; ?>
    </div>

    <div class="sep"></div>
    <div class="center doc">Boucher de venta</div>
    <div class="center invno"><?= esc($venta['invoice_number']) ?></div>
    <div class="center sub"><?= date('d/m/Y H:i', strtotime($venta['created_at'] ?? 'now')) ?></div>

    <?php if ($cancelled): ?><div class="anulada">ANULADA</div><?php endif; ?>

    <table class="meta">
      <tr><td class="k" style="width:24mm">Cliente</td><td><b><?= esc($venta['cliente'] ?? 'Consumidor Final') ?></b></td></tr>
      <?php if (! empty($venta['document_number'])): ?>
        <tr><td class="k">Doc.</td><td><?= esc(($venta['document_type'] ?? '') . ' ' . $venta['document_number']) ?></td></tr>
      <?php endif; ?>
      <tr><td class="k">Vendedor</td><td><?= esc($venta['vendedor'] ?? '—') ?></td></tr>
      <?php if (! empty($venta['cash_register_id'])): ?>
        <tr><td class="k">Caja</td><td>#<?= (int) $venta['cash_register_id'] ?></td></tr>
      <?php endif; ?>
      <?php if (! empty($venta['items'][0]['warehouse_name'])): ?>
        <tr><td class="k">Bodega</td><td><?= esc($venta['items'][0]['warehouse_name']) ?></td></tr>
      <?php endif; ?>
    </table>

    <div class="sep"></div>
    <table class="items">
      <?php foreach ($venta['items'] as $it): ?>
        <?php
          $qty = rtrim(rtrim(number_format((float) $it['quantity'], 4, '.', ''), '0'), '.');
          $pu  = money($it['unit_price'], 2);
          $dsc = (float) $it['discount'] > 0 ? ' · Dscto ' . money($it['discount'], 2) : '';
        ?>
        <tr>
          <td class="l">
            <div class="pname"><?= esc($it['product_name']) ?></div>
            <?php if (! empty($it['product_code'])): ?><div class="pcode"><?= esc($it['product_code']) ?></div><?php endif; ?>
            <div class="qpu"><?= esc($qty) ?> x <?= esc($pu) ?><?= $dsc ?></div>
          </td>
          <td class="r" style="width:26mm"><b><?= money($it['subtotal'], 2) ?></b></td>
        </tr>
      <?php endforeach; ?>
    </table>

    <div class="sep"></div>
    <table class="tot">
      <tr><td class="k">Subtotal</td><td class="r"><?= money($venta['subtotal'], 2) ?></td></tr>
      <?php if ((float) $venta['discount'] > 0): ?>
        <tr><td class="k">Descuento</td><td class="r">-<?= money($venta['discount'], 2) ?></td></tr>
      <?php endif; ?>
      <?php if ((float) $venta['tax'] > 0): ?>
        <tr><td class="k">Impuesto</td><td class="r"><?= money($venta['tax'], 2) ?></td></tr>
      <?php endif; ?>
      <tr class="gran"><td>TOTAL</td><td class="r"><?= money($venta['total'], 2) ?></td></tr>

      <?php $totalPaid = 0; foreach ($venta['payments'] as $p) { $totalPaid += (float) $p['amount']; } ?>
      <?php foreach ($venta['payments'] as $p): ?>
        <tr>
          <td class="k"><?= esc($p['method_name']) ?><?= ! empty($p['reference']) ? ' · ' . esc($p['reference']) : '' ?></td>
          <td class="r"><?= money($p['amount'], 2) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if ($totalPaid > (float) $venta['total'] + 0.005): ?>
        <tr class="cambio"><td>CAMBIO</td><td class="r"><?= money($totalPaid - (float) $venta['total'], 2) ?></td></tr>
      <?php endif; ?>
    </table>

    <?php if (! empty($venta['notes'])): ?>
      <div class="sub" style="margin-top:2mm"><?= nl2br(esc($venta['notes'])) ?></div>
    <?php endif; ?>

    <div class="sep"></div>
    <?php if (! empty($empresa['resolution'])): ?>
      <div class="pie"><?= esc($empresa['resolution']) ?></div>
    <?php endif; ?>
    <div class="pie">
      ¡Gracias por su compra!<br>
      <?= esc($empresa['name'] ?? '') ?><?php if (! empty($empresa['phone'])): ?> · <?= esc($empresa['phone']) ?><?php endif; ?>
    </div>
  </div>

  <script>
    window.addEventListener('load', function () {
      setTimeout(function () { window.print(); }, 450);
    });
  </script>
</body>
</html>
