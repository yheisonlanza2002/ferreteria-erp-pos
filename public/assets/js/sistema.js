/* =====================================================
   Sistema Ferretería — UI (tema, acento, preloader,
   buscador, sidebar móvil, back to top) + utilidades numéricas
   ===================================================== */
(function () {
    var KEY = 'sistema-ui';
    var root = document.documentElement;

    function readPrefs() { try { return JSON.parse(localStorage.getItem(KEY) || '{}'); } catch (e) { return {}; } }
    function savePrefs(s) { try { localStorage.setItem(KEY, JSON.stringify(s)); } catch (e) {} }

    function applyTheme(theme) { root.setAttribute('data-bs-theme', theme === 'dark' ? 'dark' : 'light'); }
    function applyAccent(accent) {
        if (accent) {
            root.style.setProperty('--ui-primary', accent);
            root.style.setProperty('--bs-primary', accent);
            var rgb = hexToRgb(accent);
            if (rgb) { root.style.setProperty('--bs-primary-rgb', rgb.r + ',' + rgb.g + ',' + rgb.b); }
        } else {
            root.style.removeProperty('--ui-primary');
            root.style.removeProperty('--bs-primary');
            root.style.removeProperty('--bs-primary-rgb');
        }
    }
    function hexToRgb(hex) {
        var m = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex);
        return m ? { r: parseInt(m[1], 16), g: parseInt(m[2], 16), b: parseInt(m[3], 16) } : null;
    }
    function currentTheme() { return root.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light'; }

    /* ---------- Preloader (nativo Hope UI) ---------- */
    var pre = document.getElementById('loading');
    function hidePreloader() {
        if (pre) {
            pre.classList.add('d-none');
        }
    }
    if (document.readyState === 'complete') { hidePreloader(); }
    else { window.addEventListener('load', hidePreloader); }
    setTimeout(hidePreloader, 2000);

    /* ---------- Back to top ---------- */
    var bTop = document.getElementById('back-to-top');
    if (bTop) {
        window.addEventListener('scroll', function () {
            bTop.classList.toggle('d-flex', (window.scrollY || document.documentElement.scrollTop) > 400);
        }, { passive: true });
    }

    /* ---------- Tema ---------- */
    var themeBtn = document.getElementById('uiThemeToggle');
    if (themeBtn) {
        themeBtn.addEventListener('click', function () {
            var next = currentTheme() === 'dark' ? 'light' : 'dark';
            applyTheme(next);
            var s = readPrefs(); s.theme = next; savePrefs(s);
        });
    }

    /* ---------- Acento ---------- */
    var accentRow = document.getElementById('uiAccentRow');
    if (accentRow) {
        accentRow.addEventListener('click', function (e) {
            var b = e.target.closest('.ui-accent');
            if (!b) { return; }
            accentRow.querySelectorAll('.ui-accent').forEach(function (x) { x.classList.remove('active'); });
            b.classList.add('active');
            applyAccent(b.dataset.accent);
            var s = readPrefs(); s.accent = b.dataset.accent; savePrefs(s);
        });
    }

    var resetBtn = document.getElementById('uiReset');
    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            localStorage.removeItem(KEY);
            try { sessionStorage.clear(); } catch (e) {}
            applyTheme('light');
            applyAccent(null);
            var act = document.getElementById('uiAccentRow');
            if (act) {
                act.querySelectorAll('.ui-accent').forEach(function (x, i) {
                    x.classList.toggle('active', i === 0);
                });
            }
            hidePreloader();
            location.reload();
        });
    }

    /* ---------- Sidebar móvil (offcanvas) + estado "pinned" ---------- */
    var sidebar = document.getElementById('uiSidebar');
    var overlay = document.getElementById('iq-sidebar-overlay');
    var PIN_KEY = 'sistema-ui';
    var PIN_FIELD = 'sidebarPinned';

    function isMobile() {
        var mq = window.matchMedia && window.matchMedia('(max-width: 1199.98px)');
        return !mq || mq.matches || window.innerWidth <= 1199.98;
    }
    function isSidebarHidden() { return sidebar && sidebar.classList.contains('sidebar-mini'); }
    function isPinned() {
        try {
            var s = JSON.parse(localStorage.getItem(PIN_KEY) || '{}');
            return s[PIN_FIELD] === true;
        } catch (e) { return false; }
    }
    function setPinned(v) {
        try {
            var s = JSON.parse(localStorage.getItem(PIN_KEY) || '{}');
            s[PIN_FIELD] = !!v;
            localStorage.setItem(PIN_KEY, JSON.stringify(s));
        } catch (e) {}
    }
    /* Aplica el estado guardado al sidebar (solo desktop) */
    function applyPinned() {
        if (!sidebar || isMobile()) { return; }
        var pinned = isPinned();
        /* Reflejar el estado en <html> (ya lo añade el inline del <head>,
           pero lo reafirmamos por si acaso, p.ej. al hacer clic). */
        if (pinned) {
            document.documentElement.setAttribute('data-sidebar-pinned', 'true');
        } else {
            document.documentElement.removeAttribute('data-sidebar-pinned');
        }
        sidebar.classList.toggle('sidebar-pinned', pinned);
        /* Pinned => QUITAR sidebar-mini (sidebar realmente expandido, sin
           necesidad de anular reglas mini del framework).
           No pinned => mantener sidebar-mini (modo hover clásico). */
        if (pinned) {
            sidebar.classList.remove('sidebar-mini');
        } else {
            sidebar.classList.add('sidebar-mini');
        }
    }
    function closeSidebar() {
        if (sidebar && isMobile() && !isSidebarHidden()) { sidebar.classList.add('sidebar-mini'); }
        if (overlay) { overlay.classList.remove('show'); }
    }
    if (sidebar) {
        /* Estado al cargar (desktop respeta preferencia; móvil siempre oculto) */
        if (isMobile()) {
            sidebar.classList.add('sidebar-mini', 'on-resize');
            sidebar.classList.remove('sidebar-pinned');
            sidebar.classList.remove('on-resize');
        } else {
            applyPinned();
        }
        /* Clonar los botones-flecha para eliminar el listener nativo de
           hope-ui.js (que solo alterna sidebar-mini y compite con el estado
           "pinned"). Sustituimos cada botón por una copia sin listeners. */
        document.querySelectorAll('[data-toggle="sidebar"]').forEach(function (btn) {
            var clone = btn.cloneNode(true);
            btn.parentNode.replaceChild(clone, btn);
        });
        document.querySelectorAll('[data-toggle="sidebar"]').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                if (isMobile()) {
                    /* En móvil: overlay al abrir/cerrar */
                    setTimeout(function () {
                        if (overlay) { overlay.classList.toggle('show', !isSidebarHidden()); }
                    }, 60);
                    return;
                }
                /* En desktop: alternar entre "pinned" (fijado) y "mini-hover" */
                var nowPinned = !isPinned();
                setPinned(nowPinned);
                /* Reflejar el estado en <html> para el CSS inmediato */
                if (nowPinned) {
                    document.documentElement.setAttribute('data-sidebar-pinned', 'true');
                } else {
                    document.documentElement.removeAttribute('data-sidebar-pinned');
                }
                sidebar.classList.toggle('sidebar-pinned', nowPinned);
                /* Pinned => QUITAR sidebar-mini (sidebar expandido real).
                   No pinned => mantener sidebar-mini (vuelve a hover). */
                if (nowPinned) {
                    sidebar.classList.remove('sidebar-mini');
                } else {
                    sidebar.classList.add('sidebar-mini');
                }
            });
        });
    }
    if (overlay) { overlay.addEventListener('click', closeSidebar); }
    window.addEventListener('resize', function () {
        if (isMobile()) {
            if (sidebar) {
                sidebar.classList.add('sidebar-mini', 'on-resize');
                sidebar.classList.remove('sidebar-pinned');
            }
            document.documentElement.removeAttribute('data-sidebar-pinned');
            if (overlay) { overlay.classList.remove('show'); }
            return;
        }
        /* Desktop: respetar preferencia guardada del usuario */
        applyPinned();
        if (overlay) { overlay.classList.remove('show'); }
    });

    /* ---------- Buscador global (filtra módulos del sidebar) ---------- */
    var gs = document.getElementById('uiGlobalSearch');
    var results = document.getElementById('uiSearchResults');
    var clearBtn = document.getElementById('uiGlobalSearchClear');
    if (gs && results) {
        var navItems = Array.prototype.slice.call(document.querySelectorAll('#sidebar-menu .nav-link')).filter(function (a) {
            return a.classList.contains('static-item') === false && a.getAttribute('data-bs-toggle') !== 'collapse';
        }).map(function (a) {
            return {
                label: a.dataset.label || a.querySelector('.item-name').textContent.trim(),
                href: a.getAttribute('href')
            };
        });
        var currentHits = [];
        var activeIdx = -1;

        function closeSearch() {
            results.classList.remove('show');
            activeIdx = -1;
        }
        function syncClear() {
            if (clearBtn) { clearBtn.style.display = gs.value.trim() ? 'flex' : 'none'; }
        }
        function renderHits(hits) {
            currentHits = hits;
            if (!hits.length) {
                results.innerHTML = '<div class="ui-search-empty"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg> Sin resultados para &ldquo;' + gs.value.trim() + '&rdquo;</div>';
            } else {
                results.innerHTML = hits.map(function (h, i) {
                    return '<a href="' + h.href + '" data-idx="' + i + '">' +
                        '<span class="ui-search-res__icon">' +
                          '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 2H5a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-5-4z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/></svg>' +
                        '</span>' +
                        '<span class="ui-search-res__label">' + h.label + '</span>' +
                        '<span class="ui-search-res__enter">↵</span>' +
                    '</a>';
                }).join('');
            }
            results.classList.add('show');
        }
        function moveActive(delta) {
            if (!currentHits.length) { return; }
            activeIdx = (activeIdx + delta + currentHits.length) % currentHits.length;
            Array.prototype.slice.call(results.querySelectorAll('a')).forEach(function (a, i) {
                a.classList.toggle('active', i === activeIdx);
            });
        }

        gs.addEventListener('input', function () {
            syncClear();
            var q = gs.value.trim().toLowerCase();
            if (!q) { closeSearch(); return; }
            var hits = navItems.filter(function (i) { return i.label.toLowerCase().indexOf(q) !== -1; }).slice(0, 8);
            renderHits(hits);
        });
        gs.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                var target = activeIdx >= 0 ? results.querySelectorAll('a')[activeIdx] : results.querySelector('a');
                if (target) { e.preventDefault(); window.location.href = target.getAttribute('href'); }
            } else if (e.key === 'ArrowDown') { e.preventDefault(); moveActive(1); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); moveActive(-1); }
            else if (e.key === 'Escape') { gs.value = ''; syncClear(); closeSearch(); gs.blur(); }
        });
        /* Hover del mouse limpia la selección de teclado */
        results.addEventListener('mouseover', function (e) {
            var a = e.target.closest('a');
            if (!a) { return; }
            activeIdx = parseInt(a.dataset.idx, 10) || 0;
            Array.prototype.slice.call(results.querySelectorAll('a')).forEach(function (x) { x.classList.remove('active'); });
            a.classList.add('active');
        });
        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                gs.value = ''; syncClear(); closeSearch(); gs.focus();
            });
        }
        document.addEventListener('click', function (e) {
            if (!e.target.closest('.ui-appbar-search')) { closeSearch(); }
        });
        // Atajo "/" para enfocar el buscador
        document.addEventListener('keydown', function (e) {
            if (e.key === '/' && document.activeElement !== gs) {
                e.preventDefault(); gs.focus();
            }
        });
        syncClear();
    }
})();

