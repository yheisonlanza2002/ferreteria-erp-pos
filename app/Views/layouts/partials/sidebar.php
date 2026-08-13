<?php
    $uri      = service('uri');
    $segment1 = strtolower((string) $uri->getSegment(1));

    /* Iconos SVG (stroke = currentColor), uno por módulo */
    $ic = function (string $slug): string {
        $icons = [
            ''                 => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
            'pos'              => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>',
            'ventas'           => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
            'cotizaciones'     => '<path d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><polyline points="13 2 13 9 20 9"/>',
            'devoluciones'     => '<polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/>',
            'productos'        => '<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/>',
            'categorias'       => '<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/>',
            'marcas'           => '<circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/>',
            'unidades'         => '<path d="M3 21v-8m0-6V3m6 18v-5m0-8V3m6 18v-3m0-10V3m6 18v-8m0-6V3"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="13" x2="15" y2="13"/><line x1="15" y1="17" x2="18" y2="17"/>',
            'impuestos'        => '<line x1="19" y1="5" x2="5" y2="19"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/>',
            'inventario'       => '<polyline points="21 8 21 21 3 21 3 8"/><rect x="1" y="3" width="22" height="5"/><line x1="10" y1="12" x2="14" y2="12"/>',
            'bodegas'          => '<path d="M3 9l1-4h16l1 4"/><rect x="3" y="9" width="18" height="12" rx="1"/><line x1="9" y1="21" x2="9" y2="13"/><line x1="15" y1="21" x2="15" y2="13"/>',
            'compras'          => '<path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/>',
            'ordenes-compra'   => '<path d="M9 2H5a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-5-4z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><line x1="9" y1="12" x2="15" y2="12"/><line x1="9" y1="16" x2="13" y2="16"/>',
            'reaprovisionar'   => '<polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/>',
            'proveedores'      => '<rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
            'clientes'         => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
            'cuentas-cobrar'   => '<rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/>',
            'cuentas-pagar'    => '<line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>',
            'gastos'           => '<polyline points="23 18 13.5 8.5 8.5 13.5 1 6"/><polyline points="17 18 23 18 23 12"/>',
            'caja'             => '<path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4z"/>',
            'reportes'         => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
            'usuarios'         => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
            'roles'            => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
            'configuracion'    => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
            'auditoria'        => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
            'backups'          => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/>',
        ];
        return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . ($icons[$slug] ?? $icons['']) . '</svg>';
    };

    /* Ícono de sección (cabecera del acordeón) */
    $sectionIcon = [
        'Catálogo'                => 'productos',
        'Compras'                 => 'compras',
        'Inventario'              => 'inventario',
        'Ventas'                  => 'pos',
        'Clientes y finanzas'     => 'clientes',
        'Reportes'                => 'reportes',
        'Sistema'                 => 'configuracion',
    ];

    /* Ítem simple (sin sección): Dashboard y secciones de un solo módulo */
    $solo = function (string $label, string $href, string $perm, string $slug) use ($segment1, $ic) {
        if (! user_can($perm)) {
            return '';
        }
        $active = $slug === $segment1 ? ' active' : '';
        return '<li class="nav-item">'
             . '<a class="nav-link' . $active . '" href="' . $href . '" data-label="' . esc($label) . '">'
             . '<i class="icon">' . $ic($slug) . '</i>'
             . '<span class="item-name">' . esc($label) . '</span></a></li>';
    };

    /* Ítem dentro de un submenu colapsable (con mini-icon como el template) */
    $sub = function (string $label, string $href, string $perm, string $slug) use ($segment1, $ic) {
        if (! user_can($perm)) {
            return '';
        }
        $active = $slug === $segment1 ? ' active' : '';
        $mini   = esc(mb_substr($label, 0, 1, 'UTF-8'));
        return '<li class="nav-item">'
             . '<a class="nav-link' . $active . '" href="' . $href . '" data-label="' . esc($label) . '">'
             . '<i class="icon">' . $ic($slug) . '</i>'
             . '<i class="sidenav-mini-icon">' . $mini . '</i>'
             . '<span class="item-name">' . esc($label) . '</span></a></li>';
    };

    $slugify = function (string $s): string {
        $s = strtolower(trim($s));
        $s = preg_replace('/[^a-z0-9]+/', '-', $s);
        return trim($s, '-') ?: 'sec';
    };

    $sections = [
        'Catálogo'                   => [['Productos', 'productos', 'products.view', 'productos'], ['Categorías', 'categorias', 'categories.view', 'categorias'], ['Marcas', 'marcas', 'brands.view', 'marcas'], ['Unidades de medida', 'unidades', 'units.view', 'unidades'], ['Impuestos', 'impuestos', 'settings.view', 'impuestos']],
        'Compras'                    => [['Compras', 'compras', 'purchases.view', 'compras'], ['Órdenes de compra', 'ordenes-compra', 'purchase_orders.view', 'ordenes-compra'], ['Reaprovisionar', 'reaprovisionar', 'purchases.create', 'reaprovisionar'], ['Proveedores', 'proveedores', 'suppliers.view', 'proveedores']],
        'Inventario'                 => [['Inventario / Kardex', 'inventario', 'inventory.view', 'inventario'], ['Bodegas', 'bodegas', 'warehouses.view', 'bodegas']],
        'Ventas'                     => [['Punto de venta (POS)', 'pos', 'pos.access', 'pos'], ['Ventas / Facturas', 'ventas', 'sales.view', 'ventas'], ['Cotizaciones', 'cotizaciones', 'quotes.view', 'cotizaciones'], ['Devoluciones', 'devoluciones', 'returns.view', 'devoluciones']],
        'Clientes y finanzas'        => [['Clientes', 'clientes', 'customers.view', 'clientes'], ['Caja', 'caja', 'cash.view', 'caja'], ['Gastos', 'gastos', 'expenses.view', 'gastos'], ['Cuentas por cobrar', 'cuentas-cobrar', 'customers.view', 'cuentas-cobrar'], ['Cuentas por pagar', 'cuentas-pagar', 'suppliers.view', 'cuentas-pagar']],
        'Reportes'                   => [['Reportes', 'reportes', 'reports.view', 'reportes']],
        'Sistema'                    => [['Usuarios', 'usuarios', 'users.view', 'usuarios'], ['Roles y permisos', 'roles', 'roles.view', 'roles'], ['Configuración', 'configuracion', 'settings.view', 'configuracion'], ['Auditoría', 'auditoria', 'audit.view', 'auditoria'], ['Backups', 'backups', 'backups.create', 'backups']],
    ];
