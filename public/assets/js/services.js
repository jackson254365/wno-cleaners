/* Services page: show only the fields that belong to the chosen service type */
(function () {
  var type = document.getElementById('request_type');
  if (!type) return;
  function sync() {
    document.querySelectorAll('[data-show-for]').forEach(function (el) {
      var show = el.getAttribute('data-show-for') === type.value;
      el.hidden = !show;
      el.querySelectorAll('select, input').forEach(function (f) { f.disabled = !show; });
    });
  }
  type.addEventListener('change', sync);
  sync();
  if (location.hash === '#request') {
    var el = document.getElementById('request');
    if (el) setTimeout(function () { el.scrollIntoView({ behavior: 'smooth' }); }, 60);
  }
})();
