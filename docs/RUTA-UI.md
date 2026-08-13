# Ruta de Mejoras de UI — Sistema ERP/POS Ferretería

> Documento de mejoras de interfaz y experiencia de usuario para el sistema en **CodeIgniter 4.7** + MySQL.
> Complementa a `docs/RUTA-DE-MEJORAS.md` (mejoras funcionales) y `docs/RUTA-DE-TRABAJO.md` (estado).
> El sistema ya está construido sobre **Hope UI** (Bootstrap 5), pero usa un layout custom minimalista
> que no aprovecha el skin premium del template. Este roadmap profesionaliza la interfaz.

---

## Estado actual (antes de empezar)

- **Layout**: `app/Views/layouts/dashboard.php` carga Hope UI (`libs.min.css`, `hope-ui.min.css`, `custom.min.css`) + `sistema.css` custom. Header/sidebar propios en `layouts/partials/`.
- **Formato de dinero JS**: `public/assets/js/sistema.js` — `parseMiles()` y `fmt()` con `data-miles`. **BUG**: al escribir `1.000` el formateador lo convierte a `1,00` (trata el primer `.` o `,` como decimal, `sistema.js:56`).
- **Formato de dinero PHP**: 8 convenciones distintas en conflicto (dashboard estilo americano `$12,345`, reportes sin `$`, detalles con 2 decimales es-CO, etc.).
- **Iconos del sidebar**: letras en badges de colores (`bg-1..bg-10`), no iconos.
- **Faltantes vs Hope UI**: banner degradado en header, buscador global, dropdown de notificaciones, loader de página, botón volver-arriba, dark mode, offcanvas de personalización (customizer).

---

## FASE 1 — Separadores de miles globales (crítico, funcional) ✅

> Objetivo: que los montos muestren separador de miles es-CO (`.` miles, `,` decimal) y que la BD reciba
> siempre el número limpio. Corrige el bug del POS y unifica todos los campos monetarios.

### 1.1 Reescribir `public/assets/js/sistema.js` ✅
- `fmt()`: regla de desambiguación — el ÚLTIMO separador (`.` o `,`) seguido de 1-2 dígitos es decimal; seguido de 3+ es de miles (`1.000`→1000, `1.000,50`→1000.5, `1.5`→1.5, `12.345.678`→12345678).
- `parseMiles()`: normaliza cualquier formato (mismos casos verificados con tests de node).
- Mantener listener de `submit` que restaura `dataset.raw`. Se exporta `window.formatMiles` para las vistas que asignan precios por JS.

### 1.2 Aplicar `data-miles` a todos los campos monetarios ✅
Convertir `type="number"` → `type="text" inputmode="decimal" data-miles` en:
- `caja/index.php`: `initial_amount`, `amount`, `real_amount`.
- `cuentas-cobrar/detalle.php`, `cuentas-pagar/detalle.php`, `proveedores/detalle.php`, `compras/detalle.php` (`amount` en modales).
- `compras/form.php`: `amount[]` y `unit_price[]` (+ template JS de filas).
- `compras/recibir.php`: `amount[]`.
- `ordenes-compra/form.php`: `unit_price[]` (+ template JS).
- `cotizaciones/detalle.php`: `amount`.
- `clientes/form.php` y `pos/index.php`: `credit_limit`.
- `inventario/movimiento.php`: `unit_cost`.
- Ya lo tenían: `pos/index.php` (`posAmount`) y `productos/form.php` (precios).

### 1.3 Ajustar JS que lee esos campos ✅
`parseFloat()` → `parseMiles()` en `compras/form.php` y `ordenes-compra/form.php` (`calcTotals`); `onProductChange` re-formatea el precio asignado con `formatMiles()`.

### 1.4 Validación ✅
- `php -l` sin errores en los 12 archivos editados.
- Tests de node para `parseMiles`/`fmt` (27 casos, 26 ok; el único "fallo" fue una expectativa del test: `1000.50` vs `1000.5` son el mismo valor numérico).
- JS servido por Apache con la nueva lógica (curl HTTP 200).

---

## FASE 2 — Rediseño UI profesional (Hope UI)

### 2.1 Layout base — `layouts/dashboard.php` ✅
- Preloader `#uiPreloader` (se oculta con `load` o a los 3 s).
- Botón flotante `#uiBackTop` (aparece al hacer scroll).
- `<html data-bs-theme>` + script pre-paint que aplica tema/acento/sidebar guardados (sin FOUC).
- Banner degradado superior `#uiBanner` (4 px, animado).

### 2.2 Header premium — `layouts/partials/header.php` ✅
- Breadcrumb dinámico (Inicio / sección / página) derivado de la URL.
- Buscador global `#uiGlobalSearch` que filtra los módulos del sidebar (dropdown con resultados).
- Dropdown de notificaciones con badge (stock bajo + órdenes de compra pendientes, consultas ligeras).
- Botón rápido de tema (sol/luna) + dropdown de usuario ampliado.

### 2.3 Sidebar con iconos SVG — `sidebar.php` + `sistema.css` ✅
- Iconos SVG por módulo (tile 34 px con color de sección `bg-1..bg-10`), activo resaltado.
- `data-label` en cada enlace para el buscador global.
- Modo compacto (86 px) por `[data-sidebar="min"]`.

### 2.4 Customizer / dark mode ✅
- Panel flotante `#uiCustomizer`: claro/oscuro, color de acento (`--ui-primary`), sidebar compacto, reset.
- Persistencia en `localStorage['sistema-ui']` (tema, acento, sidebar).
- `sistema.css` con variables de tema + overrides dark para cards, tablas, formularios, modales, dropdowns, alerts.

### 2.5 Unificar formato de dinero en PHP (parcial ⏳)
- ✅ Creado `app/Helpers/financial_helper.php` con `money()` y `money_raw()`; registrado en `Autoload.php`.
- ✅ Aplicado en `dashboard/index.php`.
- ⏳ Pendiente: migrar las otras ~24 vistas (reportes, listas, detalles, prints) y los flash de los servicios.

### 2.6 Pulido ✅
- Breadcrumb en header + botones "Volver" ya presentes en vistas.
- `flash_messages.php` con iconos SVG (success/danger/info).
- ⏳ Login (`layouts/auth.php`) pendiente de coherentar con la nueva estética.

---

## Prioridades (P = Prioridad, E = Esfuerzo, I = Impacto)

| Prioridad | Descripción |
|---|---|
| **P1 — Crítico** | FASE 1: bug de separadores (bloquea cobros en POS). |
| **P2 — Alto** | 2.1, 2.2, 2.3: primera impresión profesional (loader, header, sidebar). |
| **P3 — Alto** | 2.5: unificación de formato de dinero (consistencia en toda la app). |
| **P4 — Medio** | 2.4: dark mode + customizer. |
| **P5 — Medio** | 2.6: pulido y detalles. |

---

## Notas

- Cada vista se verifica con `php -l` y pruebas HTTP (curl + cookies de sesión) para no romper nada.
- La FASE 2 toca muchas vistas; se ejecuta por tandas.
- El dark mode requiere que `sistema.css` use variables de tema.