/* ------------------------------------------------------------------
 * Utilidades numéricas globales (miles separados + auto-selección)
 *
 * Convención es-CO: "." separador de miles, "," separador decimal.
 * Regla de desambiguación: el ÚLTIMO separador (. o ,) seguido de 1-2
 * dígitos es el decimal; seguido de 3+ dígitos es de miles.
 *   - "1.000"  -> 1000 (mil)
 *   - "1.000,50" -> 1000.50
 *   - "1.5"    -> 1.5
 * El valor limpio se guarda en dataset.raw y se restaura al enviar
 * cualquier formulario, para que la BD reciba siempre el número entero.
 * ---------------------------------------------------------------- */
(function () {
    // Devuelve el valor numérico limpio de un texto con formato de miles.
    window.parseMiles = function (val) {
        if (typeof val === 'number') return val;
        var s = String(val == null ? '' : val).trim();
        if (s === '') return 0;
        var neg = s.indexOf('-') === 0;
        var t = s.replace(/-/g, '');
        var intStr = t;
        var decStr = '';
        var m = t.match(/[.,](\d*)$/);
        if (m && m[1].length >= 1 && m[1].length <= 2) {
            var idx = t.lastIndexOf(m[0][0]);
            intStr = t.slice(0, idx);
            decStr = m[1];
        }
        intStr = intStr.replace(/\D/g, '');
        var num = parseFloat((intStr === '' ? '0' : intStr) + (decStr ? '.' + decStr : ''));
        return isNaN(num) ? 0 : (neg ? -num : num);
    };

    // Aplica separador de miles (.) y decimal (,), guarda el valor limpio en dataset.raw
    function fmt(el) {
        var raw = el.value;
        var neg = raw.indexOf('-') === 0;
        var t = raw.replace(/-/g, '');
        var intStr = t;
        var decStr = '';
        var m = t.match(/[.,](\d*)$/);
        if (m && m[1].length >= 1 && m[1].length <= 2) {
            var idx = t.lastIndexOf(m[0][0]);
            intStr = t.slice(0, idx);
            decStr = m[1];
        }
        intStr = intStr.replace(/\D/g, '');
        decStr = decStr.replace(/\D/g, '').slice(0, 2);
        var intFmt = intStr.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        var decPending = /[.,]$/.test(t);
        var value = (neg ? '-' : '') + intFmt;
        if (decStr) value += ',' + decStr;
        else if (decPending) value += ',';
        el.value = value;
        el.dataset.raw = (neg ? '-' : '') + (intStr === '' ? '0' : intStr) + (decStr ? '.' + decStr : '');
    }

    // Exportar el formateador para vistas que asignan valores por JS
    window.formatMiles = fmt;

    document.addEventListener('input', function (e) {
        var t = e.target;
        if (t && t.matches && t.matches('input[data-miles], input.num-miles')) { fmt(t); }
    });

    // Formatea los valores ya cargados al abrir la página
    // (ej. "15000" -> "15.000") para que el separador sea consistente.
    function seedMiles() {
        document.querySelectorAll('input[data-miles], input.num-miles').forEach(function (el) {
            if (el.value !== '') { fmt(el); }
        });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', seedMiles);
    } else {
        seedMiles();
    }

    // Antes de enviar cualquier formulario, restaura el valor numérico limpio
    document.addEventListener('submit', function (e) {
        var f = e.target;
        if (!f || !f.querySelectorAll) return;
        f.querySelectorAll('input[data-miles], input.num-miles').forEach(function (el) {
            if (el.dataset.raw !== undefined) { el.value = el.dataset.raw; }
        });
    }, true);

    // Al enfocar un campo numérico se selecciona el contenido para reemplazarlo fácilmente
    document.addEventListener('focusin', function (e) {
        var t = e.target;
        if (t && t.matches && t.matches('input[type=number], input[data-miles], input.num-miles, input.presQty, .cart-qty')) {
            setTimeout(function () { t.select(); }, 0);
        }
    });
})();

