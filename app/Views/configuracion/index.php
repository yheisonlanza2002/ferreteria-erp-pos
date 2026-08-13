<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0">Configuración</div>
    <p class="page-subtitle">Datos de la empresa y parámetros generales del sistema.</p>
  </div>
</div>

<?= form_open('configuracion/guardar', ['enctype' => 'multipart/form-data']) ?>
  <?= csrf_field() ?>
  <div class="row g-3">
    <div class="col-lg-8">
      <div class="card border-0 shadow-sm">
        <div class="card-header border-0 bg-transparent py-3"><h6 class="fw-800 mb-0">Datos de la empresa</h6></div>
        <div class="card-body pt-0">
          <div class="row g-3">
            <div class="col-md-8">
              <label class="form-label">Razón social *</label>
              <input type="text" name="name" class="form-control" value="<?= esc(old('name', $empresa['name'] ?? '')) ?>" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">Logo de la empresa</label>
              <div class="d-flex align-items-center gap-2">
                <?php if (! empty($empresa['logo'])): ?>
                  <img src="<?= base_url($empresa['logo']) ?>" alt="logo" id="logoPrev"
                       style="width:52px;height:52px;object-fit:contain;border:1px solid #eee;border-radius:8px;background:#fff">
                <?php else: ?>
                  <img src="" alt="" id="logoPrev" style="display:none;width:52px;height:52px;object-fit:contain;border:1px solid #eee;border-radius:8px">
                <?php endif; ?>
                <input type="file" name="logo" accept="image/*" class="form-control" id="logoInput">
              </div>
              <div class="form-text">JPG o PNG. Aparecerá en facturas y bouchers.</div>
            </div>
            <div class="col-md-4">
              <label class="form-label">Tipo de documento</label>
              <select name="document_type" class="form-select">
                <?php foreach (['NIT', 'CC', 'CE', 'OTRO'] as $dt): ?>
                  <option value="<?= $dt ?>" <?= ($empresa['document_type'] ?? 'NIT') === $dt ? 'selected' : '' ?>><?= $dt ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Número de documento</label>
              <input type="text" name="document_number" class="form-control" value="<?= esc($empresa['document_number'] ?? '') ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Teléfono</label>
              <input type="text" name="phone" class="form-control" value="<?= esc($empresa['phone'] ?? '') ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control" value="<?= esc($empresa['email'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Dirección</label>
              <input type="text" name="address" class="form-control" value="<?= esc($empresa['address'] ?? '') ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label">Ciudad</label>
              <input type="text" name="city" class="form-control" value="<?= esc($empresa['city'] ?? '') ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label">País</label>
              <input type="text" name="country" class="form-control" value="<?= esc($empresa['country'] ?? 'Colombia') ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Moneda</label>
              <select name="currency" class="form-select">
                <?php foreach (['COP' => 'COP - Peso colombiano', 'USD' => 'USD - Dólar'] as $code => $label): ?>
                  <option value="<?= $code ?>" <?= ($empresa['currency'] ?? 'COP') === $code ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Régimen tributario</label>
              <input type="text" name="tax_regime" class="form-control" value="<?= esc($empresa['tax_regime'] ?? '') ?>" placeholder="Responsable de IVA">
            </div>
            <div class="col-md-4">
              <label class="form-label">Resolución DIAN</label>
              <input type="text" name="resolution" class="form-control" value="<?= esc($empresa['resolution'] ?? '') ?>">
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card border-0 shadow-sm">
        <div class="card-header border-0 bg-transparent py-3"><h6 class="fw-800 mb-0">Parámetros</h6></div>
        <div class="card-body pt-0">
          <div class="mb-3 form-check form-switch">
            <input class="form-check-input" type="checkbox" name="low_stock_alert" id="low_stock_alert" value="1"
                   <?= ($settings['low_stock_alert'] ?? '1') ? 'checked' : '' ?>>
            <label class="form-check-label" for="low_stock_alert">Alertas de stock mínimo</label>
          </div>
          <div class="mb-3">
            <label class="form-label small" for="low_stock_threshold">Umbral de stock mínimo (unidades)</label>
            <input type="number" min="0" step="1" name="low_stock_threshold" id="low_stock_threshold"
                   class="form-control" value="<?= (int) ($settings['low_stock_threshold'] ?? 15) ?>">
            <div class="form-text">Notifica productos con stock desde 0 hasta este valor.</div>
          </div>
          <div class="mb-3 form-check form-switch">
            <input class="form-check-input" type="checkbox" name="enable_credit_sales" id="enable_credit_sales" value="1"
                   <?= ($settings['enable_credit_sales'] ?? '1') ? 'checked' : '' ?>>
            <label class="form-check-label" for="enable_credit_sales">Permitir ventas a crédito</label>
          </div>
          <div class="mb-3 form-check form-switch">
            <input class="form-check-input" type="checkbox" name="require_customer" id="require_customer" value="1"
                   <?= ($settings['require_customer'] ?? '0') ? 'checked' : '' ?>>
            <label class="form-check-label" for="require_customer">Obligar selección de cliente en venta</label>
          </div>
        </div>
      </div>

      <div class="card border-0 shadow-sm mt-3">
        <div class="card-header border-0 bg-transparent py-3"><h6 class="fw-800 mb-0">Numeraciones</h6></div>
        <div class="card-body pt-0">
          <?php foreach ($series as $s): ?>
            <div class="mb-3">
              <label class="form-label small"><?= esc($s['name']) ?></label>
              <div class="input-group">
                <input type="text" name="series[<?= (int) $s['id'] ?>]" class="form-control"
                       value="<?= esc($s['prefix']) ?>" placeholder="FAC-">
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="d-grid mt-3">
        <button type="submit" class="btn btn-primary">Guardar configuración</button>
      </div>
    </div>
  </div>
<?= form_close() ?>

<?= $this->section('scripts') ?>
<script>
  document.getElementById('logoInput').addEventListener('change', function () {
    if (this.files && this.files[0]) {
      var prev = document.getElementById('logoPrev');
      prev.src = URL.createObjectURL(this.files[0]);
      prev.style.display = 'inline-block';
    }
  });
</script>
<?= $this->endSection() ?>
<?= $this->endSection() ?>