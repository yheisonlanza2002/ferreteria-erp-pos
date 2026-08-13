<?php
    $uri      = service('uri');
    $seg      = strtolower((string) $uri->getSegment(1));

    $parent = [
        'pos' => 'Ventas', 'ventas' => 'Ventas', 'cotizaciones' => 'Ventas', 'devoluciones' => 'Ventas',
        'productos' => 'Catálogo', 'categorias' => 'Catálogo', 'marcas' => 'Catálogo',
        'unidades' => 'Catálogo', 'impuestos' => 'Catálogo', 'inventario' => 'Catálogo', 'bodegas' => 'Catálogo',
        'compras' => 'Compras', 'ordenes-compra' => 'Compras', 'reaprovisionar' => 'Compras', 'proveedores' => 'Compras',
        'clientes' => 'Clientes y finanzas', 'cuentas-cobrar' => 'Clientes y finanzas',
        'cuentas-pagar' => 'Clientes y finanzas', 'caja' => 'Clientes y finanzas',
        'reportes' => 'Reportes',
        'usuarios' => 'Sistema', 'roles' => 'Sistema', 'configuracion' => 'Sistema',
        'auditoria' => 'Sistema', 'backups' => 'Sistema',
    ];

    $crumbs = [['Inicio', base_url('/')]];
    if ($seg !== '' && $seg !== 'dashboard') {
        if (isset($parent[$seg])) {
            $crumbs[] = [$parent[$seg], null];
        }
        $crumbs[] = [esc($title ?? 'Sección'), null];
    }

    /* Notificaciones ligeras: stock bajo + órdenes pendientes */
    $db  = db_connect();
    $notifCount = 0;
    $notifItems = [];
    $lowAlert     = ($settings['low_stock_alert'] ?? '1') === '1';
    $lowThreshold = max(0, (int) ($settings['low_stock_threshold'] ?? 15));
    if ($lowAlert && user_can('inventory.view')) {
        $n = (int) $db->query("SELECT COUNT(*) AS n FROM (
            SELECT ps.product_id
            FROM product_stock ps
            JOIN products p ON p.id = ps.product_id
            WHERE p.type = 'product' AND p.is_active = 1
            GROUP BY ps.product_id
            HAVING COALESCE(SUM(ps.quantity),0) <= (
                CASE WHEN MAX(p.min_stock) > 0 THEN MAX(p.min_stock) ELSE {$lowThreshold} END
            )
        ) t")->getRow()->n;
        if ($n > 0) {
            $notifCount += $n;
            $notifItems[] = ['icon' => 'stock', 'text' => $n . ' producto(s) con stock bajo (0-' . $lowThreshold . ')', 'href' => base_url('inventario')];
        }
    }
    if (user_can('purchase_orders.view')) {
        $n = (int) $db->query("SELECT COUNT(*) AS n FROM purchase_orders WHERE status = 'pending'")->getRow()->n;
        if ($n > 0) {
            $notifCount += $n;
            $notifItems[] = ['icon' => 'oc', 'text' => $n . ' orden(es) de compra pendiente(s)', 'href' => base_url('ordenes-compra')];
        }
    }
