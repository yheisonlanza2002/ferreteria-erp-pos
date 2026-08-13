# Ruta de Trabajo — Sistema ERP/POS Ferretería

> Sistema construido con **CodeIgniter 4.7** + base de datos **MySQL (ferreteria)** y la UI
> base **Hope UI** ubicada en la carpeta `plantilla iu/` (dashboard Bootstrap 5).

---

## Estado actual (lo que ya está hecho en esta sesión)

| Ítem | Detalle |
|---|---|
| `.env` | Configurado con la conexión a la base `ferreteria` (root, localhost:3306) y `app.baseURL = http://localhost/Ferreteria/public/`. |
| Migraciones | 36 archivos en `app/Database/Migrations/` → 36 tablas. Aplicadas vía `php spark migrate`. |
| Seeders | 9 archivos en `app/Database/Seeds/` (8 base + `AllSeeder`). Clientes, proveedores, productos y categorías de gasto se crean desde cada módulo del sistema. Ejecutar con `php spark db:seed App\Database\Seeds\AllSeeder`. |
| **Fase 1** | **AUTH + Dashboard + Usuarios + Roles/Permisos + Configuración** — funcional y verificada. Ver detalle en Fase 1. |
| **Fase 2** | **Catálogo completo** — Productos (unidad base + presentaciones), Categorías, Marcas, Unidades e Impuestos, con auditoría. Ver detalle en Fase 2. |
| **Fase 3** | **Inventario** — Kardex, entradas/salidas/ajustes, transferencias entre bodegas, CRUD Bodegas y alertas de stock. Ver detalle en Fase 3. |
| **Fase 4** | **Ventas / POS** — Punto de venta con carrito, presentaciones por unidad, pagos (efectivo/tarjeta/transferencia/crédito/mixto), numeración automática, CRUD Clientes y anulación de ventas. Ver detalle en Fase 4. |
| **Fase 5** | **Compras** — Proveedores, órdenes de compra con aprobación, recepción de mercancía, cuentas por pagar y pagos con caja. Ver detalle en Fase 5. |
| **Fase 6** | **Finanzas** — Caja (apertura, movimientos ingreso/egreso, cierre con arqueo) y cuentas por cobrar/pagar con abonos. Ver detalle en Fase 6. |
| Documentación | `docs/RUTA-DE-TRABAJO.md` (este archivo) y `docs/BASE-DE-DATOS.md`. |
| Comandos para recrear la BD | Ver sección "Comandos de base de datos" al final. |

**Credencial de prueba sembrada:**

| Usuario | Password | Rol |
|---|---|---|
| `admin` | `admin123` | Administrador |

> Los demás usuarios y el resto de datos (clientes, proveedores, productos, categorías) se crean dentro del sistema.

---

## Reglas generales del desarrollo

1. **Unidad base y conversiones (la regla de oro de la ferretería).**
   Todo producto tiene una `base_unit_id` (su unidad base: METRO, KG, UND…).
   El inventario se almacena SIEMPRE en unidades base (`product_stock.quantity`,
   `sale_items.base_quantity`, etc.). Las presentaciones se definen en `product_units`
   con un `factor` (cuántas unidades base equivalen a 1 de esa presentación).

   Ejemplo ya sembrado — Cable THW #12: base `M` (metro), presentación `RLL` rollo con
   `factor = 100`. Vender 7 metros descuenta `7` del stock; vender 1 rollo descuenta `100`.

2. **Todo movimiento es trazable.** Ninguna tabla financiera/de inventario se modifica
   "a mano": ventas → `sale_items` + `inventory_movements` + `sale_payments` + caja.
   Compras → `purchase_items` + `inventory_movements(entrada_compra)` + cuentas por pagar.

3. **Estructura por capas:**
   - `app/Controllers/*` → lógica de HTTP (delgado).
   - `app/Models/*` → acceso a datos.
   - `app/Services/*` → lógica de negocio reutilizable (venta, compra, caja, kardex…).
   - `app/Views/layouts/*` + `app/Views/modulos/*` → UI basada en Hope UI.
   - `app/Language/es/` → textos en español.

4. **Permisos por rol.** El filtro de autorización consulta `role_permissions` vía el slug
   `modulo.accion` (ej.: `sales.create`, `inventory.adjust`). Usar en cada controlador.

