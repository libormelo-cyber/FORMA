(function () {
  var b = document.querySelector('.burger'), n = document.getElementById('nav');
  if (b && n) b.addEventListener('click', function () {
    var o = n.classList.toggle('open');
    b.setAttribute('aria-expanded', o ? 'true' : 'false');
  });

  // Přidání do poptávky bez přenačtení stránky (formuláře fungují i bez JS)
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f.classList || !f.classList.contains('add-form') || !window.fetch) return;
    e.preventDefault();
    var btn = f.querySelector('button[type=submit]'), old = btn.textContent;
    var d = new FormData(f); d.append('ajax', '1');
    btn.disabled = true;
    fetch(f.action, { method: 'POST', body: d, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        var c = document.getElementById('cart-badge');
        if (c && j.count !== undefined) c.textContent = j.count;
        document.dispatchEvent(new CustomEvent('cart:changed', { detail: j.count }));
        btn.textContent = 'Přidáno';
        setTimeout(function () { btn.textContent = old; btn.disabled = false; }, 1400);
      })
      .catch(function () { f.submit(); });
  });
})();

(function () {
  // Zvětšení obrázku
  document.addEventListener('click', function (e) {
    var z = e.target.closest && e.target.closest('[data-zoom]');
    if (!z) return;
    var box = document.createElement('div'), img = new Image();
    box.className = 'lightbox'; img.src = z.getAttribute('data-zoom'); img.alt = '';
    box.appendChild(img); document.body.appendChild(box);
    function close() { box.remove(); document.removeEventListener('keydown', esc); }
    function esc(ev) { if (ev.key === 'Escape') close(); }
    box.addEventListener('click', close); document.addEventListener('keydown', esc);
  });

  // Filtry a přepínač karty / tabulka
  document.querySelectorAll('.listing').forEach(function (l) {
    var active = {};
    function apply() {
      var n = 0;
      l.querySelectorAll('.product, .bulk tbody tr').forEach(function (el) {
        var ok = Object.keys(active).every(function (k) { return !active[k].length || active[k].indexOf(el.getAttribute('data-' + k)) > -1; });
        el.hidden = !ok;
        if (ok && el.classList.contains('product')) n++;
      });
      var c = l.querySelector('.count-n');
      if (c) c.textContent = n + (n === 1 ? ' produkt' : n >= 2 && n <= 4 ? ' produkty' : ' produktů');
    }
    function view(v) {
      l.querySelector('.view-grid').hidden = v !== 'grid';
      l.querySelector('.view-table').hidden = v !== 'table';
      l.querySelectorAll('[data-view]').forEach(function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-view') === v); });
      try { localStorage.setItem('qt_view', v); } catch (e) {}
    }
    l.addEventListener('click', function (e) {
      var f = e.target.closest('[data-filter]'), v = e.target.closest('[data-view]');
      if (v) view(v.getAttribute('data-view'));
      if (f) {
        var k = f.getAttribute('data-filter'), val = f.getAttribute('data-value'), on = f.getAttribute('aria-pressed') !== 'true';
        active[k] = (active[k] || []).filter(function (x) { return x !== val; });
        if (on) active[k].push(val);
        f.setAttribute('aria-pressed', on);
        apply();
      }
    });
    try { if (localStorage.getItem('qt_view') === 'table') view('table'); } catch (e) {}
  });

  // Kalkulačka balení / palet na detailu
  var o = document.querySelector('.order');
  if (o) {
    var input = o.querySelector('input[name=qty]'), out = o.querySelector('.calc');
    var pack = +o.getAttribute('data-pack'), pallet = +o.getAttribute('data-pallet');
    var update = function () {
      var q = Math.max(1, parseInt(input.value, 10) || 1), t = [];
      if (pack) t.push('= ' + (q * pack).toLocaleString('cs-CZ') + ' ks');
      if (pallet) {
        var pl = Math.round(q / pallet * 100) / 100;
        t.push(pl.toLocaleString('cs-CZ') + (pl === 1 ? ' paleta' : pl % 1 || (pl >= 2 && pl <= 4) ? ' palety' : ' palet'));
      }
      out.textContent = t.join(' · ');
    };
    o.addEventListener('click', function (e) {
      var s = e.target.closest('[data-step]');
      if (s) input.value = Math.max(1, (parseInt(input.value, 10) || 1) + +s.getAttribute('data-step'));
      if (e.target.closest('[data-pallet-add]')) {
        var q = parseInt(input.value, 10) || 0;
        input.value = q <= 1 ? pallet : q + pallet;
      }
      update();
    });
    input.addEventListener('input', update);
    update();
  }
})();
