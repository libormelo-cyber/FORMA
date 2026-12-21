(function () {
  var root = document.querySelector('.explorer');
  if (!root) return;
  var cards = [].slice.call(root.querySelectorAll('.pcard'));
  var boxes = [].slice.call(root.querySelectorAll('[data-facet]'));
  var search = root.querySelector('.ex-search input');
  var panel = root.querySelector('.filters-panel');
  var typeBtns = [].slice.call(root.querySelectorAll('[data-type]'));
  var sortSel = root.querySelector('.ex-sort select');
  var calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var category = root.getAttribute('data-kategorie') || '';
  var categoryName = category ? document.querySelector('.ex-hero h1').textContent : '';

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

  // plynulé přeskládání: karty dojedou na nové místo, nově zobrazené se objeví
  function snapshot() {
    var m = new Map();
    cards.forEach(function (c) {
      if (c.hidden || c.closest('.group').hidden) return;
      var r = c.getBoundingClientRect();
      if (r.bottom > 0 && r.top < window.innerHeight) m.set(c, r);
    });
    return m;
  }
  function animate(before) {
    if (calm || !document.body.animate) return;
    var n = 0;
    cards.forEach(function (c) {
      if (c.hidden) return;
      var r = c.getBoundingClientRect();
      if (r.bottom <= 0 || r.top >= window.innerHeight) return;
      var o = before.get(c), ease = 'cubic-bezier(.2,.7,.2,1)';
      if (o) {
        if (o.left !== r.left || o.top !== r.top) c.animate([{ transform: 'translate(' + (o.left - r.left) + 'px,' + (o.top - r.top) + 'px)' }, { transform: 'none' }], { duration: 420, easing: ease });
      } else {
        c.animate([{ opacity: 0, transform: 'translateY(18px) scale(.97)' }, { opacity: 1, transform: 'none' }], { duration: 380, delay: Math.min(n++, 8) * 35, easing: ease, fill: 'backwards' });
      }
    });
  }

  // řazení uvnitř skupin
  cards.forEach(function (c, i) {
    c._order = i;
    c._name = c.querySelector('h3').textContent;
    c._ply = +c.getAttribute('data-vrstvy') || 0;
    var dt = c.querySelectorAll('.pc-specs dt')[1], dd = c.querySelectorAll('.pc-specs dd')[1];
    c._size = dt && dt.textContent === 'Návin' ? parseFloat(dd.textContent.replace(',', '.')) || 0 : 0;
  });
  function sort() {
    var by = sortSel.value;
    root.querySelectorAll('.group .pgrid').forEach(function (grid) {
      [].slice.call(grid.children).sort(function (a, b) {
        var d = by === 'name' ? a._name.localeCompare(b._name, 'cs', { numeric: true }) : by === 'size' ? b._size - a._size : by === 'ply' ? b._ply - a._ply : 0;
        return d || a._order - b._order;
      }).forEach(function (c) { grid.appendChild(c); });
    });
  }

  function apply(writeUrl) {
    var before = writeUrl ? snapshot() : null;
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
    // dlaždice s druhy a počty vybraných voleb
    typeBtns.forEach(function (btn) {
      var t = btn.getAttribute('data-type');
      var k = cards.filter(function (c) { return (!t || c.getAttribute('data-typ') === t) && matches(c, sel, words, 'typ'); }).length;
      btn.querySelector('small').textContent = k;
      btn.setAttribute('aria-pressed', t ? String((sel.typ || []).indexOf(t) > -1) : String(!sel.typ));
      btn.classList.toggle('none', !k);
    });
    root.querySelectorAll('details.facet').forEach(function (d) {
      var k = d.querySelectorAll('input:checked').length;
      d.querySelector('summary i').textContent = k || '';
      d.classList.toggle('on', k > 0);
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
      animate(before);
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
  function drawer(open) {
    panel.classList.toggle('open', open); document.body.classList.toggle('no-scroll', open);
    root.querySelectorAll('details.facet').forEach(function (d) { d.open = open; });
  }

  root.addEventListener('change', function (e) { if (e.target.matches('[data-facet]')) apply(true); });
  search.addEventListener('input', function () { apply(true); });
  search.form.addEventListener('submit', function (e) { e.preventDefault(); search.blur(); });
  sortSel.addEventListener('change', function () { var before = snapshot(); sort(); animate(before); });
  // v liště je otevřená vždy jen jedna nabídka
  document.addEventListener('click', function (e) {
    if (panel.classList.contains('open')) return;
    root.querySelectorAll('details.facet[open]').forEach(function (d) { if (!d.contains(e.target)) d.open = false; });
  });
  root.addEventListener('click', function (e) {
    var t = e.target.closest('[data-type]');
    if (t) {
      var v = t.getAttribute('data-type'), was = t.getAttribute('aria-pressed') === 'true';
      boxes.forEach(function (b) { if (b.getAttribute('data-facet') === 'typ') b.checked = !was && b.value === v; });
      category = '';
      apply(true);
    }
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
