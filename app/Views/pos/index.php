<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('styles') ?>
<style>
  #posProductos { max-height: 540px; overflow-y: auto; }
  .pos-card { cursor: pointer; transition: transform .15s ease, box-shadow .15s ease, border-color .15s ease; }
  .pos-card:hover { transform: translateY(-3px); box-shadow: 0 .65rem 1.2rem rgba(0,0,0,.14); border-color: rgba(var(--bs-primary-rgb,58,87,232),.45); }
  .pos-card .card-body { padding: .75rem .9rem; }
  .pos-thumb {
    height: 96px;
    background: var(--ui-bg);
    display: flex; align-items: center; justify-content: center;
    overflow: hidden;
    border-bottom: 1px solid var(--ui-border);
  }
  .pos-thumb img { width: 100%; height: 100%; object-fit: cover; }
  .pos-thumb-icon { font-size: 30px; opacity: .6; color: var(--ui-muted); display: flex; align-items: center; justify-content: center; }
  .cart-qty { width: 74px; display: inline-block; }
  [data-bs-theme="dark"] .pos-thumb { background: var(--ui-surface); }

  /* ---- Carrito rediseñado: tarjetas de línea ---- */
  .cart-line {
    border: 1px solid var(--ui-border);
    border-radius: 12px;
    background: var(--ui-card-bg);
    padding: .65rem .75rem;
    margin-bottom: .6rem;
    transition: border-color .15s ease, box-shadow .15s ease, transform .15s ease;
  }
  .cart-line:hover {
    border-color: rgba(var(--bs-primary-rgb, 58,87,232), .4);
    box-shadow: 0 .35rem .9rem rgba(15,23,42,.08);
  }
  .cart-line__head {
    display: flex; align-items: flex-start; justify-content: space-between; gap: .5rem;
  }
  .cart-line__info { min-width: 0; }
  .cart-line__name { font-weight: 700; line-height: 1.2; }
  .cart-line__meta { font-size: .76rem; color: var(--ui-muted); margin-top: 2px; }
  .cart-line__remove {
    width: 26px; height: 26px; flex-shrink: 0;
    display: inline-flex; align-items: center; justify-content: center;
    border: none; border-radius: 8px;
    background: rgba(220,53,69,.1); color: #dc3545;
    font-size: 1rem; line-height: 1; padding: 0;
    transition: background .15s ease, transform .15s ease;
  }
  .cart-line__remove:hover { background: #dc3545; color: #fff; transform: scale(1.08); }
  .cart-line__body {
    display: flex; align-items: center; justify-content: space-between; gap: .75rem;
    margin-top: .55rem;
  }
  .cart-line__qty { display: inline-flex; align-items: center; gap: 2px; }
  .cart-line__qty .btn {
    width: 30px; height: 30px; padding: 0;
    display: inline-flex; align-items: center; justify-content: center;
  }
  .cart-line__qty .cart-qty {
    width: 58px; height: 30px; text-align: center; border-radius: 8px;
  }
  .cart-line__total { text-align: right; }
  .cart-line__total-money { font-weight: 800; color: var(--ui-text); }
  .cart-line__total-sub { font-size: .72rem; color: var(--ui-muted); }
  .cart-line__foot {
    display: flex; align-items: center; justify-content: space-between; gap: .5rem;
    margin-top: .5rem; padding-top: .5rem;
    border-top: 1px dashed var(--ui-border);
  }
  .cart-line__wh { flex: 1; min-width: 0; }
  .cart-line__wh .form-select { font-size: .76rem; height: 30px; }
  .cart-line__tax { font-size: .72rem; color: var(--ui-muted); white-space: nowrap; }

  .cart-empty {
    display: none;
    text-align: center; padding: 1.6rem 1rem;
    color: var(--ui-muted);
    border: 1px dashed var(--ui-border);
    border-radius: 12px;
  }
  .cart-empty.show { display: block; }
  .cart-empty svg { opacity: .5; margin-bottom: .4rem; }

  .pos-summary {
    background: var(--ui-bg);
    border: 1px solid var(--ui-border);
    border-radius: 12px;
    padding: .65rem .8rem;
  }
  [data-bs-theme="dark"] .pos-summary { background: var(--ui-surface); }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $csrf = csrf_token(); $hash = csrf_hash(); ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle"><?= esc($subtitle) ?></p>
  </div>
  <?php if (! empty($register)): ?>
    <span class="badge bg-success">Caja #<?= (int) $register['id'] ?> abierta</span>
  <?php else: ?>
    <a href="<?= base_url('caja') ?>" class="btn btn-warning btn-sm">Abrir caja para vender</a>
  <?php endif; ?>
</div>

<?php if (empty($register)): ?>
  <div class="alert alert-warning d-flex align-items-center justify-content-between">
    <div><b>No hay una caja abierta.</b> Para registrar ventas debes abrir una caja primero.</div>
    <a href="<?= base_url('caja') ?>" class="btn btn-primary btn-sm">Abrir caja</a>
  </div>
<?php endif; ?>

<div class="row g-3">
  <!-- Catálogo -->
  <div class="col-lg-7">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <div class="row g-2">
          <div class="col-md-6">
            <label class="form-label mb-1">Bodega de despacho</label>
            <select id="posWarehouse" class="form-select">
              <?php foreach ($warehouses as $w): ?>
                <option value="<?= (int) $w['id'] ?>" <?= ! empty($register['warehouse_id']) && (int) $w['id'] === (int) $register['warehouse_id'] ? 'selected' : '' ?>><?= esc($w['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label mb-1">Buscar producto (código, barras o nombre)</label>
            <div class="input-group">
              <input type="text" id="posSearch" class="form-control" placeholder="P001, 770000…" autofocus>
              <button class="btn btn-primary" id="btnSearch" type="button">Buscar</button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <b>Productos</b>
          <span id="posMsg" class="small text-muted-2"></span>
        </div>
        <div class="row g-2" id="posProductos"></div>
      </div>
    </div>
  </div>

  <!-- Carrito -->
  <div class="col-lg-5">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <b class="fs-6">Cliente</b>
          <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalCliente">+ Cliente rápido</button>
        </div>
        <select id="posCustomer" class="form-select" required>
          <?php $defaultCustomer = null; foreach ($customers as $c): if ((int) $c['id'] === 1) { $defaultCustomer = $c; } endforeach; ?>
          <?php if ($defaultCustomer !== null): ?>
            <option value="<?= (int) $defaultCustomer['id'] ?>" data-credit="<?= (int) $defaultCustomer['is_credit'] ?>" selected><?= esc($defaultCustomer['name']) ?></option>
          <?php endif; ?>
          <?php foreach ($customers as $c): ?>
            <?php if ((int) $c['id'] === 1) continue; ?>
            <option value="<?= (int) $c['id'] ?>" data-credit="<?= (int) $c['is_credit'] ?>"><?= esc($c['name']) ?><?= ! empty($c['document_number']) ? ' (' . esc($c['document_number']) . ')' : '' ?></option>
          <?php endforeach; ?>
        </select>
        <div id="posCreditInfo" class="small text-muted-2 mt-1"></div>
      </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <b class="fs-6">Carrito <span class="badge bg-primary rounded-pill" id="cartCount">0</span></b>
          <button type="button" class="btn btn-sm btn-outline-danger" id="btnClearCart">Vaciar</button>
        </div>
        <div id="cartBody"></div>
        <div class="cart-empty" id="cartEmpty">
          <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>
          <div class="small">Carrito vacío. Busca y agrega productos.</div>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <div class="row g-2 mb-2">
          <div class="col-8">
            <label class="form-label mb-1">Método de pago</label>
            <select id="posMethod" class="form-select">
              <?php foreach ($methods as $m): ?>
                <option value="<?= (int) $m['id'] ?>" data-credit="<?= (int) $m['is_credit'] ?>"><?= esc($m['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-4">
            <label class="form-label mb-1">Monto</label>
            <input type="text" id="posAmount" inputmode="decimal" class="form-control text-end" placeholder="0">
            <div class="small text-muted-2 text-end" id="posAmountRead"></div>
            <div class="small text-muted-2 text-end" id="posBuild">v5</div>
          </div>
        </div>
        <button type="button" class="btn btn-light border w-100 mb-3" id="btnAddPayment">+ Agregar pago</button>

        <div class="small" id="paymentsList"></div>

        <hr class="my-3">
        <div class="pos-summary">
          <div class="d-flex justify-content-between mb-1"><span class="text-muted-2 small">Subtotal</span><b id="posSubtotal">$0</b></div>
          <div class="d-flex justify-content-between mb-1"><span class="text-muted-2 small">Descuento</span><span class="small">% <input type="number" id="posDiscount" class="form-control form-control-sm d-inline-block text-end" style="width:64px" placeholder="0" min="0" max="100"></span><b id="posDiscountTotal">-$0</b></div>
          <div class="d-flex justify-content-between mb-1"><span class="text-muted-2 small">Impuesto</span><b id="posTax">$0</b></div>
          <div class="d-flex justify-content-between pt-2 border-top fs-5"><span class="fw-800">TOTAL</span><b class="fw-800 text-primary" id="posTotal">$0</b></div>
        </div>
        <div class="d-flex justify-content-between mb-1 text-success mt-2" id="posCambioRow" style="display:none"><span class="fw-700">CAMBIO</span><b class="fw-800" id="posCambio">$0</b></div>

        <button type="button" class="btn btn-primary btn-lg w-100" id="btnCharge" <?= empty($register) ? 'disabled' : '' ?>>Cobrar venta</button>
        <div id="posResult" class="mt-2 small"></div>
      </div>
    </div>
  </div>
</div>

<!-- Modal: cliente rápido -->
<div class="modal fade" id="modalCliente" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="formCliente">
        <?= csrf_field() ?>
        <div class="modal-header"><h5 class="modal-title">Cliente rápido</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Nombre *</label>
            <input type="text" name="name" class="form-control" required>
          </div>
          <div class="row g-2">
            <div class="col-4">
              <label class="form-label">Tipo doc.</label>
              <select name="document_type" class="form-select">
                <option value="CC">CC</option><option value="NIT">NIT</option>
                <option value="CE">CE</option><option value="PP">PP</option><option value="OTRO">OTRO</option>
              </select>
            </div>
            <div class="col-8">
              <label class="form-label">Doc. / Teléfono</label>
              <input type="text" name="document_number" class="form-control">
            </div>
          </div>
          <div class="form-check mt-3">
            <input class="form-check-input" type="checkbox" name="is_credit" value="1" id="qkCredit">
            <label class="form-check-label" for="qkCredit">Cliente con crédito</label>
          </div>
          <div class="mt-2">
            <label class="form-label">Cupo de crédito</label>
            <input type="text" inputmode="decimal" name="credit_limit" data-miles class="form-control" value="0">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary">Guardar</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
var BASE = <?= json_encode(base_url()) ?>;
var CSRF_NAME = <?= json_encode($csrf) ?>;
var CSRF_HASH = <?= json_encode($hash) ?>;
var REGISTER_ID = <?= json_encode($register['id'] ?? null) ?>;
var WAREHOUSES = <?= json_encode($warehouses) ?>;

var cart = [];            // {product_id, code, name, unit_id, unit_abbr, factor, price, tax_rate, qty}
var payments = [];        // {method_id, amount, name, is_credit}
var charges = [];         // cache buscador

function money(n) { return '$' + Number(n).toLocaleString('es-CO', {minimumFractionDigits: 2, maximumFractionDigits: 2}); }

function warehouseId() { return parseInt(document.getElementById('posWarehouse').value) || 0; }
function discountPct() { return parseFloat(document.getElementById('posDiscount').value) || 0; }
function amountEntered() { return parsePosAmount(document.getElementById('posAmount').value); }

// Monto del POS: lectura es-CO estricta. El punto "." SIEMPRE es separador de miles y la coma ","
// el decimal, por lo que teclear "100.000" o "100000" se lee siempre como 100000 (nunca 100 a mitad).
function parsePosAmount(s) {
  var v = String(s == null ? '' : s).trim();
  if (v === '') return 0;
  var neg = v.indexOf('-') === 0;
  var t = v.replace(/-/g, '');
  var intStr = t, decStr = '';
  var ci = t.indexOf(',');
  if (ci >= 0) { intStr = t.slice(0, ci); decStr = t.slice(ci + 1).replace(/[^\d]/g, '').slice(0, 2); }
  intStr = intStr.replace(/\D/g, '');
  var num = parseFloat((intStr === '' ? '0' : intStr) + (decStr ? '.' + decStr : ''));
  return isNaN(num) ? 0 : (neg ? -num : num);
}

function customerCredit() { var o = document.getElementById('posCustomer').selectedOptions[0]; return o ? o.dataset.credit === '1' : false; }
function creditMethodSelected() { var o = document.getElementById('posMethod').selectedOptions[0]; return o ? o.dataset.credit === '1' : false; }
function selectedCustomerId() { var o = document.getElementById('posCustomer').selectedOptions[0]; return o ? parseInt(o.value) || 0 : 0; }

function subtotal() { return cart.reduce(function (s, l) { return s + l.qty * l.price; }, 0); }
function lineDiscount(l) { return (l.qty * l.price) * (discountPct() / 100); }
function lineTax(l) { return (l.qty * l.price - lineDiscount(l)) * (l.tax_rate / 100); }
function totals() {
  var sub = subtotal();
  var disc = cart.reduce(function (s, l) { return s + lineDiscount(l); }, 0);
  var tax = cart.reduce(function (s, l) { return s + lineTax(l); }, 0);
  return { sub: sub, disc: disc, tax: tax, total: sub - disc + tax };
}

function fetchProducts(q) {
  var url = BASE + 'pos/buscar?warehouse_id=' + warehouseId() + '&q=' + encodeURIComponent(q);
  document.getElementById('posMsg').textContent = 'Buscando…';
  return fetch(url)
    .then(function (r) { return r.json(); })
    .catch(function () { document.getElementById('posMsg').textContent = 'Error de búsqueda.'; return []; });
}

function searchProducts() {
  var q = document.getElementById('posSearch').value.trim();
  fetchProducts(q).then(function(data) { charges = data; renderProducts(); });
}

// Detector de lector de código de barras (entrada como teclado, suele terminar con Enter).
var _scanBuffer = '';
var _scanTimer = null;
document.addEventListener('keydown', function (e) {
  // Ignorar cuando el usuario escribe en cualquier campo de formulario.
  var active = document.activeElement;
  if (active && (active.tagName === 'INPUT' || active.tagName === 'TEXTAREA' || active.isContentEditable)) {
    return;
  }

  if (e.key === 'Enter') {
    if (_scanBuffer.length > 0) {
      var code = _scanBuffer;
      _scanBuffer = '';
      clearTimeout(_scanTimer);
      // Ejecutar búsqueda por código y si hay un único resultado, añadir directamente al carrito
      fetchProducts(code).then(function (data) {
        if (data && data.length === 1) {
          agregarAlCarrito(data[0]);
          document.getElementById('posResult').innerHTML = '<span class="text-success">Producto agregado (código escaneado).</span>';
          document.getElementById('posSearch').value = '';
          document.getElementById('posSearch').focus();
        } else {
          // Mostrar resultados en la UI para selección manual
          document.getElementById('posSearch').value = code;
          charges = data || [];
          renderProducts();
        }
      });
      e.preventDefault();
    }
    return;
  }

  // Sólo caracteres imprimibles
  if (e.key.length === 1) {
    _scanBuffer += e.key;
    clearTimeout(_scanTimer);
    _scanTimer = setTimeout(function () { _scanBuffer = ''; }, 100);
  }
});

function renderProducts() {
  var box = document.getElementById('posProductos');
  document.getElementById('posMsg').textContent = charges.length + ' resultado(s)';
  box.innerHTML = '';
  charges.forEach(function (p) {
    var defaultPres = p.presentations[0] || { unit_id: 0, abbr: 'U', factor: 1, sale_price: p.sale_price };
    var btn = document.createElement('div');
    btn.className = 'col-md-6 col-xl-4';
    btn.innerHTML =
      '<div class="card border-0 shadow-sm pos-card" data-id="' + p.id + '" data-product=\'' + JSON.stringify(p) + '\'>' +
        '<div class="card-body p-0">' +
          '<div class="pos-thumb">' + (p.image ? '<img src="' + p.image + '" alt="" loading="lazy">' : '<span class="pos-thumb-icon"><svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg></span>') + '</div>' +
          '<div class="p-2">' +
            '<div class="small text-muted-2">' + p.code + '</div>' +
            '<div class="fw-700" style="line-height:1.25">' + p.name + '</div>' +
            '<div class="small text-muted-2 mt-1">' + money(defaultPres.sale_price) + ' / ' + defaultPres.abbr +
              ' <span class="text-muted-2">· stock ' + p.stock_base + '</span></div>' +
          '</div>' +
        '</div>' +
      '</div>';
    btn.querySelector('.pos-card').addEventListener('click', function () { agregarAlCarrito(p); });
    box.appendChild(btn);
  });
}

function showPresentations(p, callback) {
  var opts = p.presentations.map(function (u) {
    return '<option value="' + u.unit_id + '" data-price="' + u.sale_price + '" data-factor="' + u.factor + '" data-abbr="' + u.abbr + '">' + u.abbr + ' @ ' + money(u.sale_price) + '</option>';
  }).join('');
  var html =
    '<div class="modal fade" tabindex="-1" id="modalPres"><div class="modal-dialog modal-sm"><div class="modal-content">' +
    '<div class="modal-header"><h6 class="modal-title">' + p.name + '</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>' +
    '<div class="modal-body">' +
      '<label class="form-label">Presentación</label><select class="form-select" id="presSel">' + opts + '</select>' +
      '<label class="form-label mt-2">Cantidad</label><input type="number" class="form-control" id="presQty" value="1" min="0.01" step="any">' +
      '<div class="small text-muted-2 mt-2" id="presInfo"></div>' +
    '</div>' +
    '<div class="modal-footer"><button type="button" class="btn btn-primary" id="presOk">Agregar</button></div></div></div></div>';

  document.body.insertAdjacentHTML('beforeend', html);
  var m = document.getElementById('modalPres');
  var qtyEl = document.getElementById('presQty');
  var bootstrap = window.bootstrap;
  var modalInstance = bootstrap ? new bootstrap.Modal(m) : null;
  if (modalInstance) { modalInstance.show(); }

  function closePresModal() {
    if (modalInstance) { modalInstance.hide(); }
    if (m.parentNode) { m.remove(); }
    var bd = document.querySelectorAll('.modal-backdrop');
    bd.forEach(function (b) { b.remove(); });
    document.body.classList.remove('modal-open');
    document.body.removeAttribute('style');
  }

  function refresh() {
    var u = document.getElementById('presSel').selectedOptions[0];
    var factor = parseFloat(u.dataset.factor); var price = parseFloat(u.dataset.price);
    var stockU = p.stock_base / factor;
    document.getElementById('presInfo').textContent =
      'Precio ' + money(price) + ' · Factor ' + factor + ' · Stock ' + Number(stockU).toFixed(2) + ' ' + u.dataset.abbr;
  }
  document.getElementById('presSel').addEventListener('change', refresh);
  refresh();

  document.getElementById('presOk').addEventListener('click', function () {
    var u = document.getElementById('presSel').selectedOptions[0];
    var qty = parseFloat(qtyEl.value) || 0;
    var isCreditMethod = document.getElementById('posMethod').selectedOptions[0].dataset.credit === '1';
    if (qty * parseFloat(u.dataset.factor) > p.stock_base) {
      document.getElementById('presInfo').textContent = 'Stock insuficiente en esta bodega.';
      return;
    }
    cart.push({
      product_id: p.id, code: p.code, name: p.name,
      unit_id: parseInt(u.value), unit_abbr: u.dataset.abbr, factor: parseFloat(u.dataset.factor),
      price: parseFloat(u.dataset.price), tax_rate: p.tax_rate, qty: qty,
      stock: p.stock_base
    });
    closePresModal();
    renderCart();
  });
  m.querySelector('[data-bs-dismiss="modal"]').addEventListener('click', closePresModal);
}

function agregarAlCarrito(p) {
  if (p.presentations.length > 0) { showPresentations(p, function () {}); return; }
  cart.push({ product_id: p.id, code: p.code, name: p.name, unit_id: p.base_unit_id, unit_abbr: 'U', factor: 1, price: p.sale_price, tax_rate: p.tax_rate, qty: 1, warehouse_id: warehouseId(), stock: p.stock_base != null ? p.stock_base : Infinity });
  renderCart();
}

function setQty(i, qty) {
  var l = cart[i];
  qty = parseFloat(qty) || 0;
  var stockBase = (l.stock != null && isFinite(l.stock)) ? l.stock : Infinity;
  var clamped = false;
  if (stockBase !== Infinity && qty * l.factor > stockBase) {
    qty = stockBase / l.factor;
    clamped = true;
  }
  qty = Math.max(0.01, qty);
  cart[i].qty = qty;
  if (clamped) {
    document.getElementById('posMsg').textContent = 'Stock insuficiente: máx ' + Number(qty).toLocaleString('es-CO') + ' ' + l.unit_abbr;
  }
  renderCart();
}

function removeLine(i) { cart.splice(i, 1); renderCart(); }

function renderCart() {
  var body = document.getElementById('cartBody');
  document.getElementById('cartCount').textContent = cart.length;
  body.innerHTML = '';
  cart.forEach(function (l, i) {
    var t = l.qty * l.price - lineDiscount(l) + lineTax(l);
    var avail = (l.stock != null && isFinite(l.stock)) ? Number(l.stock / l.factor).toLocaleString('es-CO') : null;
    var line = document.createElement('div');
    line.className = 'cart-line';
    line.innerHTML =
      '<div class="cart-line__head">' +
        '<div class="cart-line__info">' +
          '<div class="cart-line__name">' + esc(l.name) + '</div>' +
          '<div class="cart-line__meta">' + esc(l.code) + ' · ' + money(l.price) + '/' + l.unit_abbr +
            (avail !== null ? ' · disp ' + avail : '') + '</div>' +
        '</div>' +
        '<button class="cart-line__remove" data-remove="1" data-i="' + i + '" type="button" title="Quitar" aria-label="Quitar">×</button>' +
      '</div>' +
      '<div class="cart-line__body">' +
        '<div class="cart-line__qty input-group input-group-sm">' +
          '<button class="btn btn-outline-secondary" data-step="' + i + '" data-dir="-1" type="button">−</button>' +
          '<input type="number" class="form-control cart-qty text-center" value="' + l.qty + '" min="0.01" step="any" data-i="' + i + '">' +
          '<button class="btn btn-outline-secondary" data-step="' + i + '" data-dir="1" type="button">+</button>' +
        '</div>' +
        '<div class="cart-line__total">' +
          '<div class="cart-line__total-money">' + money(t) + '</div>' +
          '<div class="cart-line__total-sub">' + l.qty + ' × ' + money(l.price) + '</div>' +
        '</div>' +
      '</div>' +
      '<div class="cart-line__foot">' +
        '<div class="cart-line__wh"><select class="form-select cart-warehouse" data-i="' + i + '"></select></div>' +
        (l.tax_rate > 0 ? '<span class="cart-line__tax">IVA ' + l.tax_rate + '%</span>' : '<span class="cart-line__tax">Sin impuesto</span>') +
      '</div>';
    body.appendChild(line);
  });
  body.querySelectorAll('[data-remove]').forEach(function (b) { b.addEventListener('click', function () { removeLine(parseInt(b.dataset.i)); }); });
  body.querySelectorAll('.cart-qty').forEach(function (inp) { inp.addEventListener('change', function () { setQty(parseInt(inp.dataset.i), inp.value); }); });
  body.querySelectorAll('[data-step]').forEach(function (b) {
    b.addEventListener('click', function () { var i = parseInt(b.dataset.step); setQty(i, (cart[i].qty + parseInt(b.dataset.dir))); });
  });
  // Populate warehouse selects
  body.querySelectorAll('.cart-warehouse').forEach(function (sel) {
    var i = parseInt(sel.dataset.i);
    sel.innerHTML = WAREHOUSES.map(function(w){ return '<option value="'+w.id+'" '+(w.id===(cart[i].warehouse_id||0)?'selected':'')+'>'+w.name+'</option>'; }).join('');
    sel.addEventListener('change', function(){ cart[i].warehouse_id = parseInt(this.value); });
  });

  document.getElementById('cartEmpty').classList.toggle('show', cart.length === 0);
  updateTotals();
}

function updateTotals() {
  var t = totals();
  document.getElementById('posSubtotal').textContent = money(t.sub);
  document.getElementById('posDiscountTotal').textContent = '-' + money(t.disc);
  document.getElementById('posTax').textContent = money(t.tax);
  document.getElementById('posTotal').textContent = money(t.total);
  document.getElementById('posCreditInfo').textContent =
    creditMethodSelected() || payments.some(function (p) { return p.is_credit; })
      ? (selectedCustomerId() === 1 ? '⚠ Fiado: selecciona el cliente para la venta a crédito.' : 'Venta a crédito: el saldo se cargará a la cuenta del cliente.')
      : 'Venta de contado · Cliente: Consumidor Final';

  // Cambio en vivo: solo se muestra CUANDO el monto digitado supera el total.
  // Si falta dinero no se muestra nada en vivo; "Cobrar" bloquea avisando que falta.
  var effective = effectivePayments();
  var paid = effective.reduce(function (s, p) { return s + p.amount; }, 0);
  var entered = amountEntered();
  document.getElementById('posAmountRead').textContent = entered > 0.005 ? 'Pagó: ' + money(entered) : '';
  var diff = paid - t.total;
  var cambioRow = document.getElementById('posCambioRow');
  if (diff > 0.005) {
    document.getElementById('posCambio').textContent = money(diff);
    cambioRow.style.display = 'flex';
  } else {
    cambioRow.style.display = 'none';
  }
}

function renderPayments() {
  var box = document.getElementById('paymentsList');
  box.innerHTML = '';
  var sum = 0;
  payments.forEach(function (p, i) {
    sum += p.amount;
    box.insertAdjacentHTML('beforeend',
      '<div class="d-flex justify-content-between align-items-center bg-light border rounded p-1 px-2 mb-1">' +
        '<span>' + esc(p.name) + '</span><b>' + money(p.amount) + '</b>' +
        '<button class="btn btn-sm btn-outline-secondary" data-i="' + i + '" data-removepay="1">×</button></div>');
  });
  box.querySelectorAll('[data-removepay]').forEach(function (b) { b.addEventListener('click', function () { payments.splice(parseInt(b.dataset.i), 1); renderPayments(); updateTotals(); }); });
  return sum;
}

// Pagos "efectivos" para el cálculo en vivo: el monto digitado REEMPLAZA el pago
// ya comprometido del mismo método (no se acumula). Así si pagas 100.000 y luego
// borras para escribir 150.000, el cambio se recalcula limpio: 150.000 − total.
function effectivePayments() {
  var entered = amountEntered();
  var mid = parseInt(document.getElementById('posMethod').value) || 0;
  if (entered > 0.005) {
    return payments.filter(function (p) { return p.method_id !== mid; })
      .concat([{ method_id: mid, amount: entered, is_credit: false }]);
  }
  return payments.slice();
}

// Compromete el monto digitado como pago (reemplaza el del mismo método si existe).
function commitEntered() {
  var sel = document.getElementById('posMethod').selectedOptions[0];
  var amount = amountEntered();
  if (amount <= 0.005) { return false; }
  var rec = { method_id: parseInt(sel.value), amount: amount, name: sel.textContent.trim(), is_credit: sel.dataset.credit === '1' };
  var hit = -1;
  payments.forEach(function (p, i) { if (p.method_id === rec.method_id && hit === -1) hit = i; });
  if (hit >= 0) { payments[hit] = rec; } else { payments.push(rec); }
  document.getElementById('posAmount').value = '';
  renderPayments();
  updateTotals();
  return true;
}

function addPayment() { commitEntered(); }

function esc(s) {
  var d = document.createElement('div'); d.textContent = s; return d.innerHTML;
}

function charge() {
  var t = totals();
  // Incluye el monto digitado aunque no se haya pulsado "+ Agregar pago"
  // (lo compromete con el mismo método; reemplaza si ya hay uno).
  commitEntered();
  var applied = payments.reduce(function (s, p) { return s + p.amount; }, 0);
  var remaining = t.total - applied;

  if (!REGISTER_ID) {
    document.getElementById('posResult').innerHTML = '<span class="text-danger">No hay una caja abierta. Abre una caja en el módulo Caja para vender.</span>';
    return;
  }

  // ¿Venta a crédito (fiado)? si ya hay un pago de crédito o el saldo se financia a crédito.
  var useCredit = payments.some(function (p) { return p.is_credit; });
  if (remaining > 0.005 && customerCredit()) {
    useCredit = true;
  }

  if (useCredit && selectedCustomerId() === 1) {
    document.getElementById('posResult').innerHTML = '<span class="text-danger">Venta a crédito (fiado): selecciona el cliente en el campo Cliente.</span>';
    return;
  }

  // Financia el saldo a crédito si el cliente es de crédito.
  if (remaining > 0.005 && customerCredit()) {
    var creditMethod = null;
    document.querySelectorAll('#posMethod option').forEach(function (o) {
      if (o.dataset.credit === '1' && !creditMethod) creditMethod = o;
    });
    if (creditMethod) {
      var crec = { method_id: parseInt(creditMethod.value), amount: remaining, name: creditMethod.textContent.trim(), is_credit: true };
      var chit = -1;
      payments.forEach(function (p, i) { if (p.method_id === crec.method_id && chit === -1) chit = i; });
      if (chit >= 0) { payments[chit] = crec; } else { payments.push(crec); }
      applied = t.total;
    }
  }

  if (applied + 0.005 < t.total) {
    document.getElementById('posResult').innerHTML = '<span class="text-danger">Los pagos no cubren el total (' + money(t.total) + ').</span>';
    return;
  }

  var items = cart.map(function (l) {
    return { product_id: l.product_id, unit_id: l.unit_id, warehouse_id: warehouseId(), quantity: l.qty };
  });
  var pays = payments.map(function (p) { return { method_id: p.method_id, amount: p.amount }; });

  var btn = document.getElementById('btnCharge');
  btn.disabled = true; btn.textContent = 'Procesando…';
  document.getElementById('posResult').textContent = '';

  var fd = new FormData();
  fd.append(CSRF_NAME, CSRF_HASH);
  fd.append('customer_id', document.getElementById('posCustomer').value);
  fd.append('discount_percent', discountPct());
  fd.append('notes', '');
  fd.append('register_id', REGISTER_ID);
  items.forEach(function (it, i) { Object.keys(it).forEach(function (k) { fd.append('items[' + i + '][' + k + ']', it[k]); }); });
  pays.forEach(function (p, i) { Object.keys(p).forEach(function (k) { fd.append('payments[' + i + '][' + k + ']', p[k]); }); });

  // Abre la pestaña del boucher ANTES del fetch para evitar el bloqueo de popups.
  var ticketWin = window.open('', '_blank');
  var ticketUsed = false;

  fetch(BASE + 'pos/cobrar', { method: 'POST', body: fd })
    .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'Error del servidor' }; }); })
    .then(function (d) {
      btn.disabled = false; btn.textContent = 'Cobrar venta';
      if (d.ok) {
        if (ticketWin) { ticketWin.location.href = BASE + 'ventas/boucher/' + d.sale_id; ticketUsed = true; }
        document.getElementById('posResult').innerHTML =
          '<span class="text-success">Venta ' + esc(d.invoice) + ' registrada · Boucher en pestaña nueva.</span> ' +
          '<div class="mt-2 d-flex gap-2">' +
            '<a href="' + BASE + 'ventas/boucher/' + d.sale_id + '" class="btn btn-sm btn-primary" target="_blank">Boucher</a>' +
            '<a href="' + BASE + 'ventas/imprimir/' + d.sale_id + '" class="btn btn-sm btn-outline-primary" target="_blank">Factura PDF</a>' +
            '<a href="' + d.url + '" class="btn btn-sm btn-light border">Ver factura</a>' +
          '</div>';
cart = []; payments = []; renderCart(); renderPayments();
        document.getElementById('posAmount').value = '';
        document.getElementById('posCambioRow').style.display = 'none';
        document.getElementById('posMsg').textContent = '';
        document.getElementById('posSearch').value = ''; searchProducts();
      } else {
        if (ticketWin && !ticketUsed) { ticketWin.close(); }
        document.getElementById('posResult').innerHTML = '<span class="text-danger">' + esc(d.error) + '</span>';
      }
    })
    .catch(function () { if (ticketWin && !ticketUsed) { ticketWin.close(); } btn.disabled = false; btn.textContent = 'Cobrar venta'; document.getElementById('posResult').innerHTML = '<span class="text-danger">Error de conexión.</span>'; });
}

