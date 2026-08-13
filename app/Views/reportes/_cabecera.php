<?php
/**
 * Cabecera de reporte con botones de exportar.
 * Requiere: $title, $subtitle, y $exportTables = ['Etiqueta' => 'selector de tabla'].
 * Alternativamente $exportTables puede ser un array de selectores (labels auto).
 */
$tables = $exportTables ?? [];
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2 no-print">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle"><?= esc($subtitle) ?></p>
  </div>
  <div class="d-flex gap-2 align-items-center">
    <a href="<?= base_url('reportes') ?>" class="btn btn-light border">Todos los reportes</a>
    <?php if (is_array($tables) && $tables): ?>
      <div class="btn-group">
        <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"
                style="--bs-btn-padding-y:.42rem;--bs-btn-padding-x:.8rem;">
          <svg class="me-1" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
          Exportar
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow">
          <?php if (count($tables) > 1): ?>
            <li><button class="dropdown-item ui-csv-all" type="button">Todo (CSV)</button></li>
            <li><hr class="dropdown-divider"></li>
          <?php endif; ?>
          <?php foreach ($tables as $label => $selector): ?>
            <li>
              <button class="dropdown-item ui-csv-single" type="button" data-selector="<?= esc($selector, 'attr') ?>">
                <svg class="me-2" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><line x1="9" y1="15" x2="15" y2="15"/></svg>
                <?= esc($label) ?> (CSV)
              </button>
            </li>
          <?php endforeach; ?>
          <li><hr class="dropdown-divider"></li>
          <li>
            <button class="dropdown-item" type="button" onclick="window.print()">
              <svg class="me-2" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
              Imprimir / PDF
            </button>
          </li>
        </ul>
      </div>
    <?php endif; ?>
  </div>
</div>
