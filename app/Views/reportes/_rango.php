<?php
/** Rango de fechas para reportes. Requiere: $action, $from, $to. */
?>
<div class="card border-0 shadow-sm mb-3">
  <div class="card-body py-3">
    <?= form_open($action, ['method' => 'get', 'data-ajax-search' => '1']) ?>
      <div class="row g-2 align-items-end">
        <?= $extra ?? '' ?>
        <div class="col-md-3">
          <label class="form-label mb-1">Desde</label>
          <input type="date" name="from" class="form-control" value="<?= esc($from) ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label mb-1">Hasta</label>
          <input type="date" name="to" class="form-control" value="<?= esc($to) ?>">
        </div>
        <div class="col-md-2">
          <button class="btn btn-primary w-100" type="submit">Filtrar</button>
        </div>
        <div class="col-md-2">
          <a href="<?= strtok(current_url(), '?') ?>" class="btn btn-light border w-100">Limpiar</a>
        </div>
      </div>
    <?= form_close() ?>
  </div>
</div>