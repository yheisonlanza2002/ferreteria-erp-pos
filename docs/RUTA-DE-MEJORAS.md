# Ruta de Mejoras — Sistema ERP/POS Ferretería

> Documento de mejoras aplicables al sistema construido en **CodeIgniter 4.7** + MySQL.
> Complementa a `docs/RUTA-DE-TRABAJO.md` (lo que ya está hecho) y `docs/BASE-DE-DATOS.md` (esquema).
> Las mejoras se ordenan por prioridad de negocio, no por orden cronológico de implementación.

---

## Resumen ejecutivo

El sistema ya cubre las 8 fases base (Auth, Catálogo, Inventario, Ventas/POS, Compras,
Finanzas, Reportes y Funcionamiento avanzado). El siguiente salto de madurez pasa por
cuatro frentes:

1. **Cerrar huecos funcionales** — el módulo de **Devoluciones** está en "en construcción"
   aunque las tablas ya están migradas; faltan **Cotizaciones**, **comisiones de vendedor**
   y **precios por cliente**.
2. **Blindar seguridad** — hoy no hay política de contraseñas, ni rate-limit en login, ni
   cambio/recuperación de contraseña, ni HTTPS forzado.
3. **Ganar productividad en el POS** — impresión térmica directa (ESC/POS), envío de factura
   por correo/WhatsApp y atajos de teclado son los más pedidos en ferreterías.
4. **Volver el sistema sostenible** — pruebas automatizadas, índices, caché de reportes y
   estructura de API REST para una futura app móvil.

### Matriz de prioridad (P = Prioridad, E = Esfuerzo, I = Impacto)

| Prioridad | Descripción |
|---|---|
| 🔴 **P0 — Crítico** | Seguridad y huecos funcionales que bloquean operación o implican riesgo. |
| 🟠 **P1 — Alto** | Funcionalidad de negocio de alto valor que se pide frecuentemente. |
| 🟡 **P2 — Medio** | Mejoras de productividad y robustez técnica. |
| 🟢 **P3 — Bajo** | Pulido, UX y extras opcionales. |

---

## 1. Huecos funcionales (cerrar lo que falta)

### 1.1 🔴 Módulo de Devoluciones (ventas y compras) — `returns` + `return_items`

- **Estado actual:** las migraciones `CreateReturns`/`CreateReturnItems` ya existen, pero la
  ruta `/devoluciones` muestra "Módulo en construcción" (`Pages::devoluciones`).
- **Qué implica:**
  - Crear `DevolucionesController` + `DevolucionService` (transacción atómica como `VentaService`).
  - Devolución de venta: seleccionar factura, devolver ítems (cantidad ≤ vendida), reingreso de
    stock (`entrada_devolucion`), reversar/ajustar pagos y saldo de crédito, y numeración `DEV-`
    (la serie ya está sembrada en `document_series`).
  - Devolución de compra: salida de stock (`salida_devolucion`) y reversión de cuenta por pagar.
  - Tiempo estimado: 2–3 días.
- **Archivos afectados:** `app/Controllers/Devoluciones.php`, `app/Services/DevolucionService.php`,
  `app/Views/devoluciones/*`, `Routes.php`, sidebar, `role_permissions` (permiso `returns.*` ya existe).

### 1.2 🟠 Cotizaciones / presupuestos — `quotes` + `quote_items`

- Convertir un carrito del POS en cotización imprimible sin afectar stock, con vigencia y
  estado (pending/approved/declined) y conversión a venta en un clic.
- Requiere 2 tablas nuevas (o reutilizar `sales` con `type='quote'`), `QuotesService` y PDF.
- Tiempo estimado: 2 días.

### 1.3 🟠 Comisiones de vendedor — `commissions` / campo en `sales`

- Configurar % de comisión por producto/categoría/vendedor y calcular en el cierre de caja o
  reporte mensual (sumar `sale_items` por `user_id`).
- Tiempo estimado: 1–2 días.

### 1.4 🟠 Precios por cliente / tipo de cliente — `price_lists` + `customer_price_lists`

- Permitir listas de precios (mayorista, constructor, ferretería) y asignarlas a clientes;
  el POS usa el precio según cliente.
- Tiempo estimado: 2–3 días.

### 1.5 🟡 Reaprovisionamiento / sugerencia de compra

- Desde stock bajo (`min_stock`), generar una **sugerencia de compra** que precargue una
  orden de compra (cantidad a pedir = máx. `max_stock` − actual) con el proveedor sugerido.
- Bajo esfuerzo: aprovecha `product_stock.min_stock` y `CompraService`.

### 1.6 🟡 Gastos generales (fuera de compras)

- Hoy los egresos de caja solo son movimientos manuales; conviene un módulo de gastos
  (servicios, arriendo, nómina) con categoría y reporte, enlazado a `cash_movements`.

