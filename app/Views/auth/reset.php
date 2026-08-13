<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<div class="ui-auth-head">
  <span class="ui-auth-brand">
    <span class="ui-auth-brand__mark">
      <img src="<?= base_url('assets/images/logo.png') ?>" alt="<?= esc($empresa['name'] ?? 'Ferretería') ?>">
    </span>
  </span>
  <h1 class="ui-auth-head__title">Nueva contraseña</h1>
  <p class="ui-auth-head__lead">Elige una contraseña segura para tu cuenta.</p>
</div>

<?= form_open('reset-password', ['autocomplete' => 'off', 'class' => 'ui-auth-form']) ?>
  <input type="hidden" name="token" value="<?= esc($token) ?>">

  <div class="form-group mb-3">
    <label class="form-label" for="password">Nueva contraseña</label>
    <div class="ui-auth-field <?= isset($errors['password']) ? 'is-invalid' : '' ?>">
      <span class="ui-auth-field__icon">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
      </span>
      <input type="password" id="password" name="password" class="ui-auth-field__input" <?= isset($errors['password']) ? 'aria-invalid="true"' : '' ?>
             placeholder="Mínimo 6 caracteres" autocomplete="new-password" autofocus required>
    </div>
    <?php if (isset($errors['password'])): ?><div class="invalid-feedback d-block"><?= esc($errors['password']) ?></div><?php endif; ?>
  </div>

  <div class="form-group mb-3">
    <label class="form-label" for="password_confirm">Confirmar contraseña</label>
    <div class="ui-auth-field <?= isset($errors['password_confirm']) ? 'is-invalid' : '' ?>">
      <span class="ui-auth-field__icon">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12l2 2 4-4"/><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
      </span>
      <input type="password" id="password_confirm" name="password_confirm" class="ui-auth-field__input" <?= isset($errors['password_confirm']) ? 'aria-invalid="true"' : '' ?>
             placeholder="Repite la contraseña" autocomplete="new-password" required>
    </div>
    <?php if (isset($errors['password_confirm'])): ?><div class="invalid-feedback d-block"><?= esc($errors['password_confirm']) ?></div><?php endif; ?>
  </div>

  <button type="submit" class="btn btn-primary w-100 ui-auth-submit">
    Guardar contraseña
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
  </button>
<?= form_close() ?>

<div class="ui-auth-foot">
  <a href="<?= base_url('login') ?>" class="text-decoration-none d-inline-flex align-items-center gap-1">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
    Volver al inicio de sesión
  </a>
</div>
<?= $this->endSection() ?>