?>
<div class="iq-sidebar-overlay" id="iq-sidebar-overlay"></div>
<aside class="sidebar sidebar-default sidebar-white sidebar-base navs-rounded-all sidebar-hover sidebar-mini" id="uiSidebar">
  <div class="sidebar-header d-flex flex-column align-items-center">
    <a href="<?= base_url('/') ?>" class="navbar-brand justify-content-center">
      <div class="logo-main">
        <div class="logo-normal ui-brand-badge"><img src="<?= base_url('assets/images/logo.png') ?>" alt="logo" style="width: 100%; height: 100%; object-fit: contain;"></div>
        <div class="logo-mini ui-brand-badge"><?= esc(mb_substr($empresa['name'] ?? 'F', 0, 1, 'UTF-8')) ?></div>
      </div>
    </a>
    <div class="sidebar-toggle" data-toggle="sidebar" data-active="true">
      <i class="icon">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path d="M4.25 12.2744L19.25 12.2744" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
          <path d="M10.2998 18.2988L4.2498 12.2748L10.2998 6.24976" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
        </svg>
      </i>
    </div>
  </div>
  <div class="sidebar-body pt-0 data-scrollbar">
    <div class="sidebar-list">
      <ul class="navbar-nav iq-main-menu" id="sidebar-menu">
        <?= $solo('Dashboard', base_url('/'), 'dashboard.view', '') ?>
        <?php foreach ($sections as $title => $items): ?>
          <?php
              /* Filtrar ítems por permiso; si queda uno solo se muestra directo */
              $visibles = [];
              foreach ($items as $i) {
                  if (user_can($i[2])) { $visibles[] = $i; }
              }
              if (empty($visibles)) { continue; }

              if (count($visibles) === 1) {
                  $i = $visibles[0];
                  echo $solo($i[0], base_url($i[1]), $i[2], $i[3]);
                  continue;
              }

              $open = false;
              $html = '';
              foreach ($visibles as $i) {
                  if ($i[3] === $segment1) { $open = true; }
                  $html .= $sub($i[0], base_url($i[1]), $i[2], $i[3]);
              }
              $cid = $slugify($title);
              echo '<li class="nav-item">'
                 . '<a class="nav-link' . ($open ? ' active' : '') . '" data-bs-toggle="collapse" href="#menu-' . $cid . '" role="button" aria-expanded="' . ($open ? 'true' : 'false') . '" aria-controls="menu-' . $cid . '">'
                 . '<i class="icon">' . $ic($sectionIcon[$title] ?? $visibles[0][3]) . '</i>'
                 . '<span class="item-name">' . esc($title) . '</span>'
                 . '<i class="right-icon"><svg class="icon-18" xmlns="http://www.w3.org/2000/svg" width="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg></i>'
                 . '</a>'
                 . '<ul class="sub-nav collapse' . ($open ? ' show' : '') . '" id="menu-' . $cid . '" data-bs-parent="#sidebar-menu">' . $html . '</ul>'
                 . '</li>';
          ?>
        <?php endforeach ?>
      </ul>
    </div>
  </div>
</aside>