---

## Fases de desarrollo (en orden)

### FASE 1 — Base del sistema ✅ (completada)

- [x] **Login + logout** (sesión CI4, `password_verify`, filtro `AuthFilter`, CSRF activo).
- [x] **Layout principal** con sidebar + topbar basado en Hope UI (`app/Views/layouts/dashboard.php`, `public/assets/css/sistema.css`).
- [x] **CRUD de Usuarios** (`/usuarios`) con asignación de rol y contraseñas hash.
- [x] **Roles y Permisos** (`/roles` y `/roles/permisos/{id}`) — asignación por checkboxes.
- [x] **Configuración Empresa** (`/configuracion`) — empresa, parámetros y numeraciones.
- [x] **Dashboard inicial** (`/`) con KPIs: ventas/compras de hoy, stock bajo, por cobrar, productos más vendidos y ventas recientes.

> **Acceso:** `http://localhost/Ferreteria/public/` — usuario `admin` / `admin123` (o `vendedor` / `vendedor123`).
> **Ayuda:** `user_can('modulo.accion')` y `current_user()` en helpers (`app/Helpers/auth_helper.php`).

### FASE 2 — Catálogo ✅ (completada)

- [x] **CRUD Categorías, Marcas, Unidades de medida** (`/categorias`, `/marcas`, `/unidades`) con permiso `*.view` / `*.create` / `*.edit` / `*.delete`.
- [x] **CRUD Impuestos** (`/impuestos`) — `taxes` (IVA, exento…), permisos `settings.*`.
- [x] **CRUD Productos** (`/productos`) con búsqueda por código/nombre/código de barras, paginación y stock actual.
- [x] **Unidad base + presentaciones** (`product_units` con `factor`): filas dinámicas JS en el formulario; la unidad base es SIEMPRE la presentación predeterminada.
- [x] **Existencia inicial** al crear: fila en `product_stock` (bodega principal) + movimiento `ajuste_inicial` en `inventory_movements`.
- [x] **Auditoría** (`audit_logs`) en cada create/update/delete de catálogo (helpers `AuditModel::recordAction`).

> **Verificación HTTP (puerto 8090):** `/productos`, `/productos/nuevo`, `/productos/editar/{id}`, `/categorias` (+crear/editar), `/marcas`, `/unidades`, `/impuestos` → 200 con títulos correctos.
> POSTs de creación: `categorias/guardar`, `impuestos/guardar`, `productos/guardar` → 303 con datos correctos en `product_units`, `product_stock` y `inventory_movements`.

### FASE 3 — Inventario ✅ (completada)

- [x] **Kardex visible** (`/inventario`) — listado de movimientos con filtros (producto, bodega, tipo, rango de fechas), KPIs (existencias totales, productos en stock, stock bajo, bodegas) y paginación.
- [x] **Kardex por producto** (`/inventario/kardex/{id}`) con existencias totales y por bodega + historial de movimientos.
- [x] **Entradas y salidas manuales** (`/inventario/entrada`, `/inventario/salida`) con validación de stock en salidas.
- [x] **Ajustes** (`/inventario/ajuste`) — fija la existencia real; guarda el delta como movimiento `ajuste`.
- [x] **Transferencias entre bodegas** (`/inventario/transferencia`) — movimientos `transferencia_salida`/`transferencia_entrada` atómicos.
- [x] **CRUD Bodegas** (`/bodegas`) con bodega principal única (`is_main`).
- [x] **Alertas de stock mínimo** (KPI en inventario y dashboard usando `min_stock` o `settings.low_stock_threshold`).
- [x] **Servicio central `InventarioService`** (`app/Services/InventarioService.php`) — todo movimiento = fila en `product_stock` + `inventory_movements` + auditoría, dentro de una transacción.
- [x] **Endpoint JSON** `inventario/stock/{producto}/{bodega}` (existencia actual en los formularios).

> **Verificación HTTP (puerto 8090):** GET de `/inventario`, `/bodegas`, formularios de entrada/salida/ajuste/transferencia y `/inventario/kardex/1` → 200.
> POSTs: crear bodega, entrada +50, salida −30, ajuste a 250 y transferencia 1→2 de 100 uds. → 303 con stock y movimientos correctos (P001 quedó 150/100 y luego se restauró a 250).

