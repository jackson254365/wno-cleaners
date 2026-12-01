/* Wild N Out Cleaners - shared front-end behaviour: mobile menu, client-side validation, cascading location picker */
(function () {
  'use strict';

  // ---------- Mobile menu ----------
  var menuBtn = document.getElementById('menu-button');
  var nav = document.getElementById('main-nav');
  if (menuBtn && nav) {
    menuBtn.addEventListener('click', function () {
      var open = nav.classList.toggle('is-open');
      menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // ---------- Validation helpers (shared with other scripts via window.WNOUtil) ----------
  var PHONE_RE = /^(?:\+?254|0)?[17]\d{8}$/;
  function cleanPhone(v) { return String(v || '').replace(/[\s\-().]/g, ''); }
  function isPhone(v) { return PHONE_RE.test(cleanPhone(v)); }
  function parseAmount(v) {
    var s = String(v || '').toLowerCase().trim().replace(/^(kes|ksh|kshs)\.?\s*/, '').replace(/[,\s]/g, '');
    return /^\d+(\.0+)?$/.test(s) ? parseInt(s, 10) : null;
  }
  function kes(n) { return 'KES ' + Number(n).toLocaleString('en-KE'); }
  window.WNOUtil = { isPhone: isPhone, parseAmount: parseAmount, kes: kes, cleanPhone: cleanPhone };

  function setError(field, msg) {
    var label = field.closest('label') || field.parentElement;
    var old = label.querySelector('.field-error.js');
    if (old) old.remove();
    field.classList.toggle('invalid', !!msg);
    if (msg) {
      var em = document.createElement('em');
      em.className = 'field-error js';
      em.textContent = msg;
      label.appendChild(em);
    }
  }

  function validateField(f) {
    if (f.disabled || f.closest('[hidden]') || f.type === 'hidden') { setError(f, ''); return true; }
    var v = (f.value || '').trim();
    var msg = '';
    if (f.required && v === '') msg = f.tagName === 'SELECT' ? 'Please choose an option.' : 'This field is required.';
    else if (f.name === 'phone' && v !== '' && !isPhone(v)) msg = 'Enter a valid Kenyan mobile number, e.g. 0712 345 678.';
    else if (f.type === 'email' && v !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) msg = 'That email address does not look right.';
    else if (f.minLength > 0 && v !== '' && v.length < f.minLength) msg = 'Use at least ' + f.minLength + ' characters.';
    setError(f, msg);
    return msg === '';
  }
  window.WNOUtil.validateField = validateField;
  window.WNOUtil.setError = setError;

  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      var ok = true, first = null;
      form.querySelectorAll('input, select, textarea').forEach(function (f) {
        if (!validateField(f)) { ok = false; first = first || f; }
      });
      if (!ok) { ev.preventDefault(); first.focus(); }
    });
    form.addEventListener('blur', function (ev) {
      if (ev.target.matches && ev.target.matches('input, select, textarea')) validateField(ev.target);
    }, true);
  });

  // ---------- Cascading location picker: County > District > Location > Ward ----------
  document.querySelectorAll('.location-picker').forEach(function (picker) {
    var tree = {};
    try { tree = JSON.parse(picker.getAttribute('data-tree') || '{}'); } catch (e) { /* ignore */ }
    var county = picker.querySelector('[name=county]');
    var sub = picker.querySelector('[name=sub_county]');
    var loc = picker.querySelector('[name=location]');
    var ward = picker.querySelector('[name=ward]');

    function fill(select, values, placeholder) {
      var keep = select.getAttribute('data-old') || '';
      select.innerHTML = '';
      var first = document.createElement('option');
      first.value = ''; first.textContent = placeholder;
      select.appendChild(first);
      values.forEach(function (v) {
        var o = document.createElement('option');
        o.value = v; o.textContent = v;
        if (v === keep) o.selected = true;
        select.appendChild(o);
      });
      select.disabled = values.length === 0;
      select.removeAttribute('data-old');
      // single choice? select it for convenience
      if (values.length === 1 && select.value === '') select.value = values[0];
    }
    function onCounty() {
      var subs = county.value && tree[county.value] ? Object.keys(tree[county.value]) : [];
      fill(sub, subs, 'Select district'); onSub();
    }
    function onSub() {
      var locs = county.value && sub.value && tree[county.value][sub.value] ? Object.keys(tree[county.value][sub.value]) : [];
      fill(loc, locs, 'Select location'); onLoc();
    }
    function onLoc() {
      var wards = county.value && sub.value && loc.value && tree[county.value][sub.value][loc.value] ? tree[county.value][sub.value][loc.value] : [];
      fill(ward, wards, 'Select ward');
    }
    fill(county, Object.keys(tree), 'Select county');
    county.addEventListener('change', onCounty);
    sub.addEventListener('change', onSub);
    loc.addEventListener('change', onLoc);
    onCounty();
  });
})();
