/* Shop page: category tabs, search and sort (client-side filtering of server-rendered cards) */
(function () {
  var grid = document.getElementById('product-grid');
  if (!grid) return;
  var cards = Array.prototype.slice.call(grid.querySelectorAll('.product-card'));
  var tabs = document.querySelectorAll('.category-tabs [data-filter-cat]');
  var search = document.getElementById('product-search');
  var sort = document.getElementById('product-sort');
  var count = document.getElementById('product-count');
  var none = document.getElementById('no-products');
  var cat = 'All products';
  var params = new URLSearchParams(location.search);
  if (params.get('cat')) cat = params.get('cat');
  var original = cards.slice();

  function apply() {
    var q = (search.value || '').toLowerCase().trim();
    var shown = 0;
    var list = original.slice();
    if (sort.value === 'low') list.sort(function (a, b) { return a.dataset.price - b.dataset.price; });
    if (sort.value === 'high') list.sort(function (a, b) { return b.dataset.price - a.dataset.price; });
    list.forEach(function (c) { grid.appendChild(c); });
    original.forEach(function (c) {
      var match = (cat === 'All products' || c.dataset.category === cat) && (!q || c.dataset.name.indexOf(q) !== -1);
      c.hidden = !match;
      if (match) shown++;
    });
    tabs.forEach(function (t) { t.classList.toggle('active', t.getAttribute('data-filter-cat') === cat); });
    count.textContent = shown + ' product' + (shown === 1 ? '' : 's');
    none.hidden = shown !== 0;
  }
  document.querySelectorAll('[data-filter-cat]').forEach(function (b) {
    b.addEventListener('click', function () {
      cat = b.getAttribute('data-filter-cat'); apply();
      if (b.classList.contains('purpose-card')) document.querySelector('.shop-toolbar').scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  });
  search.addEventListener('input', apply);
  sort.addEventListener('change', apply);
  apply();
})();