### FASE 4 — Ventas (POS) ✅ (completada)

- [x] **POS** (`/pos`) — buscador por nombre/código/barras, carrito en tiempo real con presentaciones por unidad.
- [x] **Selector de unidad/presentación** al agregar (metro, rollo, caja…), con precio y stock por presentación.
- [x] **Descuentos (%), impuestos y totales** calculados línea a línea.
- [x] **Pago**: efectivo, tarjeta, transferencia, mixto y **crédito** (múltiples líneas de pago).
- [x] **Numeración automática** de factura (`document_series`, prefijo `FAC-`).
- [x] **Ventas a crédito** → `customer_accounts.current_balance` + `customers.balance` + `sale_payments`.
- [x] **Servicio central `VentaService`** (`app/Services/VentaService.php`) — venta + ítems + stock (`salida_venta`) + pagos + caja + auditoría, en una transacción atómica.
- [x] **CRUD Clientes** (`/clientes`) con cupo/saldo de crédito y **alta rápida** desde el POS (`/pos/alta-cliente`).
- [x] **Listado y detalle de ventas** (`/ventas`, `/ventas/{id}`) con filtros, resumen y pagos.
- [x] **Anulación de ventas** — revierte stock (`entrada_devolucion`), pagos, caja y saldo de crédito.
- [x] **Impresión de factura y boucher** — PDFs reales con dompdf (ver Fase 5: Impresión de documentos).

> **Verificación HTTP (puerto 80/localhost/Ferreteria):** `/pos`, `/ventas`, `/clientes` y `/pos/buscar` → 200.
> POST `/pos/cobrar` → 200 JSON `{ok:true, invoice:"FAC-0001"}`; validaciones de stock insuficiente, pagos incompletos y cupo de crédito → 422 con error.
> Anulación → 303 y restaura el stock y el saldo del cliente; presentaciones correctas (1 rollo RLL = 100 m base).
> Tras las pruebas la BD quedó limpia (4 clientes, 8 movimientos, stock 250, `document_series` reiniciada).

### FASE 5 — Compras ✅ (completada)

- [x] **CRUD Proveedores** (`/proveedores`) — `suppliers.*` (NIT, teléfono, email, ciudad, saldo) + detalle con paginación y modal de pago.
- [x] **Órdenes de compra** (`/ordenes-compra`) — creación/edición con líneas dinámicas (producto, unidad con factor, cantidad, precio), estados `pending`/`approved`/`received`/`cancelled` y numeración `OC-` (`document_series`).
- [x] **Aprobación de orden** (`/ordenes-compra/aprobar/{id}`) — solo `admin`/rol con `purchase_orders.approve`; solo se editan/eliminan órdenes `pending`.
- [x] **Recepción de mercancía** (`/compras/recepcion`) — convierte la orden aprobada en `purchases` (`CXP-`/factura del proveedor), `purchase_items` con `base_quantity` y entrada `entrada_compra` a bodega (regla de oro de unidades).
- [x] **Compra directa** (`/compras/nueva`) — sin orden previa, con línea inicial y pago inicial opcional.
- [x] **Cuentas por pagar** — al recibir, el saldo no pagado crea/actualiza `supplier_accounts.current_balance` + `suppliers.balance`.
- [x] **Pagos a proveedores** (`/compras/registrar-pago` y modal en `/proveedores/{id}`) — valida que no superen el saldo, registra `purchase_payments`/`supplier_payments` y movimiento de caja `egreso`.
- [x] **Estados de pago** — `paid`/`partial`/`credit` + filtros en el listado de compras.
- [x] **Anulación de compra** (`/compras/anular/{id}`) — revierte stock (`salida_devolucion`), pagos (caja `ingreso`), cuenta por pagar y marca `status=cancelled`.
- [x] **Servicio central `CompraService`** (`app/Services/CompraService.php`) — crearOrden, editarOrden, aprobarOrden, eliminarOrden, recibir, registrarPago, anular (todo en transacciones).
- [x] **Impresión de compra** — PDF A4 con dompdf (ver Fase 5: Impresión de documentos).

