/* Standalone M-Pesa payment page */
(function () {
  var form = document.getElementById('pay-form');
  if (!form) return;
  var status = document.getElementById('pay-status');
  var errBox = document.getElementById('pay-error');
  var btn = document.getElementById('pay-submit');
  var amountInput = document.getElementById('pay-amount');
  var U = window.WNOUtil;

  form.querySelectorAll('[data-set-amount]').forEach(function (b) {
    b.addEventListener('click', function () { amountInput.value = b.getAttribute('data-set-amount'); amountInput.focus(); U.setError(amountInput, ''); });
  });

  function showError(msg) { errBox.textContent = msg; errBox.hidden = !msg; }

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    showError('');
    var data = {};
    new FormData(form).forEach(function (v, k) { data[k] = v; });
    if (!U.isPhone(data.phone)) { U.setError(form.phone, 'Enter a valid Safaricom number, e.g. 0712 345 678.'); form.phone.focus(); return; }
    U.setError(form.phone, '');
    var amt = U.parseAmount(data.amount);
    if (amt === null || amt < WNO.minAmount || amt > WNO.maxAmount) {
      U.setError(amountInput, 'Enter a whole amount from KES ' + WNO.minAmount.toLocaleString() + ' to KES ' + WNO.maxAmount.toLocaleString() + '.'); amountInput.focus(); return;
    }
    U.setError(amountInput, '');
    data.amount = amt;
    btn.disabled = true;
    form.hidden = true; status.hidden = false;
    function again() { form.hidden = false; status.hidden = true; btn.disabled = false; }
    WNOMpesa.start(data, function (u) {
      if (u.state === 'error') { again(); showError(u.message); return; }
      WNOMpesa.render(status, u, again);
      if (u.state === 'success') { btn.disabled = false; }
    });
  });
})();
