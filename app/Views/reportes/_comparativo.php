<?php
/**
 * Tarjeta comparativa actual vs período anterior.
 * Requiere: $comp (array con 'actual','anterior','variacion'), $label, $formato (callable|string).
 * $formato: 'money' | 'number' | callable($valor):string
 */
$fmt = $formato ?? 'money';
$actualVal   = (float) ($comp['actual'] ?? 0);
$anteriorVal = (float) ($comp['anterior'] ?? 0);
$var         = $comp['variacion'] ?? null;

if (is_string($fmt)) {
    $fmt = fn ($v) => match ($fmt) {
        'number' => number_format($v, 0, ',', '.'),
        'decimal' => number_format($v, 2, ',', '.'),
        default => money($v),
    };
}
$varClass = $var === null ? 'text-muted-2' : ($var >= 0 ? 'text-success' : 'text-danger');
$varIcon  = $var === null ? '—' : ($var >= 0 ? '▲' : '▼');
?>
<div class="col-md-6 col-xl-3">
  <div class="card border-0 shadow-sm">
    <div class="card-body py-3">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="text-muted-2 small"><?= esc($label) ?></div>
          <div class="fw-800 fs-5"><?= $fmt($actualVal) ?></div>
        </div>
        <span class="badge fs-6 <?= $varClass ?>" style="font-size:.85rem;">
          <?= $varIcon ?> <?= $var === null ? 'n/d' : number_format($var, 1, ',', '.') ?>%
        </span>
      </div>
      <div class="small text-muted-2 mt-1">
        <span class="text-muted-2">Período anterior:</span> <b><?= $fmt($anteriorVal) ?></b>
      </div>
    </div>
  </div>
</div>
