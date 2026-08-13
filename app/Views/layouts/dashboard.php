<!doctype html>
<html lang="es" dir="ltr" data-bs-theme="light" data-bs-theme-color="theme-color-default">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title><?= esc($title ?? 'Dashboard') ?> | <?= esc($empresa['name'] ?? 'Ferretería') ?></title>
  <link rel="shortcut icon" href="<?= base_url('assets/images/favicon.ico') ?>" />
  <script>
    /* Aplica tema / acento / sidebar guardados antes de pintar (evita parpadeo) */
    (function () {
      try {
        var s = JSON.parse(localStorage.getItem('sistema-ui') || '{}');
        var root = document.documentElement;
        if (s.theme === 'dark') { root.setAttribute('data-bs-theme', 'dark'); }
        if (s.accent) { root.style.setProperty('--ui-primary', s.accent); root.style.setProperty('--bs-primary', s.accent); }
        /* Estado "pinned" del sidebar: se aplica como atributo en <html> para
           que el CSS pueda posicionar el main-content antes del JS. Solo
           en desktop (>= 1200px). */
        if (s.sidebarPinned === true && window.innerWidth >= 1200) {
          root.setAttribute('data-sidebar-pinned', 'true');
        }
      } catch (e) {}
    })();
  </script>
  <link rel="stylesheet" href="<?= base_url('assets/css/core/libs.min.css') ?>" />
  <link rel="stylesheet" href="<?= base_url('assets/css/hope-ui.min.css?v=4.0.0') ?>" />
  <link rel="stylesheet" href="<?= base_url('assets/css/custom.min.css?v=4.0.0') ?>" />
  <link rel="stylesheet" href="<?= base_url('assets/css/sistema.css?v=3.18.0') ?>" />
  <style>.cursor-pointer { cursor: pointer; } .footer { position: relative; } .footer .github-center { position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%); display: inline-flex; align-items: center; justify-content: center; }</style>
  <?= $this->renderSection('styles') ?>