> **Verificación HTTP (puerto 80/localhost/Ferreteria):** flujo completo `admin` → crear proveedor, crear OC (pendiente), aprobar (OC-0001), recepción (F5-00001, pago inicial 50.000), detalle de compra con ítems, abonos hasta «Pagado» y anulación → 200/303 con estado consistente en BD:
> - Stock P001: 250 → entrada +50 → anulación −50 → 250.
> - Pagos 50.000+40.000+50.000 = 140.000 (total), abono que excede el saldo rechazado con error.
> - `supplier_accounts`/`suppliers.balance` 90.000 → 0 tras anulación; `cash_movements` con egresos y su reversión `ingreso`.
> - Permisos: `vendedor` (sin `purchases.*`) redirigido al dashboard en `/compras`, `/ordenes-compra` y `/proveedores`.
> - Fix aplicado: `WHERE id = ?` ambiguo en `find()` con JOINs → `where('<tabla>.id', $id)->first()` en `PurchaseOrderModel`, `PurchaseModel`, `SaleModel` y `ProductModel`.
> - Tras las pruebas la BD quedó limpia (4 proveedores, stock 250, `document_series` reiniciada).

### FASE 6 — Finanzas ✅ (completada)

- [x] **Caja** (`/caja`) — apertura por bodega con monto inicial (`cash_registers.status=open`), vista con KPIs, caja abierta y modales de abrir/movimiento/cerrar.
- [x] **Movimientos de ingreso/egreso** (`cash_movements`) — vía `CajaService::movimiento()`; valida caja abierta de su usuario, monto y concepto; sirven de respaldo a ventas, abonos y pagos a proveedores.
- [x] **Cierre con arqueo** — esperado = inicial + ingresos − egresos; diferencia real vs esperado guardada en `cash_registers` (`expected_amount`, `real_amount`, `difference`, `status=closed`); si el real no coincide con el esperado se registra la diferencia.
- [x] **Caja automática** — `CashRegisterModel::getOrOpen()` abre la caja del día si no existe (`user_id`), usada por abonos y pagos desde finanzas.
- [x] **Cuentas por cobrar** (`/cuentas-cobrar`) — listado `WHERE customers.balance > 0`, detalle con pagos/ventas y **abono** (`/cuentas-cobrar/abonar`) que valida que no exceda el saldo pendiente y actualiza `customer_accounts.current_balance` + `customers.balance` + `customer_payments` + movimiento de caja `ingreso`.
- [x] **Cuentas por pagar** (`/cuentas-pagar`) — listado `WHERE suppliers.balance > 0`, detalle y **abono/pago** (`/cuentas-pagar/abonar`) simétrico (`supplier_accounts`/`suppliers.balance` + `supplier_payments` + caja `egreso`).
- [x] **Servicio central `CajaService`** (`app/Services/CajaService.php`) — abrir/movimiento/cerrar transaccionales con auditoría; **`FinanzaService`** (`app/Services/FinanzaService.php`) — `abonoCliente`/`abonoProveedor` reutilizados por `CuentasCobrar`, `CuentasPagar` y el modal de pago en `Proveedores`.
- [x] **Permisos Fase 6** — `cash.open/view/move/close` (Administrador y Cajero), abonos con `customers.pay`/`suppliers.pay` (solo Administrador).
- [x] **Numeración y estado** — sin tablas nuevas fuera de las migradas; 6 vistas, 3 controllers, modelos `CashMovementModel`/`CustomerPaymentModel`/`SupplierPaymentModel` actualizado.

> **Verificación HTTP (puerto 80/localhost/Ferreteria):** flujo completo `admin` → abrir caja 100.000 → ingreso 50.000 ("Venta mostrador") → egreso 20.000 ("Pago servicios") → cierre con arqueo exacto (esperado 130.000, real 130.000, diferencia 0) → detalle `caja/{id}` con movimientos.
> - Cliente de prueba con deuda 150.000 (cupo 200.000): sobrepago (999.999) rechazado con mensaje, abono de 150.000 → saldo 0 (`customers.balance` y `customer_accounts.current_balance`).
> - Proveedor 3 (Centelsa) con deuda 120.000: pago total → saldo 0; `customer_payments`/`supplier_payments` y `cash_movements` con `reference_type`/`reference_id` correctos.
> - Permisos: `vendedor` redirigido al dashboard en `/caja` y `/cuentas-pagar`, y sus POST de abono/cierre denegados (303); puede VER `/cuentas-cobrar` (tiene `customers.view`).
> - Fix aplicado: `CashMovementModel::totalsFor()` agrupaba por `type` sin seleccionarlo → `Undefined array key "type"` con movimientos presentes; se añadió `select('type')`.
> - Tras las pruebas la BD quedó limpia (sin deudas sembradas, cajas sin abrir).