// ---- Eventos ----
document.getElementById('btnSearch').addEventListener('click', searchProducts);
document.getElementById('posSearch').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); searchProducts(); } });
// Búsqueda automática mientras se escribe (debounce 300 ms).
var _searchTimer = null;
document.getElementById('posSearch').addEventListener('input', function () {
  clearTimeout(_searchTimer);
  _searchTimer = setTimeout(searchProducts, 300);
});
document.getElementById('posWarehouse').addEventListener('change', function () { searchProducts(); renderCart(); });
document.getElementById('posMethod').addEventListener('change', function () { updateTotals(); });
document.getElementById('posCustomer').addEventListener('change', function () { updateTotals(); });
document.getElementById('posDiscount').addEventListener('change', function () { updateTotals(); renderPayments(); });
document.getElementById('posAmount').addEventListener('input', function () { updateTotals(); });
  document.getElementById('posAmount').addEventListener('blur', function () { updateTotals(); });
  document.getElementById('posAmount').addEventListener('change', function () { updateTotals(); });
document.getElementById('btnAddPayment').addEventListener('click', addPayment);
document.getElementById('btnCharge').addEventListener('click', charge);
document.getElementById('btnClearCart').addEventListener('click', function () {
    cart = []; payments = []; renderCart(); renderPayments();
    document.getElementById('posAmount').value = '';
    document.getElementById('posCambioRow').style.display = 'none';
    document.getElementById('posResult').textContent = '';
    document.getElementById('posMsg').textContent = 'Carrito vaciado.';
  });

document.getElementById('formCliente').addEventListener('submit', function (e) {
  e.preventDefault();
  var fd = new FormData(document.getElementById('formCliente'));
  fetch(BASE + 'pos/alta-cliente', { method: 'POST', body: fd })
    .then(function (r) { return r.json(); })
    .then(function (d) {
      if (d.ok) {
        var sel = document.getElementById('posCustomer');
        var opt = document.createElement('option');
        opt.value = d.id; opt.textContent = d.name; opt.dataset.credit = fd.get('is_credit') ? '1' : '0';
        sel.appendChild(opt); sel.value = d.id;
        bootstrap.Modal.getInstance(document.getElementById('modalCliente')).hide();
        document.getElementById('posResult').innerHTML = '<span class="text-success">Cliente creado.</span>';
      } else {
        alert(d.error);
      }
    });
});

searchProducts();
renderCart();
renderPayments();
updateTotals();
</script>
<?= $this->endSection() ?>