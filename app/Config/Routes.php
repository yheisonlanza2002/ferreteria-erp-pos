<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// ---------- Autenticación ----------
$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::authenticate');
$routes->get('logout', 'Auth::logout');

// Recuperación de contraseña (acceso público)
$routes->get('forgot-password', 'Auth::forgotPassword');
$routes->post('forgot-password', 'Auth::forgotSend');
$routes->get('reset-password/(:segment)', 'Auth::resetForm/$1');
$routes->post('reset-password', 'Auth::resetUpdate');

// ---------- Portal de clientes (acceso público) ----------
$routes->group('portal', static function ($routes) {
    $routes->get('/', 'Portal::login');
    $routes->post('/', 'Portal::authenticate');
    $routes->get('mi-cuenta', 'Portal::dashboard');
    $routes->post('salir', 'Portal::logout');
    $routes->get('salir', 'Portal::logout');
});

$routes->get('/', 'Dashboard::index', ['filter' => 'auth']);

// ---------- FASE 1: Usuarios, Roles, Configuración ----------
$routes->group('usuarios', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Usuarios::index');
    $routes->get('nuevo', 'Usuarios::create');
    $routes->post('guardar', 'Usuarios::store');
    $routes->get('editar/(:num)', 'Usuarios::edit/$1');
    $routes->post('actualizar/(:num)', 'Usuarios::update/$1');
    $routes->post('eliminar/(:num)', 'Usuarios::delete/$1');
});

$routes->group('roles', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Roles::index');
    $routes->get('permisos/(:num)', 'Roles::permissions/$1');
    $routes->post('actualizar-permisos/(:num)', 'Roles::updatePermissions/$1');
});

$routes->group('configuracion', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Configuracion::index');
    $routes->post('guardar', 'Configuracion::store');
});

// ---------- FASE 2: Catálogo ----------
$routes->group('productos', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Productos::index');
    $routes->get('nuevo', 'Productos::create');
    $routes->post('guardar', 'Productos::store');
    $routes->get('editar/(:num)', 'Productos::edit/$1');
    $routes->post('actualizar/(:num)', 'Productos::update/$1');
    $routes->post('eliminar/(:num)', 'Productos::delete/$1');
});

$routes->group('categorias', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Categorias::index');
    $routes->get('crear', 'Categorias::create');
    $routes->post('guardar', 'Categorias::store');
    $routes->get('editar/(:num)', 'Categorias::edit/$1');
    $routes->post('actualizar/(:num)', 'Categorias::update/$1');
    $routes->post('eliminar/(:num)', 'Categorias::delete/$1');
});

$routes->group('marcas', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Marcas::index');
    $routes->get('crear', 'Marcas::create');
    $routes->post('guardar', 'Marcas::store');
    $routes->get('editar/(:num)', 'Marcas::edit/$1');
    $routes->post('actualizar/(:num)', 'Marcas::update/$1');
    $routes->post('eliminar/(:num)', 'Marcas::delete/$1');
});

$routes->group('unidades', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Unidades::index');
    $routes->get('crear', 'Unidades::create');
    $routes->post('guardar', 'Unidades::store');
    $routes->get('editar/(:num)', 'Unidades::edit/$1');
    $routes->post('actualizar/(:num)', 'Unidades::update/$1');
    $routes->post('eliminar/(:num)', 'Unidades::delete/$1');
});

$routes->group('impuestos', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Impuestos::index');
    $routes->get('nuevo', 'Impuestos::create');
    $routes->post('guardar', 'Impuestos::store');
    $routes->get('editar/(:num)', 'Impuestos::edit/$1');
    $routes->post('actualizar/(:num)', 'Impuestos::update/$1');
    $routes->post('eliminar/(:num)', 'Impuestos::delete/$1');
});

// ---------- FASE 3: Inventario ----------
$routes->group('bodegas', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Bodegas::index');
    $routes->get('crear', 'Bodegas::create');
    $routes->post('guardar', 'Bodegas::store');
    $routes->get('editar/(:num)', 'Bodegas::edit/$1');
    $routes->post('actualizar/(:num)', 'Bodegas::update/$1');
    $routes->post('eliminar/(:num)', 'Bodegas::delete/$1');
});

$routes->group('inventario', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Inventario::index');
    $routes->get('entrada', 'Inventario::entradaForm');
    $routes->post('entrada', 'Inventario::storeEntrada');
    $routes->get('salida', 'Inventario::salidaForm');
    $routes->post('salida', 'Inventario::storeSalida');
    $routes->get('ajuste', 'Inventario::ajusteForm');
    $routes->post('ajuste', 'Inventario::storeAjuste');
    $routes->get('transferencia', 'Inventario::transferenciaForm');
    $routes->post('transferencia', 'Inventario::storeTransferencia');
    $routes->get('stock/(:num)/(:num)', 'Inventario::stockJson/$1/$2');
    $routes->get('kardex/(:num)', 'Inventario::kardex/$1');
});

// ---------- FASE 4: Ventas y Punto de venta ----------
$routes->group('pos', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Pos::index');
    $routes->get('buscar', 'Pos::buscar');
    $routes->post('alta-cliente', 'Pos::altaCliente');
    $routes->post('cobrar', 'Pos::cobrar');
});

$routes->group('ventas', ['filter' => 'auth'], static function ($routes) {
$routes->get('/', 'Ventas::index');
$routes->get('(:num)', 'Ventas::detalle/$1');
$routes->get('imprimir/(:num)', 'Ventas::imprimir/$1');
$routes->get('boucher/(:num)', 'Ventas::boucher/$1');
$routes->post('anular/(:num)', 'Ventas::anular/$1');
});