---

## 2. Seguridad (P0 — hacer antes de producción real)

### 2.1 🔴 Cambio y política de contraseñas
- Pantalla "Mi cuenta" para que cada usuario cambie su contraseña (validar la actual).
- Política: longitud mínima, mayúscula/número/símbolo (configurable en `settings`).
- Controlar reutilización y forzar cambio en primer inicio (flag `must_change_password`).

### 2.2 🔴 Recuperación de contraseña
- Flujo "olvidé mi contraseña" con token temporal por correo (`forgot_password` en `users`
  o tabla `password_resets`) + expiración. Requiere mailer SMTP configurado.

### 2.3 🔴 Rate-limit en login (anti fuerza bruta)
- Limitar intentos fallidos por usuario/IP (ej. 5 intentos → bloquear 15 min) usando la
  tabla `throttle` de CI4 o una tabla propia `login_attempts`.
- Complemento: retardo exponencial y registro en auditoría.

### 2.4 🔴 Forzar HTTPS en producción
- `app.forceGlobalSecureRequests = true` + `HSTS`; redirigir HTTP→HTTPS en `.htaccess`/vhost.

### 2.5 🟠 2FA (autenticación en dos pasos)
- OTP vía correo o app (TOTP con `spomky-labs/otphp` o similar). Al menos para el rol
  Administrador y para restauración de backups.

### 2.6 🟠 Revisar CSRF en endpoints JSON
- Confirmar que los POST de `pos/cobrar`, `caja/abrir`, abonos, etc. incluyen el token CSRF
  (hoy el filtro `auth` no aplica CSRF por defecto en todos los métodos).

### 2.7 🟠 Permisos de backups y datos sensibles
- `backups.restore` hoy solo requiere permiso; considerar exigir `is_admin` o doble confirmación.
- Evitar almacenar en texto plano datos como referencias de tarjetas; cifrar `enterprises` si aplica.

### 2.8 🟡 Sesiones y auditoría de acceso
- Regenerar `session_regenerate_id` tras login; tiempo de expiración configurable.
- Registrar logins/logouts y bloqueos en `audit_logs` (hoy solo se registran CRUD).

---

## 3. Integraciones y productividad (P1)

### 3.1 🟠 Impresión térmica directa (ESC/POS)
- Reemplazar (o complementar) el PDF del boucher por impresión directa desde el navegador
  vía `escpos` (JS) o servidor (PHP `mike42/escpos-php`). Es lo que más agiliza el mostrador.
- Tiempo estimado: 1–2 días + pruebas con la impresora real.

### 3.2 🟠 Envío de factura por correo / WhatsApp
- Botón "Enviar" en la factura: adjunta el PDF generado y lo manda por SMTP o abre
  `wa.me/<telefono>` con un enlace a la factura (o PDF compartido).
- Requiere configurar SMTP en `Configuracion`.

### 3.3 🟡 Pasarelas de pago (datafono electrónico)
- Integrar tarjeta con Wompi/Place to Pay (Colombia) o similares: botón "Cobrar con datafono"
  que redirige a la pasarela y registra el resultado en `sale_payments`.

### 3.4 🟡 Facturación electrónica DIAN (Colombia)
- Generar XML `UBL 2.1` (CUDE/CUFE), firma digital, envío y validación con la DIAN, más el
  sello QR en la factura. **Es un proyecto grande (2–4 semanas)** que conviene externalizar
  o contratar un proveedor certificado. El modelo ya tiene resolución y NIT en `enterprises`.

### 3.5 🟢 API REST para app móvil
- Exponer una API JSON protegida (JWT o token) para consultar inventario, registrar ventas y
  ver reportes desde el celular. Serviría para una app de pedidos o control de inventario móvil.

---

## 4. Rendimiento y robustez técnica (P2)

### 4.1 🟡 Índices de base de datos
- Revisar los reportes (muy dependientes de `sale_items`, `inventory_movements`, `cash_movements`)
  y agregar índices a las columnas usadas en `WHERE`/`JOIN`/`ORDER`:
  `sales.created_at`, `sale_items.sale_id/product_id`, `inventory_movements(reference_type, reference_id)`,
  `cash_movements.register_id/created_at`, etc.
- Verificar con `EXPLAIN` las consultas de `ReporteService` y `Dashboard`.

### 4.2 🟡 Caché de reportes
- Cachear agregaciones pesadas por rango de fechas (CI4 Cache, ej. TTL 5–10 min) con invalidación
  al crear/anular ventas o compras.

### 4.3 🟡 Pruebas automatizadas
- Hoy solo existen los ejemplos de `tests/`. Crear pruebas unitarias de servicios
  (`VentaService`, `CompraService`, `CajaService`, `InventarioService`) con SQLite en memoria
  y pruebas funcionales HTTP de los flujos críticos (login → venta → caja → reporte).
