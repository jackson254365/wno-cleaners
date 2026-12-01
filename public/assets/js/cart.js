/* Shopping cart (stored in the browser) + M-Pesa checkout inside the cart drawer.
   The browser only sends product IDs and quantities; the server recomputes every price. */
(function () {
  'use strict';
  var WNO = window.WNO, U = window.WNOUtil;
  var KEY = 'wno_cart_v1';
  var byId = {};
  WNO.products.forEach(function (p) { byId[p.id] = p; });

  var cart = load();
  function load() {
    try {
      var raw = JSON.parse(localStorage.getItem(KEY) || '{}'), out = {};
      Object.keys(raw).forEach(function (id) { var q = parseInt(raw[id], 10); if (byId[id] && q > 0) out[id] = Math.min(q, 100); });
      return out;
    } catch (e) { return {}; }
  }
  function save() { try { localStorage.setItem(KEY, JSON.stringify(cart)); } catch (e) { /* private mode */ } }

  function items() { return Object.keys(cart).map(function (id) { var p = byId[id]; return { p: p, qty: cart[id] }; }); }
  function count() { return items().reduce(function (n, i) { return n + i.qty; }, 0); }
  function total() { return items().reduce(function (s, i) { return s + i.p.price * i.qty; }, 0); }

  var overlay = document.getElementById('cart-overlay');
  var vItems = document.getElementById('cart-view-items');
  var vCheckout = document.getElementById('cart-view-checkout');
  var vStatus = document.getElementById('cart-view-status');
  var form = document.getElementById('checkout-form');
  var errBox = document.getElementById('checkout-error');

  function esc(s) { var d = document.createElement('div'); d.textContent = String(s); return d.innerHTML; }
  var svg = {
    bag: '<svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>',
    minus: '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M5 12h14"/></svg>',
    plus: '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>',
    arrow: '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>',
    shield: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg>'
  };

  function renderBadges() {
    var n = count(), t = total();
    document.querySelectorAll('[data-cart-count]').forEach(function (b) { b.textContent = n; b.hidden = n === 0; });
    document.querySelectorAll('[data-cart-count-text]').forEach(function (b) { b.textContent = '(' + n + ')'; });
    document.querySelectorAll('[data-cart-count-text-plain]').forEach(function (b) { b.textContent = n + (n === 1 ? ' item' : ' items'); });
    document.querySelectorAll('[data-cart-total]').forEach(function (b) { b.textContent = U.kes(t); });
  }

  function renderItems() {
    var list = items();
    if (!list.length) {
      vItems.innerHTML = '<div class="empty-cart">' + svg.bag + '<h3>Your cart is empty</h3><p>Add a few clean-living essentials to get started.</p><button class="button button-primary" type="button" data-close-cart>Browse products</button></div>';
      return;
    }
    var html = '<div class="cart-lines">';
    list.forEach(function (i) {
      html += '<div class="cart-line"><div class="mini-product ' + esc(i.p.color) + '">' + i.p.svg + '</div><div class="cart-line-info"><strong>' + esc(i.p.name) + '</strong><small>' + U.kes(i.p.price) + ' each</small><div class="quantity"><button type="button" data-dec="' + i.p.id + '" aria-label="Decrease">' + svg.minus + '</button><span>' + i.qty + '</span><button type="button" data-inc="' + i.p.id + '" aria-label="Increase">' + svg.plus + '</button></div></div><strong>' + U.kes(i.p.price * i.qty) + '</strong></div>';
    });
    html += '</div><div class="cart-total"><span>Estimated total</span><strong>' + U.kes(total()) + '</strong></div>';
    html += '<button class="button button-primary checkout-button" type="button" data-go-checkout>Proceed to purchase ' + svg.arrow + '</button>';
    html += '<p class="secure-note">' + svg.shield + ' Pay with M-Pesa. Any amount, straight from your phone.</p>';
    vItems.innerHTML = html;
  }

  function show(view) {
    vItems.hidden = view !== 'items'; vCheckout.hidden = view !== 'checkout'; vStatus.hidden = view !== 'status';
  }
  function open() { overlay.hidden = false; document.body.classList.add('no-scroll'); renderItems(); show('items'); }
  function close() { overlay.hidden = true; document.body.classList.remove('no-scroll'); }
  function change(id, d) {
    var q = (cart[id] || 0) + d;
    if (q <= 0) delete cart[id]; else cart[id] = Math.min(q, 100);
    save(); renderBadges(); renderItems();
  }

  document.addEventListener('click', function (ev) {
    var t = ev.target.closest('[data-add],[data-open-cart],[data-close-cart],[data-inc],[data-dec],[data-go-checkout],[data-back-to-cart],[data-amount]');
    if (!t) { if (ev.target === overlay) close(); return; }
    if (t.hasAttribute('data-add')) {
      var id = t.getAttribute('data-add'); cart[id] = Math.min((cart[id] || 0) + 1, 100); save(); renderBadges();
      t.classList.add('added'); setTimeout(function () { t.classList.remove('added'); }, 500);
    } else if (t.hasAttribute('data-open-cart')) open();
    else if (t.hasAttribute('data-close-cart')) close();
    else if (t.hasAttribute('data-inc')) change(t.getAttribute('data-inc'), 1);
    else if (t.hasAttribute('data-dec')) change(t.getAttribute('data-dec'), -1);
    else if (t.hasAttribute('data-go-checkout')) { show('checkout'); form.amount.value = total(); }
    else if (t.hasAttribute('data-back-to-cart')) { show('items'); }
    else if (t.hasAttribute('data-amount')) {
      form.amount.value = t.getAttribute('data-amount') === 'half' ? Math.max(1, Math.round(total() / 2)) : total();
      U.setError(form.amount, '');
    }
  });
  document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape' && !overlay.hidden) close(); });

  function showError(m) { errBox.textContent = m; errBox.hidden = !m; }

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    showError('');
    var d = {}; new FormData(form).forEach(function (v, k) { d[k] = v; });
    var ok = true;
    if (!d.full_name || d.full_name.trim().length < 2) { U.setError(form.full_name, 'Please enter your full name.'); ok = false; } else U.setError(form.full_name, '');
    if (!U.isPhone(d.phone)) { U.setError(form.phone, 'Enter a valid Safaricom number, e.g. 0712 345 678.'); ok = false; } else U.setError(form.phone, '');
    var amt = U.parseAmount(d.amount);
    if (amt === null || amt < WNO.minAmount || amt > WNO.maxAmount) { U.setError(form.amount, 'Enter a whole amount from KES ' + WNO.minAmount.toLocaleString() + ' to KES ' + WNO.maxAmount.toLocaleString() + '.'); ok = false; } else U.setError(form.amount, '');
    if (!ok) return;

    var btn = form.querySelector('[type=submit]'); btn.disabled = true;
    show('status');
    WNOMpesa.render(vStatus, { state: 'sending', message: 'Creating your order...' });

    var order = { full_name: d.full_name, phone: d.phone, delivery_location: d.delivery_location,
      items: items().map(function (i) { return { id: i.p.id, qty: i.qty }; }) };
    WNOMpesa.post('/api/checkout.php', order).then(function (res) {
      if (!res.ok) { throw new Error(res.error || 'Could not create the order.'); }
      return WNOMpesa.start({ phone: d.phone, amount: amt, order_ref: res.order_ref, payer_name: d.full_name }, function (u) {
        if (u.state === 'error') { backToForm(u.message); return; }
        WNOMpesa.render(vStatus, u, function () { backToForm(''); });
        if (u.state === 'success') { cart = {}; save(); renderBadges(); }
        if (u.state === 'success' || u.state === 'waiting') {
          var extra = document.createElement('p'); extra.className = 'order-ref-line';
          extra.innerHTML = 'Order reference: <strong class="ref-code">' + esc(res.order_ref) + '</strong>';
          vStatus.querySelector('.submitted-state').appendChild(extra);
        }
      });
    }).catch(function (e) { backToForm(e.message || 'Something went wrong.'); });

    function backToForm(msg) { btn.disabled = false; show('checkout'); showError(msg); }
  });

  renderBadges();
})();
