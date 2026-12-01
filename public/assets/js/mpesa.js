/* M-Pesa STK Push client: send a prompt for ANY amount, then poll until the customer approves, cancels or it times out. */
(function () {
  'use strict';
  var WNO = window.WNO || {};

  function post(path, data) {
    return fetch(WNO.base + path, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': WNO.csrf, 'Accept': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify(data)
    }).then(function (r) { return r.json().catch(function () { return { ok: false, error: 'Unexpected server response.' }; }); });
  }

  /**
   * start({phone, amount, order_ref?, payer_name?, account_ref?, description?}, onUpdate)
   * onUpdate({state:'sending'|'waiting'|'success'|'failed'|'cancelled'|'timeout'|'error', message, receipt, amount, public_ref, demo})
   */
  function start(data, onUpdate) {
    onUpdate({ state: 'sending', message: 'Sending the prompt to your phone...' });
    return post('/api/mpesa-stk.php', data).then(function (res) {
      if (!res.ok) { onUpdate({ state: 'error', message: res.error || 'Could not send the prompt.' }); return null; }
      var demo = res.mode === 'simulation';
      onUpdate({ state: 'waiting', message: res.message, public_ref: res.public_ref, demo: demo });
      poll(res.public_ref, demo, onUpdate);
      return res;
    }).catch(function () { onUpdate({ state: 'error', message: 'Network problem. Check your connection and try again.' }); });
  }

  function poll(ref, demo, onUpdate) {
    var tries = 0;
    (function tick() {
      tries++;
      fetch(WNO.base + '/api/mpesa-status.php?ref=' + encodeURIComponent(ref), { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (s) {
          if (s.ok && s.status !== 'pending') {
            onUpdate({ state: s.status, message: s.message, receipt: s.receipt, amount: s.amount, public_ref: ref, demo: demo });
            return;
          }
          if (tries > 70) { onUpdate({ state: 'timeout', message: 'We did not get a response from your phone in time.', public_ref: ref, demo: demo }); return; }
          setTimeout(tick, 3000);
        })
        .catch(function () { setTimeout(tick, 4000); });
    })();
  }

  /** Render a status card into an element. */
  function render(el, u, retryHandler) {
    var kes = window.WNOUtil.kes;
    var icons = {
      success: '<div class="success-icon"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></div>',
      fail: '<div class="success-icon fail"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></div>',
      wait: '<div class="spinner" aria-hidden="true"></div>'
    };
    var html = '';
    var demo = u.demo ? '<p class="demo-tag">Demo mode: simulated payment, no money moved.</p>' : '';
    if (u.state === 'sending' || u.state === 'waiting') {
      html = icons.wait + '<h3>Check your phone</h3><p>' + esc(u.message || '') + '<br>Enter your M-Pesa PIN to approve.</p>' + demo;
    } else if (u.state === 'success') {
      html = icons.success + '<h3>Payment received.</h3><p>' + (u.amount ? kes(u.amount) + ' paid. ' : '') + 'M-Pesa receipt: <strong class="ref-code">' + esc(u.receipt || '-') + '</strong></p>' + demo;
    } else {
      var title = u.state === 'cancelled' ? 'Payment cancelled' : (u.state === 'timeout' ? 'No response' : 'Payment not completed');
      html = icons.fail + '<h3>' + title + '</h3><p>' + esc(u.message || 'Something went wrong.') + '</p><button type="button" class="button button-outline" data-retry>Try again</button>';
    }
    el.innerHTML = '<div class="submitted-state pay-state">' + html + '</div>';
    var rb = el.querySelector('[data-retry]');
    if (rb && retryHandler) rb.addEventListener('click', retryHandler);
  }
  function esc(s) { var d = document.createElement('div'); d.textContent = String(s == null ? '' : s); return d.innerHTML; }

  window.WNOMpesa = { start: start, render: render, post: post };
})();
