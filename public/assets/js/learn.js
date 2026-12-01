/* Learn page: filter the topic accordion by category */
(function () {
  var chips = document.querySelectorAll('[data-topic-cat]');
  var items = document.querySelectorAll('#topic-list details');
  chips.forEach(function (c) {
    c.addEventListener('click', function () {
      var cat = c.getAttribute('data-topic-cat');
      chips.forEach(function (x) { x.classList.toggle('active', x === c); });
      items.forEach(function (d) { d.hidden = !(cat === 'All' || d.dataset.category === cat); });
    });
  });
})();