### FASE 7 — Reportes ✅ (completada)

- [x] **Menú de reportes** (`/reportes`) — cards filtradas por permiso (`reports.view`); acceso a cada sección con `require_perm('reports.*')`.
- [x] **Ventas** (`/reportes/ventas`) — resumen (n, total, costo, utilidad, margen, ticket promedio), ventas por día, por vendedor y por método de pago, últimas facturas.
- [x] **Utilidad** (`/reportes/utilidad`) — resumen del período y utilidad por mes; margen % sobre ventas.
- [x] **Inventario** (`/reportes/inventario`) — existencias por bodega (filtro `warehouse_id` + búsqueda `q`), valorización a costo y a precio de venta, utilidad potencial, movimientos por tipo.
- [x] **Productos más vendidos** (`/reportes/productos`) — ranking por cantidad y valor (desde `sale_items`).
- [x] **Compras** (`/reportes/compras`) — resumen, compras por día y por proveedor.
- [x] **Clientes y proveedores** (`/reportes/clientes`) — cartera resumen, por cobrar (`customers.balance`), por pagar (`suppliers.balance` + cupo `supplier_accounts.credit_limit`), top de volúmenes.
- [x] **Caja** (`/reportes/caja`) — resumen de ingresos/egresos/neto, registros con arqueo (esperado/real/diferencia) y movimientos por concepto. Alias `real_monto` porque `REAL` es palabra reservada.
- [x] **Servicio `ReporteService`** (`app/Services/ReporteService.php`) — consultas agregadas de solo lectura; rango por defecto = mes en curso (`primerdelMes()` a `hoy()`), filtros `from`/`to` vía GET y partial `_rango.php`.
- [x] **Permisos Fase 7** — `reports.view/sales/profit/inventory/purchases/customers/cash`; enlace "Reportes" en el sidebar (secciones del sidebar solo se muestran si el rol tiene al menos un ítem visible).

> **Verificación HTTP (puerto 80/localhost/Ferreteria):** las 8 rutas devuelven 200; con datos de prueba: ventas 200.000 (día en curso 108.000), utilidad 30.000, margen 15,0%, cartera 92.000/45.000, compras 125.000, caja neta 73.000 y arqueo 90.000.
> - Filtro `?from=2026-08-09&to=2026-08-09` aísla la venta de ese día (92.000, margen 8,7%).
> - Permisos: `vendedor` ve el menú sin Utilidad/Compras/Caja y sin sección vacía de sidebar; `/reportes/utilidad` lo redirige al dashboard.
> - **Importante:** el reloj de Apache/PHP (hoy=08-10) difiere del CLI `php`/Get-Date (08-11); las fechas de prueba se fijaron al reloj del web app para que el rango por defecto las incluya.
> - Tras las pruebas la BD quedó limpia (sin ventas/compras/caja de prueba, saldos 0).

### FASE 8 — Funcionamiento avanzado ✅ (completada)

