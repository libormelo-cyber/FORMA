(function () {
  var root = document.querySelector('.explorer');
  if (!root) return;
  var cards = [].slice.call(root.querySelectorAll('.pcard'));
  var boxes = [].slice.call(root.querySelectorAll('[data-facet]'));
  var search = root.querySelector('.ex-search input');
  var panel = root.querySelector('.filters-panel');
  var category = root.getAttribute('data-kategorie') || '';
  var categoryName = category ? document.querySelector('.ex-head h1').textContent : '';

  function norm(s) { return (s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, ' ').trim(); }
  cards.forEach(function (c) { c._text = norm(c.getAttribute('data-search')); });

  function selected() {
    var s = {};
    boxes.forEach(function (b) { if (b.checked) (s[b.getAttribute('data-facet')] = s[b.getAttribute('data-facet')] || []).push(b.value); });
    return s;
  }
  function matches(card, sel, words, skip) {
    if (category && card.getAttribute('data-kategorie') !== category) return false;
    for (var k in sel) if (k !== skip && sel[k].indexOf(card.getAttribute('data-' + k)) < 0) return false;
    return words.every(function (w) { return card._text.indexOf(w) > -1; });
  }
  function plural(n) { return n === 1 ? 'produkt' : n >= 2 && n <= 4 ? 'produkty' : 'produktů'; }

  function apply(writeUrl) {
    var sel = selected(), words = norm(search.value).split(' ').filter(Boolean), n = 0;
    cards.forEach(function (c) { var ok = matches(c, sel, words); c.hidden = !ok; if (ok) n++; });
    root.querySelectorAll('.group').forEach(function (g) {
      var k = g.querySelectorAll('.pcard:not([hidden])').length;
      g.hidden = !k; g.querySelector('h2 span').textContent = k;
    });
    // počty u voleb ukazují, kolik produktů by volba přinesla
    boxes.forEach(function (b) {
      var key = b.getAttribute('data-facet');
      var k = cards.filter(function (c) { return c.getAttribute('data-' + key) === b.value && matches(c, sel, words, key); }).length;
      b.parentNode.querySelector('em').textContent = k;
      b.parentNode.classList.toggle('none', !k && !b.checked);
    });
    root.querySelectorAll('.ex-count .n, .fp-apply .n').forEach(function (e) { e.textContent = n; });
    root.querySelector('.ex-count .w').textContent = plural(n);
    root.querySelector('.ex-empty').hidden = n > 0;

    var tags = root.querySelector('.active-filters');
    tags.textContent = '';
    function tag(label, off) {
      var t = document.createElement('button');
      t.type = 'button'; t.className = 'ftag'; t.textContent = label + ' ×'; t.setAttribute('aria-label', 'Zrušit filtr ' + label);
      t.addEventListener('click', off); tags.appendChild(t);
    }
    if (category) tag(categoryName, function () { category = ''; apply(true); });
    boxes.forEach(function (b) { if (b.checked) tag(b.parentNode.querySelector('span').textContent, function () { b.checked = false; apply(true); }); });

    if (writeUrl) {
      var q = new URLSearchParams();
      Object.keys(sel).forEach(function (k) { q.set(k, sel[k].join(',')); });
      if (search.value.trim()) q.set('q', search.value.trim());
      var base = search.form.getAttribute('action');
      var s = q.toString();
      history.replaceState(null, '', category ? location.pathname + (s ? '?' + s : '') : base + (s ? '?' + s : ''));
    }
  }

  // obnovení filtrů z adresy (tlačítko zpět, sdílený odkaz)
  var params = new URLSearchParams(location.search);
  boxes.forEach(function (b) {
    var v = params.get(b.getAttribute('data-facet'));
    if (v && v.split(',').indexOf(b.value) > -1) b.checked = true;
  });
  if (params.get('q')) search.value = params.get('q');

  function view(v) {
    root.classList.toggle('as-list', v === 'list');
    root.querySelectorAll('[data-view]').forEach(function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-view') === v); });
    try { localStorage.setItem('qt_view', v); } catch (e) {}
  }
  function drawer(open) { panel.classList.toggle('open', open); document.body.classList.toggle('no-scroll', open); }

  root.addEventListener('change', function (e) { if (e.target.matches('[data-facet]')) apply(true); });
  search.addEventListener('input', function () { apply(true); });
  search.form.addEventListener('submit', function (e) { e.preventDefault(); search.blur(); });
  root.addEventListener('click', function (e) {
    var v = e.target.closest('[data-view]');
    if (v) view(v.getAttribute('data-view'));
    if (e.target.closest('.ex-filter-btn')) drawer(true);
    if (e.target.closest('.fp-close, .fp-apply')) drawer(false);
    if (e.target.closest('.ex-reset')) { boxes.forEach(function (b) { b.checked = false; }); search.value = ''; category = ''; apply(true); }
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') drawer(false); });
  document.addEventListener('cart:changed', function (e) {
    var c = root.querySelector('.ex-cart');
    c.hidden = !e.detail; c.querySelector('.n').textContent = e.detail;
  });
  try { if (localStorage.getItem('qt_view') === 'list') view('list'); } catch (e) {}
  apply(false);
})();
