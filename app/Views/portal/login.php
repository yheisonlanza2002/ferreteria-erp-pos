<?= $this->extend('layouts/portal') ?>

<?= $this->section('content') ?>
<main class="ui-auth">
  <div class="ui-auth-card">
    <div class="ui-auth-head">
      <span class="ui-auth-brand">
        <span class="ui-auth-brand__mark">
          <img src="<?= base_url('assets/images/logo.png') ?>" alt="<?= esc($empresa['name'] ?? 'Ferretería') ?>">
        </span>
      </span>
      <h1 class="ui-auth-head__title">Portal de clientes</h1>
      <p class="ui-auth-head__lead">Consulta tus deudas y facturas pendientes.</p>
    </div>

    <?= form_open('portal', ['autocomplete' => 'off', 'class' => 'ui-auth-form']) ?>
      <div class="form-group mb-3">
        <label class="form-label" for="document_number">Documento (cédula / NIT)</label>
        <div class="ui-auth-field <?= isset($errors['document_number']) ? 'is-invalid' : '' ?>">
          <span class="ui-auth-field__icon">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
          </span>
          <input type="text" id="document_number" name="document_number" class="ui-auth-field__input" <?= isset($errors['document_number']) ? 'aria-invalid="true"' : '' ?>
                 value="<?= esc(old('document_number')) ?>" placeholder="123456789" autocomplete="off" autofocus required>
        </div>
        <?php if (isset($errors['document_number'])): ?><div class="invalid-feedback d-block"><?= esc($errors['document_number']) ?></div><?php endif; ?>
      </div>

      <button type="submit" class="btn btn-primary w-100 ui-auth-submit">
        Consultar mi cuenta
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
      </button>
    <?= form_close() ?>

    <div class="ui-auth-foot">
      <a href="<?= base_url('login') ?>" class="text-decoration-none d-inline-flex align-items-center gap-1">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
        Acceso del personal
      </a>
    </div>
  </div>
</main>
<?= $this->endSection() ?>