- [x] **Soporte lector de código de barras en el POS** — detector de teclado (buffer de escaneo terminado en Enter); si el código coincide con un único producto lo agrega directo al carrito, re-enfoca el campo para escaneo continuo y, si hay varios resultados, muestra la lista para selección manual.
- [x] **Multi-bodega al momento de vender/recepcionar** — el POS permite elegir bodega de despacho (`product_stock` por bodega, validación de stock en la bodega seleccionada) y cambio de bodega por línea de carrito; la recepción de mercancía de compras recibe la bodega de la orden (`CompraService::recibir` vuelca a `entrada_compra` en la bodega indicada).
- [x] **Auditoría (`audit_logs`) automática en cada create/update/delete** — eventos del ORM en `BaseModel` (`afterInsert`/`afterUpdate`/`beforeDelete`/`afterDelete`): guardan `old_data`/`new_data`/`user_id`/IP con diff. Excluye tablas técnicas (`audit_logs`, `product_stock`, `document_series`, `migrations`); nunca rompe la operación de negocio. **Nueva página `/auditoria`** (controlador `Auditoria` + vista con layout) — bitácora con filtros por módulo, acción, usuario y rango de fechas, con paginación (permiso `audit.view`).
- [x] **Permisos finos por módulo** — 79 permisos en 22 módulos con slug `modulo.accion`, 5 roles mapeados (Admin 79, Vendedor 12, Cajero 13, Bodeguero 26, Comprador 17); `audit.view` y `backups.*` solo Administrador; sidebar solo muestra módulos permitidos.
- [x] **Copias de seguridad** (`/backups`) — `BackupService` genera `.sql.gz` con `mysqldump` (auto-detecta el binario en XAMPP/PATH), rotación (conserva los 7 últimos), subida, descarga y restauración con `mysql`; enlace en sidebar, permisos `backups.create`/`backups.restore`. Comando CLI: `php spark backup:db`.
- [x] **Múltiples cajas/terminales simultáneos** — el diseño ya soporta una caja abierta por usuario (`cash_registers.user_id`): cada terminal/vendedor abre su propia caja (con bodega asociada) y las transacciones se registran contra `register_id`, de modo que varios cajeros pueden operar a la vez sin compartir caja.

> **Verificación:** `audit:test` (script temporal) insertó/actualizó/borró un proveedor y se registraron 3 filas de auditoría (`create`/`update`/`delete` con `entity_id` correcto); `/auditoria` devuelve 200 con la bitácora y filtros (admin, `audit.view`); sidebar con enlaces Auditoría y Backups; `roles_check.php` confirma el mapeo de 79 permisos en 5 roles. Tras las pruebas los datos de test se eliminaron y la BD quedó limpia.

### IMPRESIÓN DE DOCUMENTOS (venta + compra + boucher) ✅ (completada)

- [x] **Librería `dompdf/dompdf`** (`composer require dompdf/dompdf ^3.1`) — genera PDFs desde HTML; `dejavu` como fuente base. Extensiones requeridas ya activas en XAMPP (`dom`, `gd`, `mbstring`).
- [x] **Servicio `PdfService`** (`app/Services/PdfService.php`) — `render(view, data, options)` convierte una vista a PDF y `stream(...)` devuelve la `Response` lista para retornar (inline). Inyecta `$logo_b64` (logo de la empresa como data-URI base64) para que el PDF funcione sin red y a prueba de caché.
- [x] **Factura de venta A4** (`ventas/print.php`, ruta `GET /ventas/imprimir/{id}`) — encabezado con logo + datos de la empresa, cliente, vendedor, ítems (cant/und/precio/dscto/impuesto/total), totales, forma de pago y observaciones. Muestra sello **ANULADA** si la venta está anulada.
- [x] **Boucher 80 mm** (`ventas/boucher.php`, ruta `GET /ventas/boucher/{id}`) — ticket angosto (papel 198×842 pt ≈ 70 mm) con logo, datos de la empresa, cliente, ítems resumidos, totales y métodos de pago. Ideal para impresora térmica (se puede imprimir desde el lector de PDF).
- [x] **Compra A4** (`compras/print.php`, ruta `GET /compras/imprimir/{id}`) — remplaza la vista HTML previa: logo + empresa, proveedor, bodega, ítems, totales y pagos; sello **ANULADA** si corresponde.
- [x] **Botones** — «Factura PDF» y «Boucher» en `ventas/detalle.php` y en el resultado del cobro del POS (post-cobro); «Imprimir PDF» en `compras/detalle.php`. Todos abren el PDF en pestaña nueva (`target="_blank"`).
- [x] **Logo de la empresa en Configuración** — campo de subida (`multipart/form-data`) en `configuracion/index.php` con preview, almacenado en `public/uploads/empresa/` y guardado en `enterprises.logo` (`Configuracion::store` + `handleLogoUpload`). El logo aparece en factura, boucher y compra.
- [x] **Ajustes dompdf 3.x** — `setPaper` con array custom usa formato `[minx, miny, width, height]` en puntos; el controlador debe **retornar** la response del servicio (`stream()` devuelve `ResponseInterface`) o el body se envía vacío.
- [x] **Fix latente** — `Configuracion::store` usaba `AuditService` sin importarlo (fallaría al guardar); se agregó `use App\Services\AuditService`.