</head>
<body class="ui-sidebar-ready">

  <span id="top" class="d-block position-absolute" style="top:0"></span>

  <!-- loader Start -->
  <div id="loading">
    <div class="loader simple-loader">
      <div class="loader-body"></div>
    </div>
  </div>
  <!-- loader END -->

  <?= view('layouts/partials/sidebar') ?>

  <main class="main-content">
    <div class="position-relative iq-banner">
      <?= view('layouts/partials/header') ?>
    </div>

    <div class="container-fluid content-inner mt-n5 py-4">
      <?= view('layouts/partials/flash_messages') ?>
      <?= $this->renderSection('content') ?>
    </div>

    <footer class="footer">
      <div class="footer-body">
        <div class="left-panel">
          <?= esc($empresa['name'] ?? 'Ferretería') ?> &middot; Sistema ERP/POS v1.0
        </div>
        <div class="right-panel d-flex align-items-center gap-3 flex-wrap">
          <a href="#" data-bs-toggle="modal" data-bs-target="#modalTerminos" class="text-decoration-none">Términos y condiciones</a>
          <span role="button" data-bs-toggle="modal" data-bs-target="#modalDerechos" class="cursor-pointer" title="Ver derechos de autor">
            &copy; <?= date('Y') ?> LanzaTechDynamics
          </span>
        </div>
      </div>
      <a href="https://yheisonlanza2002.github.io/yheisonlanza2002/" target="_blank" rel="noopener" class="github-center text-decoration-none" title="Ver proyectos de Yheison Lanza en GitHub">
        <svg class="icon-16" width="16" height="16" viewBox="0 0 16 16" fill="currentColor" xmlns="http://www.w3.org/2000/svg"><path d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82.64-.18 1.32-.27 2-.27.68 0 1.36.09 2 .27 1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.01 8.01 0 0 0 16 8c0-4.42-3.58-8-8-8z"/></svg>
      </a>
    </footer>

    <div class="modal fade" id="modalTerminos" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header d-flex align-items-start">
            <div>
              <h5 class="modal-title">Términos y condiciones</h5>
              <span class="small text-muted">Licencia de uso interno del sistema</span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
          </div>
          <div class="modal-body">
            <p>La empresa <?= esc($empresa['name'] ?? 'la empresa') ?> hace uso del sistema bajo una <strong>licencia de uso interno</strong>. Al operar este sistema de gestión, usted acepta los siguientes términos:</p>
            <ol class="mb-0">
              <li><strong>Uso autorizado:</strong> el acceso está restringido al personal autorizado de <?= esc($empresa['name'] ?? 'la empresa') ?> para fines exclusivamente operativos.</li>
              <li><strong>Confidencialidad:</strong> la información comercial, de clientes y de proveedores es confidencial y no debe divulgarse.</li>
              <li><strong>Integridad de la información:</strong> el usuario es responsable de la veracidad de los datos que registra (ventas, compras, inventario y finanzas).</li>
              <li><strong>Registro de actividades:</strong> todas las operaciones quedan registradas con fines de auditoría y control interno.</li>
              <li><strong>Responsabilidad:</strong> cada usuario es responsable del uso de sus credenciales de acceso.</li>
              <li><strong>Prohibición de venta o cesión:</strong> el sistema no puede venderse, cederse ni transferirse a terceros; su uso se limita a esta licencia interna, según lo estipulado en el <a href="<?= base_url('contratos/contrato-entrega.pdf') ?>" target="_blank">contrato de entrega</a>.</li>
            </ol>
            <hr>
            <p class="small mb-0">Las condiciones completas, vigencia y restricciones quedan estipuladas en el contrato de entrega. <a href="<?= base_url('contratos/contrato-entrega.pdf') ?>" target="_blank">Ver contrato (PDF)</a>.</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Entendido</button>
          </div>
        </div>
      </div>
    </div>

    <div class="modal fade" id="modalDerechos" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header d-flex align-items-start">
            <div>
              <h5 class="modal-title">Derechos de autor</h5>
              <span class="small text-muted">&copy; <?= date('Y') ?> Software&nbsp;&middot;&nbsp;ERP/POS&nbsp;v1.0</span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
          </div>
          <div class="modal-body">
            <p>Este software y todo su contenido (código, interfaz, diseño y documentación) son de <strong>propiedad exclusiva de LanzaTechDynamics</strong> y cuentan con <strong>derechos de autor</strong> creados por <strong>Yheison Lanza</strong>.</p>
            <p>Queda prohibido vender, copiar, ceder o redistribuir el software sin autorización escrita. Su uso por parte de <?= esc($empresa['name'] ?? 'la empresa') ?> se limita a una <strong>licencia de uso interno</strong> conforme al contrato de entrega.</p>
            <p class="small mb-0">&copy; <?= date('Y') ?> LanzaTechDynamics — Todos los derechos reservados. <a href="<?= base_url('contratos/contrato-entrega.pdf') ?>" target="_blank">Ver contrato (PDF)</a>.</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Entendido</button>
          </div>
        </div>
      </div>
    </div>
  </main>

  <?= view('layouts/partials/customizer') ?>

  <a class="btn btn-fixed-end btn-warning btn-icon btn-back-to-top" href="#top" id="back-to-top" aria-label="Volver arriba">
    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="19" x2="12" y2="5"/><polyline points="5 12 12 5 19 12"/></svg>
  </a>

  <script src="<?= base_url('assets/js/core/libs.min.js') ?>"></script>
  <script src="<?= base_url('assets/js/core/external.min.js') ?>"></script>
  <script src="<?= base_url('assets/js/hope-ui.js?v=4.0.0') ?>"></script>
  <script src="<?= base_url('assets/js/setting.js?v=1.2.0') ?>"></script>
  <script src="<?= base_url('assets/js/sistema.js?v=3.4.0') ?>"></script>
  <?= $this->renderSection('scripts') ?>
</body>
</html>