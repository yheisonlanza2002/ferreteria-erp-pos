<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<div class="ui-auth-head">
  <span class="ui-auth-brand">
    <span class="ui-auth-brand__mark">
      <img src="<?= base_url('assets/images/logo.png') ?>" alt="<?= esc($empresa['name'] ?? 'Ferretería') ?>">
    </span>
  </span>
  <h1 class="ui-auth-head__title">Iniciar sesión</h1>
  <p class="ui-auth-head__lead">Ingresa tus credenciales para continuar.</p>
</div>

<?= form_open('login', ['autocomplete' => 'off', 'class' => 'ui-auth-form']) ?>
<div class="form-group mb-3">
  <label class="form-label" for="identity">Usuario o correo electrónico</label>
  <div class="ui-auth-field <?= isset($errors['identity']) ? 'is-invalid' : '' ?>">
    <span class="ui-auth-field__icon">
      <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
    </span>
    <input type="text" id="identity" name="identity" class="ui-auth-field__input" <?= isset($errors['identity']) ? 'aria-invalid="true"' : '' ?>
           value="<?= esc(old('identity')) ?>" placeholder="admin" autocomplete="username" autofocus required>
  </div>
  <?php if (isset($errors['identity'])): ?><div class="invalid-feedback d-block"><?= esc($errors['identity']) ?></div><?php endif; ?>
</div>

<div class="form-group mb-3">
  <label class="form-label" for="password">Contraseña</label>
  <div class="ui-auth-field <?= isset($errors['password']) ? 'is-invalid' : '' ?>">
    <span class="ui-auth-field__icon">
      <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
    </span>
    <input type="password" id="password" name="password" class="ui-auth-field__input ui-auth-pw" <?= isset($errors['password']) ? 'aria-invalid="true"' : '' ?>
           placeholder="••••••••" autocomplete="current-password" required>
    <button type="button" class="ui-auth-pw-toggle" tabindex="-1" aria-label="Mostrar contraseña">
      <svg class="ic-eye" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4 7 11 7 11-7 11-7-4-7-11-7-11 7-11 7z"/><circle cx="12" cy="12" r="3"/></svg>
      <svg class="ic-eye-off" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="display:none"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
    </button>
  </div>
  <?php if (isset($errors['password'])): ?><div class="invalid-feedback d-block"><?= esc($errors['password']) ?></div><?php endif; ?>
</div>

  <button type="submit" class="btn btn-primary w-100 ui-auth-submit">
    Iniciar sesión
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
  </button>
<?= form_close() ?>

<div class="ui-auth-links">
  <a href="<?= base_url('forgot-password') ?>">¿Olvidaste tu contraseña?</a>
  <span class="ui-auth-links__sep"></span>
  <a href="<?= base_url('portal') ?>">Portal de clientes</a>
</div>

<div class="ui-auth-foot">
  <span class="ui-shield">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
  </span>
  Acceso restringido al personal autorizado.
</div>

<script>
  (function () {
    var btn = document.querySelector('.ui-auth-pw-toggle');
    var input = document.querySelector('.ui-auth-pw');
    if (!btn || !input) return;
    btn.addEventListener('click', function () {
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.querySelector('.ic-eye').style.display = show ? 'none' : 'block';
      btn.querySelector('.ic-eye-off').style.display = show ? 'block' : 'none';
      input.focus();
    });
  })();
</script>
<?= $this->endSection() ?>
