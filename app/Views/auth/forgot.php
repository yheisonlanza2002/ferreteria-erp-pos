<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<div class="ui-auth-head">
  <span class="ui-auth-brand">
    <span class="ui-auth-brand__mark">
      <img src="<?= base_url('assets/images/logo.png') ?>" alt="<?= esc($empresa['name'] ?? 'Ferretería') ?>">
    </span>
  </span>
  <h1 class="ui-auth-head__title">Recuperar contraseña</h1>
  <p class="ui-auth-head__lead">Te enviaremos un enlace para restablecerla.</p>
</div>

<?= form_open('forgot-password', ['autocomplete' => 'off', 'class' => 'ui-auth-form']) ?>
  <div class="form-group mb-3">
    <label class="form-label" for="email">Correo electrónico</label>
    <div class="ui-auth-field <?= isset($errors['email']) ? 'is-invalid' : '' ?>">
      <span class="ui-auth-field__icon">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg>
      </span>
      <input type="email" id="email" name="email" class="ui-auth-field__input" <?= isset($errors['email']) ? 'aria-invalid="true"' : '' ?>
             value="<?= esc(old('email')) ?>" placeholder="tucorreo@empresa.com" autocomplete="email" autofocus required>
    </div>
    <?php if (isset($errors['email'])): ?><div class="invalid-feedback d-block"><?= esc($errors['email']) ?></div><?php endif; ?>
  </div>

  <button type="submit" class="btn btn-primary w-100 ui-auth-submit">
    Enviar enlace
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
  </button>
<?= form_close() ?>

<div class="ui-auth-foot">
  <a href="<?= base_url('login') ?>" class="text-decoration-none d-inline-flex align-items-center gap-1">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
    Volver al inicio de sesión
  </a>
</div>
<?= $this->endSection() ?>