- Referencia: `tests/session`, `tests/database` y `phpunit.dist.xml` ya configurados.

### 4.4 🟡 Logging estructurado y monitoreo
- Subir `logger.threshold` controladamente en producción, loggear excepciones con contexto
  (usuario, ruta) y centralizar errores (archivo + opcional Sentry).

### 4.5 🟡 Backups externos
- `BackupService` hoy genera archivos locales. Añadir destino externo (FTP, Google Drive, S3)
  y notificación por correo del resultado. Programar con cron/tarea de Windows.

### 4.6 🟡 Cierre de caja diario obligatorio
- Evitar que queden cajas abiertas de días anteriores: bloquear operaciones si la caja abierta
  no es del día, o forzar el cierre al iniciar sesión (política configurable).

### 4.7 🟡 Paginación y búsqueda optimizada
- Catálogos grandes (productos, clientes) ya tienen paginación, pero la búsqueda
  `LIKE '%q%'` se puede optimizar con índices FULLTEXT o `soundex` para nombres.

---

## 5. UX / UI (P2–P3)

| Mejora | Prioridad | Detalle |
|---|---|---|
| Exportar reportes a Excel/CSV/PDF | 🟡 P2 | Botón de exportación en todos los reportes (PHPExcel/OpenSpout) |
| Gráficas en dashboard y reportes | 🟡 P2 | Chart.js (ya viene en la UI) para ventas por día, utilidad, cartera |
| Atajos de teclado en el POS | 🟡 P2 | F2 cobrar, F4 cliente, teclas numéricas para métodos de pago, Enter para escanear |
| Notificaciones de stock bajo | 🟡 P2 | Badge en sidebar + aviso al abrir el POS/inventario (ya hay KPI) |
| Búsqueda global | 🟡 P2 | Buscador en el header que salte a producto, cliente, venta o factura |
| Tema oscuro | 🟢 P3 | La UI Hope base soporta dark mode; activarlo con persistencia en `settings` |
| Diseño responsive móvil | 🟢 P3 | Revisar tablas del dashboard en pantallas pequeñas; hacer el POS usable en tablet |
| Importación/exportación de catálogo | 🟢 P3 | Cargar productos/unités desde Excel/CSV y exportar el inventario |
| Historial de precios | 🟢 P3 | Tabla `price_history` para ver/auditar cambios de precio de un producto |

---

## 6. Datos y negocio (P3)

- **Multi-empresa:** agregar `enterprise_id` en las tablas de negocio o una BD por tenant;
  permitir cambiar de empresa sin re-instalar. (Arquitectura grande, planificar con calma.)
- **Estado financiero simple:** reporte de P&G mensual (ingresos por ventas − costos − gastos)
  y flujo de caja acumulado a partir de `cash_movements`.
- **Conciliación bancaria:** cruzar `sale_payments`/`cash_movements` con extractos subidos en CSV.
- **Reporte de IVA / retenciones (Colombia):** desglose de impuestos por período desde `sale_items.tax`
  y `purchase_items`, útil antes de la facturación electrónica.

---

## Prioridad recomendada de implementación

| Orden | Bloque | Entregable principal |
|---|---|---|
| 1 | Seguridad (2.1–2.4) | Cambio/recuperación de contraseña, rate-limit, HTTPS |
| 2 | Devoluciones (1.1) | Módulo completo de devoluciones de venta y compra |
| 3 | Productividad POS (3.1, 3.2) | Impresión térmica y envío de factura |
| 4 | Comisiones y precios por cliente (1.3, 1.4) | Motor comercial |
| 5 | Rendimiento (4.1, 4.2) + Pruebas (4.3) | Hacerlo sostenible |
| 6 | Cotizaciones (1.2) + exportación (5) | Ciclo comercial completo |
| 7 | Facturación electrónica (3.4) | Proyecto mayor, evaluar proveedor |

---

## Convención de implementación (recordatorio)

- Mantener la **regla de oro de unidades**: todo stock se guarda en unidades base
  (`base_quantity`) y las presentaciones usan `product_units.factor`.
- Todo movimiento financiero/de inventario pasa por un **Service** en una transacción atómica
  (`VentaService`, `CompraService`, `CajaService`, `InventarioService`…) + auditoría.
- Cada nueva tabla = **migración** (`php spark migrate`) + **modelo** + **seeder** si aplica.
- Cada módulo = controlador delgado + modelo + servicio + vistas con el layout `layouts/dashboard`.
- Los permisos usan el slug `modulo.accion`; registrar los nuevos en `role_permissions`.
- Verificar con `php spark routes` y pruebas HTTP (200/303) antes de cerrar cada mejora.