/* ------------------------------------------------------------------
 * Buscadores AJAX de listados (productos, clientes, ventas, etc.)
 *
 * Cualquier <form data-ajax-search="1"> con un contenedor de resultados
 * [data-ajax-results] recarga SOLO la tabla al escribir (debounce),
 * cambiar filtros o enviar el formulario, sin recargar la página.
 * La paginación dentro del contenedor también se intercepta.
 * ------------------------------------------------------------------ */
(function () {
    function debounce(fn, ms) {
        var t;
        return function () {
            clearTimeout(t);
            t = setTimeout(fn, ms);
        };
    }

    function buildUrl(form, base) {
        var fd = new FormData(form);
        var parts = [];
        fd.forEach(function (v, k) {
            if (k.charAt(0) === '_') { return; }
            parts.push(encodeURIComponent(k) + '=' + encodeURIComponent(v));
        });
        var qs = parts.join('&');
        return base.split('?')[0] + (qs ? '?' + qs : '');
    }

    function applyResults(container, html) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var fresh = doc.querySelector('[data-ajax-results]');
        container.innerHTML = fresh ? fresh.innerHTML : '<div class="text-center text-muted-2 py-4">Sin resultados.</div>';
        container.classList.remove('ui-table-loading');
        // Notifica a módulos (p.ej. gráficas de reportes) para re-renderizar tras el filtro AJAX.
        container.dispatchEvent(new CustomEvent('ui:reinit'));
    }

    function loadInto(container, url) {
        container.classList.add('ui-table-loading');
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.text(); })
            .then(function (html) { applyResults(container, html); })
            .catch(function () {
                container.classList.remove('ui-table-loading');
                container.innerHTML = '<div class="text-center text-danger py-4">Error al cargar los resultados.</div>';
            });
    }

    document.querySelectorAll('form[data-ajax-search]').forEach(function (form) {
        var target = form.getAttribute('data-ajax-target');
        var container = target ? document.querySelector(target) : document.querySelector('[data-ajax-results]');
        if (!container) { return; }
        var base = form.getAttribute('action') || window.location.href;
        var debounced = debounce(function () { loadInto(container, buildUrl(form, base)); }, 300);

        form.addEventListener('submit', function (e) { e.preventDefault(); loadInto(container, buildUrl(form, base)); });

        form.querySelectorAll('input[type="text"], input[type="search"], input[type="number"]').forEach(function (inp) {
            inp.addEventListener('input', debounced);
        });
        form.querySelectorAll('select, input[type="date"]').forEach(function (el) {
            el.addEventListener('change', function () { loadInto(container, buildUrl(form, base)); });
        });
    });

    // Intercepta la paginación dentro de un contenedor AJAX (enlaces con "page=").
    document.addEventListener('click', function (e) {
        var a = e.target.closest ? e.target.closest('a[href]') : null;
        if (!a) { return; }
        var host = a.closest('[data-ajax-results]');
        if (!host) { return; }
        var href = a.getAttribute('href') || '';
        if (!href || href.charAt(0) === '#' || a.getAttribute('target')) { return; }
        if (!/[?&](page|per_page)=/.test(href)) { return; }
        e.preventDefault();
        loadInto(host, href);
    });
})();