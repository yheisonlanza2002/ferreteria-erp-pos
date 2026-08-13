# Plan de Mejoras UI — Replica del admin Hope UI (sesión actual)

> Complementa `docs/RUTA-UI.md`. Esta sesión se enfoca en acercar el sistema ERP/POS
> Ferretería (CodeIgniter 4.7 + Hope UI) al look del template original **Hope UI**,
> usando como referencia los assets de `descargas-css/` (css/js del template) y el HTML
> guardado (`view-source_...calender.html`) que muestra el layout completo del demo.

---

## Contexto / estado antes de esta sesión

- El proyecto ya carga Hope UI (`libs.min.css`, `hope-ui.min.css`, `custom.min.css`, `rtl.min.css`)
  + `public/assets/css/sistema.css` (personalización propia: dark mode, banner, animaciones).
- Ya existen: banner degradado, buscador global, dropdown de notificaciones, preloader,
  customizer (tema/acento/sidebar), back-to-top, breadcrumbs, sidebar con iconos SVG.
- **Gaps detectados vs el demo de Hope UI (driver de esta sesión):**
  1. El **dashboard** no tiene gráficas (el demo usa ApexCharts: área, barras, dona).
  2. Las **tarjetas KPI** son las básicas del proyecto (letras en `icon-circle`), no las
     widget-cards del template (icono + fondo de color + badge de tendencia %).
  3. El **sidebar** usa encabezados estáticos por sección; el template usa **submenús
     colapsables** (acordeón con flecha `right-icon`).

## Cambios aprobados por el usuario

### 1) Gráficas en el dashboard (ApexCharts)

Chart.js/ApexCharts ya vienen dentro de `public/assets/js/core/external.min.js` (verificado).

- **Gráfica de área — "Ventas últimos 7 días"**: `SUM(total)` por día de ventas
  `status='completed'`, rellenando días sin ventas con 0. Tooltip en formato de dinero.
- **Gráfica de barras — "Top 5 productos más vendidos"**: reutiliza la consulta existente
  de `topProducts` (cantidad o valor).
- **Gráfica de dona — "Ventas del mes por forma de pago"**: conteo/ monto por `payment_status`
  (`paid` / `credit` / `partial`) del mes en curso.
- Config de charts siguiendo `descargas-css/js/dashboard.js` (gradiente entre `--ui-primary`
  y cian para área, columnas redondeadas para barras, leyenda oculta, grid limpio).
- Script propio en `public/assets/js/charts-dashboard.js` (o bloque inline) escuchando
  `ColorChange` para actualizar colores al cambiar de acento (como el template).

Archivos:
- `app/Controllers/Dashboard.php` — consultas nuevas (ventas 7 días, dona pagos).
- `app/Views/dashboard/index.php` — 3 cards con `<div id="...">` para los charts.
- `public/assets/js/charts-dashboard.js` — nuevo.
- `app/Views/layouts/dashboard.php` — cargar el script solo en dashboard (section `scripts`).

### 2) Tarjetas KPI estilo Hope UI

Rediseño de las 4 tarjetas superiores del dashboard con la estructura del template:

```
card widget-card → body con .upload bg de color → icono SVG blanco → monto → subtítulo → badge de tendencia %
```

- Iconos SVG para: Ventas, Compras, Stock bajo, Cuentas por cobrar.
- Colores de fondo: primario, info, naranja, rosa (con `--ui-primary` dinámico).
- Badge de tendencia: **ventas hoy vs ayer** y **compras hoy vs ayer** (icono flecha
  arriba/abajo + %). Para stock bajo y por cobrar el badge muestra variación opcional
  (se deja un valor informativo o se omite).

Archivos:
- `app/Controllers/Dashboard.php` — `$kpi['ventas_ayer']`, `$kpi['compras_ayer']`.
- `app/Views/dashboard/index.php` — markup nuevo de las cards.
- `public/assets/css/sistema.css` — clase `.widget-card` (o reutilizar `.upload`/`.widget-card` del template).

### 3) Sidebar con submenús colapsables (acordeón)

Reescribir `app/Views/layouts/partials/sidebar.php` siguiendo el markup del template:

```html
<li class="nav-item">
  <a class="nav-link" data-bs-toggle="collapse" href="#menu-{slug}" role="button" aria-expanded="false" aria-controls="menu-{slug}">
    <i class="icon">…</i><span class="item-name">Ventas</span><i class="right-icon">›</i>
  </a>
  <ul class="sub-nav collapse" id="menu-{slug}" data-bs-parent="#sidebar-menu">
    <li class="nav-item"><a class="nav-link" href="…"><span class="item-name">…</span></a></li>
  </ul>
</li>
```

Reglas:
- La sección del ítem activo se expande al cargar (`class="collapse show"` + `aria-expanded="true"`).
- Ítems sueltos (Dashboard y cualquier sección de un solo módulo, p. ej. Reportes) se
  renderizan como enlace directo sin acordeón.
- Mantener `data-label` para el buscador global.
- Verificar compatibilidad con modo mini/hover y móvil (CSS del template ya maneja `.sub-nav`).