?>
<!--Nav Start-->
<nav class="nav navbar navbar-expand-xl navbar-light iq-navbar">
  <div class="container-fluid navbar-inner">
    <a href="<?= base_url('/') ?>" class="navbar-brand d-xl-none">
      <h5 class="logo-title"><?= esc($empresa['name'] ?? 'Ferretería') ?></h5>
    </a>
    <div class="sidebar-toggle d-xl-none" data-toggle="sidebar" data-active="true">
      <i class="icon">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path d="M4.25 12.2744L19.25 12.2744" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
          <path d="M10.2998 18.2988L4.2498 12.2748L10.2998 6.24976" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
        </svg>
      </i>
    </div>

    <div class="ui-appbar-search">
      <svg class="ui-appbar-search__icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="11.7669" cy="11.7666" r="8.98856"/><path d="M18.0186 18.4851L21.5426 22"/>
      </svg>
      <input type="search" class="ui-appbar-search__input" id="uiGlobalSearch" placeholder="Buscar módulo, producto, cliente…" autocomplete="off">
      <button type="button" class="ui-appbar-search__clear" id="uiGlobalSearchClear" aria-label="Borrar búsqueda" style="display:none">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
      <kbd class="ui-appbar-search__kbd">/</kbd>
      <div class="ui-search-results" id="uiSearchResults"></div>
    </div>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon">
        <span class="mt-2 navbar-toggler-bar bar1"></span>
        <span class="navbar-toggler-bar bar2"></span>
        <span class="navbar-toggler-bar bar3"></span>
      </span>
    </button>

    <div class="collapse navbar-collapse" id="navbarSupportedContent">
      <ul class="mb-2 navbar-nav ms-auto align-items-center navbar-list mb-lg-0 ui-appbar-actions">

        <?php if (user_can('pos.access')): ?>
        <li class="nav-item d-none d-lg-flex ui-appbar-quick">
          <a href="<?= base_url('pos') ?>" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-2 ui-quick-btn">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
            Nueva venta
          </a>
        </li>
        <?php endif; ?>

        <li class="ui-appbar-divider d-none d-lg-block" aria-hidden="true"></li>

        <li class="nav-item">
          <button type="button" class="ui-theme-switch" id="uiThemeToggle" aria-label="Cambiar tema" title="Cambiar tema (Claro/Oscuro)">
            <span class="ui-theme-switch__track">
              <span class="ui-theme-switch__thumb">
                <svg class="ic-sun" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><line x1="12" y1="2" x2="12" y2="5"/><line x1="12" y1="19" x2="12" y2="22"/><line x1="2" y1="12" x2="5" y2="12"/><line x1="19" y1="12" x2="22" y2="12"/><line x1="4.2" y1="4.2" x2="6.3" y2="6.3"/><line x1="17.7" y1="17.7" x2="19.8" y2="19.8"/><line x1="4.2" y1="19.8" x2="6.3" y2="17.7"/><line x1="17.7" y1="6.3" x2="19.8" y2="4.2"/></svg>
                <svg class="ic-moon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
              </span>
            </span>
            <span class="ui-theme-switch__label"><span class="lbl-light">Claro</span><span class="lbl-dark">Oscuro</span></span>
          </button>
        </li>

        <li class="nav-item dropdown ui-appbar-dd">
          <a href="#" class="ui-appbar-btn ui-appbar-btn--notif position-relative" id="notification-drop" data-bs-toggle="dropdown" aria-expanded="false" title="Notificaciones">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
              <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
              <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
            </svg>
            <?php if ($notifCount > 0): ?><span class="ui-notif-count"><?= $notifCount ?></span><?php endif; ?>
          </a>
          <div class="p-0 sub-drop dropdown-menu dropdown-menu-end ui-notif-dropdown" aria-labelledby="notification-drop">
            <div class="m-0 shadow-none card">
              <div class="py-3 card-header d-flex justify-content-between align-items-center bg-primary rounded-top">
                <div class="header-title">
                  <h5 class="mb-0 text-white">Notificaciones</h5>
                </div>
                <?php if ($notifCount > 0): ?><span class="badge bg-white text-primary"><?= $notifCount ?></span><?php endif; ?>
              </div>
              <div class="p-0 card-body ui-notif-body">
                <?php if (empty($notifItems)): ?>
                  <div class="px-3 py-5 text-center text-muted small ui-empty">
                    <div class="ui-empty__icon mx-auto mb-2">
                      <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M19.77 11.65A4 4 0 0 1 18.7 8.8V8.4a7 7 0 0 0-1.6-4 6.5 6.5 0 0 0-4.8-2.4h-.9a6.6 6.6 0 0 0-4.8 2.5A7 7 0 0 0 5.3 8.4v.4a4 4 0 0 1-1 2.85A4 4 0 0 0 3.5 14a4 4 0 0 0 .85 2.4 5.5 5.5 0 0 0 2.9 1.4 38 38 0 0 0 4.75.25 38 38 0 0 0 4.75-.25 5.5 5.5 0 0 0 2.9-1.4A4 4 0 0 0 20.5 14a4 4 0 0 0-.7-2.35Z"/><path d="M14 19.2a5 5 0 0 1-4 0"/></svg>
                    </div>
                    No tienes notificaciones pendientes.
                  </div>
                <?php else: ?>
                  <?php foreach ($notifItems as $ni): ?>
                    <a href="<?= $ni['href'] ?>" class="iq-sub-card ui-notif-item">
                      <div class="d-flex align-items-center">
                        <span class="p-2 avatar-40 rounded-pill bg-primary-subtle d-flex align-items-center justify-content-center fw-bold text-primary">
                          <?php if ($ni['icon'] === 'stock'): ?>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="21 8 21 21 3 21 3 8"/><rect x="1" y="3" width="22" height="5"/><line x1="10" y1="12" x2="14" y2="12"/></svg>
                          <?php else: ?>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 2H5a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-5-4z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/></svg>
                          <?php endif; ?>
                        </span>
                        <div class="ms-3 w-100">
                          <h6 class="mb-0 text-start iq-text"><?= esc($ni['text']) ?></h6>
                          <small class="text-muted-2">Toca para ver</small>
                        </div>
                      </div>
                    </a>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </li>

        <li class="nav-item dropdown ui-appbar-dd ui-appbar-dd--user">
          <a href="#" class="ui-user-chip" id="user-drop" data-bs-toggle="dropdown" aria-expanded="false" title="<?= esc($user['name'] ?? '') ?>">
            <span class="user-avatar"><?= esc(mb_substr($user['name'] ?? 'U', 0, 1, 'UTF-8')) ?></span>
          </a>
          <div class="dropdown-menu dropdown-menu-end sub-drop shadow-none ui-user-menu">
            <div class="ui-user-header">
              <span class="user-avatar user-avatar-lg mb-2"><?= esc(mb_substr($user['name'] ?? 'U', 0, 1, 'UTF-8')) ?></span>
              <div class="fw-800"><?= esc($user['name'] ?? '') ?></div>
              <small class="text-muted-2 d-block"><?= esc($user['role_name'] ?? '') ?></small>
              <small class="text-muted-2 d-block">@<?= esc($user['username'] ?? '') ?></small>
            </div>
            <hr class="dropdown-divider">
            <a class="dropdown-item" href="<?= base_url('/') ?>">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
              <span>Dashboard</span>
            </a>
            <a class="dropdown-item" href="<?= base_url('configuracion') ?>">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
              <span>Configuración</span>
            </a>
            <a class="dropdown-item" href="<?= base_url('auditoria') ?>">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
              <span>Auditoría</span>
            </a>
            <hr class="dropdown-divider">
            <a class="dropdown-item text-danger ui-logout" href="<?= base_url('logout') ?>">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
              <span>Cerrar sesión</span>
            </a>
          </div>
        </li>

      </ul>
    </div>
  </div>
</nav>
<!--Nav End-->

<!-- Nav Header Component Start -->
<div class="iq-navbar-header" style="height: 150px;">
  <div class="container-fluid iq-container">
    <div class="row">
      <div class="col-md-12">
        <div class="flex-wrap d-flex justify-content-between align-items-center">
          <div>
            <h1><?= esc($title ?? 'Dashboard') ?></h1>
            <p class="mb-0 ui-breadcrumb">
              <?php foreach ($crumbs as $i => $c): ?>
                <?php if ($i > 0): ?><span class="opacity-75 mx-1">/</span><?php endif; ?>
                <?php if (! empty($c[1])): ?><a class="ui-breadcrumb-link text-decoration-none" href="<?= $c[1] ?>"><?= $c[0] ?></a><?php else: ?><b><?= $c[0] ?></b><?php endif; ?>
              <?php endforeach; ?>
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="iq-header-img">
    <img src="<?= base_url('assets/images/dashboard/top-header.png') ?>" alt="header" class="theme-color-default-img img-fluid w-100 h-100 animated-scaleX">
  </div>
</div>
<!-- Nav Header Component End -->