$routes->group('clientes', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Clientes::index');
    $routes->get('crear', 'Clientes::create');
    $routes->post('guardar', 'Clientes::store');
    $routes->get('editar/(:num)', 'Clientes::edit/$1');
    $routes->post('actualizar/(:num)', 'Clientes::update/$1');
    $routes->post('eliminar/(:num)', 'Clientes::delete/$1');
});

// ---------- FASE 5: Compras ----------
$routes->group('proveedores', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Proveedores::index');
    $routes->get('crear', 'Proveedores::create');
    $routes->post('guardar', 'Proveedores::store');
    $routes->get('editar/(:num)', 'Proveedores::edit/$1');
    $routes->post('actualizar/(:num)', 'Proveedores::update/$1');
    $routes->post('eliminar/(:num)', 'Proveedores::delete/$1');
    $routes->get('(:num)', 'Proveedores::detalle/$1');
    $routes->post('pagar', 'Proveedores::pagar');
});

$routes->group('ordenes-compra', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'OrdenesCompra::index');
    $routes->get('crear', 'OrdenesCompra::create');
    $routes->post('guardar', 'OrdenesCompra::store');
    $routes->get('editar/(:num)', 'OrdenesCompra::edit/$1');
    $routes->post('actualizar/(:num)', 'OrdenesCompra::update/$1');
    $routes->post('eliminar/(:num)', 'OrdenesCompra::delete/$1');
    $routes->post('aprobar/(:num)', 'OrdenesCompra::aprobar/$1');
    $routes->get('(:num)', 'OrdenesCompra::detalle/$1');
});

$routes->group('compras', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Compras::index');
    $routes->get('nueva', 'Compras::nueva');
    $routes->post('guardar', 'Compras::guardar');
    $routes->get('recibir/(:num)', 'Compras::recibir/$1');
    $routes->post('recepcion', 'Compras::recepcion');
    $routes->post('registrar-pago', 'Compras::registrarPago');
    $routes->get('imprimir/(:num)', 'Compras::imprimir/$1');
    $routes->get('(:num)', 'Compras::detalle/$1');
    $routes->post('anular/(:num)', 'Compras::anular/$1');
});

// ---------- FASE 6: Finanzas (caja y cuentas) ----------
$routes->group('caja', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Caja::index');
    $routes->post('abrir', 'Caja::abrir');
    $routes->post('movimiento', 'Caja::movimiento');
    $routes->post('cerrar', 'Caja::cerrar');
    $routes->get('(:num)', 'Caja::detalle/$1');
});

$routes->group('gastos', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Gastos::index');
    $routes->get('nuevo', 'Gastos::create');
    $routes->post('guardar', 'Gastos::store');
    $routes->get('editar/(:num)', 'Gastos::edit/$1');
    $routes->post('actualizar/(:num)', 'Gastos::update/$1');
    $routes->post('eliminar/(:num)', 'Gastos::delete/$1');
});

$routes->group('cuentas-cobrar', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'CuentasCobrar::index');
    $routes->get('(:num)', 'CuentasCobrar::detalle/$1');
    $routes->post('abonar', 'CuentasCobrar::abonar');
});

$routes->group('cuentas-pagar', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'CuentasPagar::index');
    $routes->get('(:num)', 'CuentasPagar::detalle/$1');
    $routes->post('abonar', 'CuentasPagar::abonar');
});

// ---------- FASE 7: Reportes ----------
$routes->group('reportes', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Reportes::index');
    $routes->get('ventas', 'Reportes::ventas');
    $routes->get('utilidad', 'Reportes::utilidad');
    $routes->get('inventario', 'Reportes::inventario');
    $routes->get('productos', 'Reportes::productos');
    $routes->get('compras', 'Reportes::compras');
    $routes->get('clientes', 'Reportes::clientes');
    $routes->get('caja', 'Reportes::caja');
});

// ---------- Reaprovisionamiento / sugerencia de compra ----------
$routes->group('reaprovisionar', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Reaprovisionar::index');
    $routes->post('generar', 'Reaprovisionar::generar');
});

// ---------- Rutas en construcción (Fases siguientes) ----------
$routes->group('devoluciones', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Devoluciones::index');
    $routes->get('nueva', 'Devoluciones::nueva');
    $routes->post('guardar', 'Devoluciones::guardar');
    $routes->get('(:num)', 'Devoluciones::detalle/$1');
});

// ---------- Cotizaciones ----------
$routes->group('cotizaciones', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Cotizaciones::index');
    $routes->get('nueva', 'Cotizaciones::nueva');
    $routes->post('guardar', 'Cotizaciones::guardar');
    $routes->get('imprimir/(:num)', 'Cotizaciones::imprimir/$1');
    $routes->post('aprobar/(:num)', 'Cotizaciones::aprobar/$1');
    $routes->post('rechazar/(:num)', 'Cotizaciones::rechazar/$1');
    $routes->get('(:num)', 'Cotizaciones::detalle/$1');
});
$routes->get('auditoria', 'Auditoria::index', ['filter' => 'auth']);

// Backups UI
$routes->group('backups', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Backups::index');
    $routes->post('crear', 'Backups::crear');
    $routes->post('upload', 'Backups::upload');
    $routes->get('download/(:any)', 'Backups::download/$1');
    $routes->post('restore/(:any)', 'Backups::restore/$1');
});