> **Verificación HTTP (puerto 80/localhost/Ferreteria):** `/ventas/imprimir/27` (factura FAC-0004), `/ventas/boucher/27` (ticket 80 mm) y `/compras/imprimir/{id}` (compra CXP de prueba) → 200 con `Content-Type: application/pdf`, cabecera `%PDF` y bytes > 20 KB.
> - Logo subido vía `POST /configuracion/guardar` (`--form-string` para evitar que `#`/`()` de curl cortara el multipart) → `enterprises.logo` con ruta `uploads/empresa/*.png`, archivo servido 200 y factura/boucher regenerados con tamaño de bytes mayor (logo incrustado como base64).
> - Compra de prueba (CXP-0001, P001 +10 → stock 260) → PDF generado, luego anulada por el endpoint (stock 250, egreso 28.000 revertido con ingreso), y finalmente eliminada físicamente junto con pagos/movimientos/auditoría para dejar la BD limpia; `document_series` CXP reiniciada a 1.
> - Detalles `/ventas/{id}`, `/compras/{id}`, `/pos` y `/configuracion` responden 200 con sus botones/logo servidos.

---

## Reglas de negocio aplicadas

- **Venta requiere caja abierta:** `VentaService::crear()` rechaza la venta si no existe una caja abierta para el usuario (usa `CashRegisterModel::openFor($userId)`, o la `register_id` enviada si es válida/abierta). El POS ya no abre caja automáticamente (`Pos::index` usa `openFor`): muestra alerta y deshabilita «Cobrar venta» cuando no hay caja.
- **Sidebar por rol:** las secciones del sidebar solo se muestran si el rol tiene al menos un ítem con permiso (evita headers vacíos).
- **Fixes de UI:** `dashboard/index.php` y `backups/index.php` ahora extienden `layouts/dashboard` (antes se renderizaban sin estilos); `hope-ui.js` protegido con guardas para los elementos `#back-to-top`, `#top` y `.loader` que el layout custom no incluye (elimina el TypeError de consola).

---

## Plantilla UI (Hope UI)

- Estática compilada: `plantilla iu/dist/`.
- Fuentes (Handlebars) para rebuild: `plantilla iu/src/templates/` (layouts, pages, partials).
- Se recomienda importar a `app/Views/`:
  - `app/Views/layouts/dashboard.php` (sidebar + navbar + contenedor).
  - `app/Views/layouts/auth.php` (login/recuperar).
  - Assets copiados a `public/assets/` (css/js de `dist/assets`).
- El sistema usar rutas Web + usuario logueado; no reutilizar páginas estáticas directamente.

---

## Convención de archivos por módulo (próximos pasos)

```
app/
├─ Controllers/
│   ├─ Auth.php
│   ├─ Dashboard.php
│   ├─ Usuarios.php, Roles.php
│   ├─ Productos.php, Categorias.php, Marcas.php, Unidades.php, Impuestos.php
│   ├─ Inventario.php, Bodegas.php, Kardex.php
│   ├─ Ventas.php, Pos.php, Devoluciones.php
│   ├─ Compras.php, OrdenesCompra.php, Proveedores.php
│   ├─ Clientes.php, CuentasCobrar.php, CuentasPagar.php
│   ├─ Caja.php, Cierres.php
│   ├─ Reportes.php
│   └─ Configuracion.php, Auditoria.php
├─ Models/<Tabla>Model.php           (uno por tabla)
└─ Services/ InventarioService.php (listo), VentaService.php, CompraService.php, CajaService.php, KardexService.php
```

---

## Comandos de base de datos

```bash
# Recrear todo desde cero
php spark migrate:rollback      # o dropear la BD en phpMyAdmin
php spark migrate               # crea las 36 tablas
php spark db:seed App\Database\Seeds\AllSeeder   # datos iniciales

# Solo sirve migraciones nuevas
php spark migrate

# Consultas útiles
php spark db:table products
php spark db:table sales --show
```

> Nota: la base `ferreteria` ya debe existir (se creó/encontró en `phpMyAdmin`).
> Si se usa otro usuario/contraseña de MySQL, ajustar `database.default.*` en `.env`.