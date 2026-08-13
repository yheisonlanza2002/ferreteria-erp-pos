/* =====================================================
   Sistema Ferretería — Gráficas y exportación de reportes
   Gráficas con ApexCharts (ya incluido en external.min.js).
   Exportacion CSV cliente-side + Imprimir/PDF (CSS print).
   Config: window.__REPORTES = { charts: [...] }.
   ===================================================== */
(function () {
    function cssVar(name, fallback) {
        try {
            var v = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
            return v || fallback;
        } catch (e) { return fallback; }
    }

    function axisColor() {
        var dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        return dark ? '#8ea0bd' : '#8a92a6';
    }

    function gridColor() {
        var dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        return dark ? 'rgba(255,255,255,.06)' : '#eef0f6';
    }

    function moneyFmt(val) {
        var n = (val == null) ? 0 : Number(val);
        return (n < 0 ? '-$' : '$') + Math.round(Math.abs(n)).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function fmtAxis(v) { return Math.round(Number(v)).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }

    var FONT = '"Inter", "Nunito", "Segoe UI", sans-serif';

    /* ---------- Área / línea (evolución) ---------- */
    function buildArea(o) {
        var primary = cssVar('--ui-primary', '#3a57e8');
        return {
            series: [{ name: o.name || 'Total', data: o.values }],
            chart: {
                type: 'area', height: o.height || 280, fontFamily: FONT,
                toolbar: { show: false }, zoom: { enabled: false }
            },
            colors: [primary],
            dataLabels: { enabled: false },
            stroke: { curve: 'smooth', width: 3 },
            fill: {
                type: 'gradient',
                gradient: { shade: 'dark', type: 'vertical', shadeIntensity: .4,
                            inverseColors: false, opacityFrom: .35, opacityTo: .04, stops: [0, 90] }
            },
            markers: { size: 4, strokeWidth: 2, hover: { size: 6 } },
            grid: { borderColor: gridColor(), strokeDashArray: 4 },
            xaxis: {
                categories: o.labels,
                labels: { style: { colors: axisColor() }, rotate: o.rotateLabels ? -35 : 0 },
                axisBorder: { show: false }, axisTicks: { show: false }
            },
            yaxis: { labels: { style: { colors: axisColor() }, formatter: fmtAxis } },
            tooltip: { y: { formatter: function (v) { return moneyFmt(v); } } },
            legend: { show: o.legend || false }
        };
    }

    /* ---------- Donut ---------- */
    function buildDonut(o) {
        var primary = cssVar('--ui-primary', '#3a57e8');
        var palette = [primary, '#4bc7d2', '#fd7e14', '#6f42c1', '#20c997', '#0dcaf0', '#d63384', '#ffc107'];
        return {
            series: o.values.map(Number),
            labels: o.labels,
            chart: { type: 'donut', height: o.height || 280, fontFamily: FONT },
            colors: palette,
            legend: { position: 'bottom', labels: { colors: axisColor() }, fontSize: '13px', itemMargin: { horizontal: 8 } },
            dataLabels: {
                enabled: true,
                formatter: function (val, opt) {
                    var v = (o.values[opt.seriesIndex] || 0);
                    var t = (o.totals[opt.seriesIndex] || 0);
                    return t + "\n" + moneyFmt(v);
                },
                style: { fontSize: '10px', fontWeight: '700' }
            },
            plotOptions: {
                pie: { donut: { size: '62%', labels: {
                    show: true,
                    total: { show: true, label: 'Total', color: axisColor(), fontSize: '13px',
                             formatter: function (w) {
                                 var sum = 0;
                                 o.values.forEach(function (v) { sum += Number(v || 0); });
                                 return moneyFmt(sum);
                             } }
                } } }
            },
            tooltip: { y: { formatter: function (v) { return moneyFmt(v); } } }
        };
    }

    /* ---------- Barras (ranking) ---------- */
    function buildBars(o) {
        var primary = cssVar('--ui-primary', '#3a57e8');
        var horiz = o.horizontal !== false;
        return {
            series: [{ name: o.name || 'Total', data: o.values }],
            chart: {
                type: 'bar', height: o.height || 300, fontFamily: FONT,
                toolbar: { show: false }
            },
            colors: [primary],
            plotOptions: {
                bar: { horizontal: horiz, columnWidth: '55%', borderRadius: 4,
                       distributed: false, barHeight: '55%' }
            },
            dataLabels: {
                enabled: o.dataLabels !== false,
                style: { fontSize: '12px', fontWeight: '700', colors: [axisColor()] },
                offsetX: horiz ? 8 : 0
            },
            grid: { borderColor: gridColor(), strokeDashArray: 4 },
            xaxis: {
                categories: o.labels,
                labels: { style: { colors: axisColor() }, rotate: o.rotateLabels ? -35 : 0,
                          formatter: o.money !== false ? fmtAxis : undefined },
                axisBorder: { show: false }, axisTicks: { show: false }
            },
            yaxis: { labels: { style: { colors: axisColor(), maxWidth: 160 } } },
            legend: { show: false },
            tooltip: { y: { formatter: function (v) {
                var dec = (o.decimals) ? 2 : 0;
                var n = Number(v).toFixed(dec);
                return (o.money !== false ? moneyFmt(Number(n)) : n) + (o.suffix || '');
            } } }
        };
    }

    var charts = [];

    function destroyAll() {
        charts.forEach(function (c) { try { c.destroy(); } catch (e) {} });
        charts = [];
    }

    function renderOne(o) {
        if (!o || !o.el || !o.type) { return; }
        var node = document.getElementById(o.el);
        if (!node) { return; }
        var opts;
        if (o.type === 'area' || o.type === 'line') { opts = buildArea(o); opts.chart.type = o.type; }
        else if (o.type === 'donut') { opts = buildDonut(o); }
        else if (o.type === 'bar') { opts = buildBars(o); }
        if (!opts) { return; }
        charts.push(new ApexCharts(node, opts));
        charts[charts.length - 1].render();
    }

    /* Divs con <div data-chart-json='{...}'> para reports con filtro AJAX
       (ej. inventario). Se re-renderizan al recibir 'ui:reinit'. */
    function renderJsonCharts(scope) {
        scope = scope || document;
        scope.querySelectorAll('[data-chart-json]').forEach(function (el) {
            try {
                var o = JSON.parse(el.getAttribute('data-chart-json'));
                o.el = el.id;
                renderOne(o);
            } catch (e) {}
        });
    }

    document.addEventListener('ui:reinit', function (e) {
        destroyAll();
        renderJsonCharts(e.target);
    });

    function renderAll() {
        var cfg = window.__REPORTES || {};
        destroyAll();
        renderJsonCharts(document);
        (cfg.charts || []).forEach(renderOne);
    }

    document.addEventListener('DOMContentLoaded', renderAll);

    var lastPrimary = null, lastTheme = null;
    function maybeRepaint() {
        var p = cssVar('--ui-primary', '#3a57e8');
        var t = document.documentElement.getAttribute('data-bs-theme');
        if ((p !== lastPrimary || t !== lastTheme) && charts.length) {
            lastPrimary = p; lastTheme = t;
            renderAll();
        }
    }
    maybeRepaint();
    try {
        var mo = new MutationObserver(function () { maybeRepaint(); });
        mo.observe(document.documentElement, { attributes: true, attributeFilter: ['style', 'data-bs-theme'] });
    } catch (e) {}

    /* =====================================================
       Exportación CSV (cliente-side)
       Botones .ui-csv-single[data-selector] -> 1 tabla
       Botones .ui-csv-all                 -> todas las [data-export-table]
       ===================================================== */
    function tableToCSV(table) {
        var rows = table.querySelectorAll('tr');
        var lines = [];
        rows.forEach(function (tr) {
            var cells = [];
            tr.querySelectorAll('th, td').forEach(function (td) {
                var txt = (td.innerText || '').replace(/\s+\n/g, ' ').trim();
                cells.push('"' + txt.replace(/"/g, '""') + '"');
            });
            lines.push(cells.join(';'));
        });
        return lines.join('\r\n');
    }

    function tableName(table) {
        return table.getAttribute('data-export') || 'reporte';
    }

    function download(filename, content, mime) {
        var blob = new Blob(['\uFEFF' + content], { type: mime });
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url; a.download = filename;
        document.body.appendChild(a); a.click();
        document.body.removeChild(a);
        setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    }

    function today() {
        var d = new Date();
        var p = function (n) { return (n < 10 ? '0' : '') + n; };
        return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate());
    }

    function exportTable(selector) {
        var table = document.querySelector(selector);
        if (!table) { return; }
        download(tableName(table) + '-' + today() + '.csv', tableToCSV(table), 'text/csv;charset=utf-8');
    }

    function exportAll() {
        var tables = document.querySelectorAll('[data-export-table]');
        tables.forEach(function (t, i) {
            setTimeout(function () {
                download(t.getAttribute('data-export') + '-' + today() + '.csv', tableToCSV(t), 'text/csv;charset=utf-8');
            }, i * 120);
        });
    }

    document.addEventListener('click', function (e) {
        var single = e.target.closest ? e.target.closest('.ui-csv-single') : null;
        if (single) {
            e.preventDefault();
            exportTable(single.getAttribute('data-selector'));
            return;
        }
        var all = e.target.closest ? e.target.closest('.ui-csv-all') : null;
        if (all) {
            e.preventDefault();
            exportAll();
        }
    });
})();