Archivos:
- `app/Views/layouts/partials/sidebar.php` — reescritura de renderizado.
- `public/assets/js/sistema.js` — el buscador sigue funcionando (lee `.nav-link`), re-verificar.
- `public/assets/css/sistema.css` — ajustes menores (flecha, mini-mode) si hacen falta.

---

## Validación

- `php -l` en controlador y vistas PHP.
- Prueba HTTP local (http://localhost/Ferreteria/public/) con sesión `admin`:
  `/` devuelve 200, KPI con tendencia, 3 charts renderizados y submenús expandibles.
- El acento customizer debe repintar los charts (evento `ColorChange`).

## Archivos tocados (resumen)

| Archivo | Cambio |
|---|---|
| `app/Controllers/Dashboard.php` | + datos de charts y tendencia (ayer) |
| `app/Views/dashboard/index.php` | tarjetas widget + contenedores de charts |
| `app/Views/layouts/partials/sidebar.php` | submenús colapsables estilo Hope |
| `public/assets/js/charts-dashboard.js` | nuevo: render ApexCharts |
| `app/Views/layouts/dashboard.php` | carga de charts solo en dashboard |
| `public/assets/css/sistema.css` | estilos widget-card y sub-nav si aplica |
| `public/assets/js/sistema.js` | compatibilidad con el nuevo sidebar |

---

## Estado de ejecución ✅ (completado)

- **1. Gráficas** → área "Ventas últimos 7 días" (`#uiChartVentas7d`), dona "Forma de pago del
  mes" (`#uiChartDonut`) y barras "Top 5 productos" (`#uiChartTopProductos`) con ApexCharts
  (ya incluido en `core/external.min.js`). Nuevo `public/assets/js/charts-dashboard.js` que
  repinta con un `MutationObserver` al cambiar acento (`--ui-primary`) o tema (`data-bs-theme`).
- **2. Tarjetas KPI** → 4 cards estilo Hope: icono SVG sobre fondo degradado, subtítulo y
  badge de tendencia (↑/↓ % vs ayer). Tendencia de ventas y compras desde el controlador
  (`ventas_ayer`, `compras_ayer`); stock bajo y por cobrar muestran badge informativo.
- **3. Sidebar acordeón** → secciones de ≥2 ítems ahora son grupos colapsables con flecha
  (`right-icon` rotada vía `aria-expanded`), auto-expanden la sección activa y usan el mismo
  CSS del template para mini/hover/móvil. Secciones de 1 ítem y Dashboard siguen como enlace
  directo. El buscador global ignora los toggles (`data-bs-toggle="collapse"`).

**Verificación HTTP (login `admin` + cookies):**
- `/` 200 con: 4 `ui-kpi-icon`, badges "vs ayer", 3 contenedores de charts, `window.__DASH`
  con datos reales (ventas por día, estados de pago, top productos) y el script de charts cargado.
- `/ventas`, `/productos` 200; en `/productos` el grupo `menu-cat-logo-e-inventario` se
  renderiza con `collapse show` (sección activa abierta).
- `php -l` y `node --check` sin errores en los archivos tocados.

---

## Mejora 2 del dashboard (iteración premium) ✅

Rediseño completo del dashboard para acercarlo al demo de Hope UI con datos reales del ERP:

- **8 tarjetas KPI** en dos filas, estilo widget con **icono SVG en caja de color pastel**
  (`.ui-kpi-box` 54 px) y badge de tendencia (↑/↓ %):
  *Ventas de hoy* (vs ayer · n facturas), *Compras de hoy* (vs ayer),
  *Ventas del mes* (vs mes pasado · n ventas), *Utilidad del mes* (vs mes pasado),
  *Stock bajo* (n), *Cuentas por cobrar* (n deudores), *Clientes activos* y *Ticket promedio*.
- **Nuevo controlador** (`Dashboard.php`): KPIs del mes y del mes anterior, `utilidad_mes`
  (`SUM(total - cost_total)`), `ticket_promedio`, `clientes_activos`, `productos_activos` y
  **caja del día** (ingresos / egresos / neto desde `cash_movements`).
- **Card "Caja de hoy"** con neto coloreado (verde/rojo), mini-tarjetas de ingresos/egresos,
  icono y barra de proporción (ingreso vs egreso).
- **Gráficas**: área "Ventas 7 días" ahora `col-xl-8` (badge con total del mes) + dona
  "Forma de pago del mes" `col-xl-4`; barras "Top productos" junto a la caja.
- **Ventas recientes** con avatar de inicial del cliente (`user-avatar-sm`) y badges de estado;
  tablas de stock bajo y ventas más compactas.
- Nueva utilidad CSS: `.ui-kpi-box`, `.ui-dot`, `.user-avatar-sm`.

**Verificado (HTTP + cookies):** `/` 200 con 9 `ui-kpi-box`, card "Caja de hoy"/"Neto del día",
3 charts y `window.__DASH`. Valores correctos: ventas del mes $120.770 (108.800+11.970),
ticket promedio $60.385 (120.770/2), cartera $77.400. `php -l` y `node --check` sin errores.