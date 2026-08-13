<!doctype html>
<html lang="es" data-bs-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title><?= esc($title ?? 'Iniciar sesión') ?> | <?= esc($empresa['name'] ?? 'Ferretería') ?></title>
  <script>
    /* Aplica el mismo tema que el panel (oscuro/claro) antes de pintar */
    (function () {
      try {
        var s = JSON.parse(localStorage.getItem('sistema-ui') || '{}');
        var root = document.documentElement;
        if (s.theme === 'dark') { root.setAttribute('data-bs-theme', 'dark'); }
        if (s.accent) { root.style.setProperty('--ui-primary', s.accent); root.style.setProperty('--bs-primary', s.accent); }
      } catch (e) {}
    })();
  </script>
  <link rel="shortcut icon" href="<?= base_url('assets/images/favicon.ico') ?>" />
  <link rel="stylesheet" href="<?= base_url('assets/css/core/libs.min.css') ?>" />
  <link rel="stylesheet" href="<?= base_url('assets/css/hope-ui.min.css?v=1.0.3') ?>" />
  <link rel="stylesheet" href="<?= base_url('assets/css/custom.min.css?v=1.0.3') ?>" />
  <link rel="stylesheet" href="<?= base_url('assets/css/sistema.css?v=3.16.0') ?>" />
</head>
<body class="ui-auth-page">
  <main class="ui-auth">
    <div class="ui-auth-card">
      <?= view('layouts/partials/flash_messages') ?>
      <?= $this->renderSection('content') ?>
    </div>
  </main>

  <script src="<?= base_url('assets/js/core/libs.min.js') ?>"></script>
  <script src="<?= base_url('assets/js/core/external.min.js') ?>"></script>
  <script src="<?= base_url('assets/js/hope-ui.js') ?>" defer></script>
</body>
</html>