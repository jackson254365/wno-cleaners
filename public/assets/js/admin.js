/* Admin area behaviour: sidebar toggle and the "send M-Pesa prompt" forms (any amount). */
(function () {
  'use strict';

  var menu = document.getElementById('admin-menu');
  var side = document.getElementById('admin-side');
  if (menu && side) {
    menu.addEventListener('click', function () { side.classList.toggle('open'); });
  }

  var U = window.WNOUtil, WNO = window.WNO;

  document.querySelectorAll('[data-stk-form]').forEach(function (form) {
    var errBox = form.querySelector('[data-stk-error]');
    var status = form.parentElement.querySelector('[data-stk-status]');
    var btn = form.querySelector('[type=submit]');

    form.querySelectorAll('[data-set-amount]').forEach(function (b) {
      b.addEventListener('click', function () { form.amount.value = b.getAttribute('data-set-amount'); U.setError(form.amount, ''); });
    });

    function showError(m) { errBox.textContent = m; errBox.hidden = !m; }

    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      showError('');
      var data = {};
      new FormData(form).forEach(function (v, k) { data[k] = v; });
      if (!U.isPhone(data.phone)) { U.setError(form.phone, 'Enter a valid Safaricom number, e.g. 0712 345 678.'); return; }
      U.setError(form.phone, '');
      var amt = U.parseAmount(data.amount);
      if (amt === null || amt < WNO.minAmount || amt > WNO.maxAmount) {
        U.setError(form.amount, 'Enter a whole amount from KES ' + WNO.minAmount.toLocaleString() + ' to KES ' + WNO.maxAmount.toLocaleString() + '.');
        return;
      }
      U.setError(form.amount, '');
      data.amount = amt;
      btn.disabled = true;
      status.hidden = false;
      WNOMpesa.start(data, function (u) {
        if (u.state === 'error') { btn.disabled = false; status.hidden = true; showError(u.message); return; }
        WNOMpesa.render(status, u, function () { status.hidden = true; btn.disabled = false; });
        if (u.state !== 'sending' && u.state !== 'waiting') {
          btn.disabled = false;
          if (u.state === 'success' && form.hasAttribute('data-reload')) setTimeout(function () { location.reload(); }, 2500);
        }
      });
    });
  });
})();
