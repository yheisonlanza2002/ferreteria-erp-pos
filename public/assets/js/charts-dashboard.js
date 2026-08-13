/* =====================================================
   Sistema Ferretería — Gráficas del dashboard (ApexCharts)
   Ventas 7 días (área), forma de pago (dona), top productos (barras).
   Se adaptan automáticamente al acento (--ui-primary) y al tema.
   ===================================================== */
(function () {
    if (typeof ApexCharts === 'undefined') return;

    var charts = [];

    function cssVar(name, fallback) {
        try {
            var v = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
            return v || fallback;
        } catch (e) { return fallback; }
    }

    function moneyFmt(val) {
        var n = (val == null) ? 0 : Number(val);
        return '$' + Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function axisColor() {
        var dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        return dark ? '#8ea0bd' : '#8a92a6';
    }

    function gridColor() {
        var dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        return dark ? 'rgba(255,255,255,.06)' : '#eef0f6';
    }

    /* ---------- Ventas últimos 7 días (área, gradiente) ---------- */
    function buildVentas7d(opts) {
        var primary = cssVar('--ui-primary', '#3a57e8');
        return {
            series: [{ name: 'Ventas', data: opts.values }],
            chart: {
                type: 'area', height: 270, fontFamily: '"Inter", "Nunito", "Segoe UI", sans-serif',
                toolbar: { show: false }, zoom: { enabled: false }
            },
            colors: [primary],
            dataLabels: { enabled: false },
            stroke: { curve: 'smooth', width: 3 },
            fill: {
                type: 'gradient',
                gradient: { shade: 'dark', type: 'vertical', shadeIntensity: 0.4,
                            inverseColors: false, opacityFrom: .35, opacityTo: .04, stops: [0, 90] }
            },
            markers: { size: 4, strokeWidth: 2, hover: { size: 6 } },
            grid: { borderColor: gridColor(), strokeDashArray: 4 },
            xaxis: {
                categories: opts.labels,
                labels: { style: { colors: axisColor() } },
                axisBorder: { show: false }, axisTicks: { show: false }
            },
            yaxis: {
                labels: { style: { colors: axisColor() }, formatter: function (v) { return moneyFmt(v); } }
            },
            tooltip: { y: { formatter: function (v) { return moneyFmt(v); } } },
            legend: { show: false }
        };
    }

    /* ---------- Ventas del mes por forma de pago (dona) ---------- */
    function buildDonut(opts) {
        var primary = cssVar('--ui-primary', '#3a57e8');
        var palette = [primary, '#4bc7d2', '#fd7e14'];
        return {
            series: opts.valores.map(Number),
            labels: opts.categorias,
            chart: { type: 'donut', height: 270, fontFamily: '"Inter", "Nunito", "Segoe UI", sans-serif' },
            colors: palette,
            legend: { position: 'bottom', labels: { colors: axisColor() }, fontSize: '13px', itemMargin: { horizontal: 8 } },
            dataLabels: {
                enabled: true,
                formatter: function (val, opt) {
                    var v = (opts.valores[opt.seriesIndex] || 0);
                    var t = (opts.totales[opt.seriesIndex] || 0);
                    return t + "\n" + moneyFmt(v);
                },
                style: { fontSize: '11px', fontWeight: '700' }
            },
            plotOptions: {
                pie: { donut: { size: '68%', labels: {
                    show: true,
                    total: { show: true, label: 'Total', color: axisColor(), fontSize: '13px',
                             formatter: function (w) {
                                 var sum = 0;
                                 opts.valores.forEach(function (v) { sum += Number(v || 0); });
                                 return moneyFmt(sum);
                             } }
                } } }
            },
            tooltip: { y: { formatter: function (v, o) { return moneyFmt(v); } } }
        };
    }

    /* ---------- Top productos más vendidos (barras) ---------- */
    function buildTop(opts) {
        var primary = cssVar('--ui-primary', '#3a57e8');
        return {
            series: [{ name: 'Cantidad', data: opts.values }],
            chart: {
                type: 'bar', height: 270, fontFamily: '"Inter", "Nunito", "Segoe UI", sans-serif',
                toolbar: { show: false }
            },
            colors: [primary],
            plotOptions: {
                bar: { horizontal: true, columnWidth: '55%', borderRadius: 4,
                       distributed: false, barHeight: '55%' }
            },
            dataLabels: { enabled: true, style: { fontSize: '12px', fontWeight: '700', colors: [axisColor()] },
                          offsetX: 8 },
            grid: { borderColor: gridColor(), strokeDashArray: 4 },
            xaxis: {
                categories: opts.labels,
                labels: { style: { colors: axisColor() }, formatter: function (v) { return Math.round(v); } },
                axisBorder: { show: false }, axisTicks: { show: false }
            },
            yaxis: { labels: { style: { colors: axisColor() }, maxWidth: 160 } },
            legend: { show: false },
            tooltip: { y: { formatter: function (v) { return v + ' unidades (base)'; } } }
        };
    }

    function renderAll() {
        if (!window.__DASH) return;
        charts.forEach(function (c) { try { c.destroy(); } catch (e) {} });
        charts = [];

        var el7 = document.getElementById('uiChartVentas7d');
        if (el7 && window.__DASH.ventas7d) {
            charts.push(new ApexCharts(el7, buildVentas7d(window.__DASH.ventas7d)));
        }
        var elDonut = document.getElementById('uiChartDonut');
        if (elDonut && window.__DASH.donut) {
            charts.push(new ApexCharts(elDonut, buildDonut(window.__DASH.donut)));
        }
        var elTop = document.getElementById('uiChartTopProductos');
        if (elTop && window.__DASH.top && window.__DASH.top.values.length) {
            charts.push(new ApexCharts(elTop, buildTop(window.__DASH.top)));
        }
        charts.forEach(function (c) { c.render(); });
    }

    document.addEventListener('DOMContentLoaded', renderAll);

    /* Repintar al cambiar acento/tema (el customizer del proyecto usa CSS vars) */
    var lastPrimary = null;
    var lastTheme = null;
    function maybeRepaint() {
        var p = cssVar('--ui-primary', '#3a57e8');
        var t = document.documentElement.getAttribute('data-bs-theme');
        if (p !== lastPrimary || t !== lastTheme) {
            lastPrimary = p; lastTheme = t;
            if (charts.length) renderAll();
        }
    }
    maybeRepaint();
    try {
        var mo = new MutationObserver(function () { maybeRepaint(); });
        mo.observe(document.documentElement, { attributes: true, attributeFilter: ['style', 'data-bs-theme'] });
    } catch (e) {}
})();