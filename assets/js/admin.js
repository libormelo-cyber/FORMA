(function () {
  var dirty = false;
  document.addEventListener('submit', function (e) {
    var m = e.target.getAttribute && e.target.getAttribute('data-confirm');
    if (m && !window.confirm(m)) { e.preventDefault(); return; }
    dirty = false;
  });
  // upozornění na neuložené změny
  document.querySelectorAll('form[data-warn]').forEach(function (f) {
    f.addEventListener('input', function () { dirty = true; });
  });
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

  // nápověda si pamatuje, že jste ji zavřeli
  document.querySelectorAll('details[data-help]').forEach(function (d) {
    var k = 'qt_help_' + d.getAttribute('data-help');
    try { if (localStorage.getItem(k) === '1') d.open = true; } catch (e) {}
    d.addEventListener('toggle', function () { try { localStorage.setItem(k, d.open ? '1' : '0'); } catch (e) {} });
  });

  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-generate]');
    if (!b) return;
    var abc = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789', r = new Uint32Array(14), p = '';
    crypto.getRandomValues(r);
    r.forEach(function (n) { p += abc[n % abc.length]; });
    b.closest('form').querySelector('input[name=password]').value = p;
  });

  document.addEventListener('change', function (e) {
    var t = e.target;
    if (t.matches('[data-show-password]')) {
      t.closest('form').querySelectorAll('input[type=password], input[data-pw]').forEach(function (i) {
        i.setAttribute('data-pw', '1'); i.type = t.checked ? 'text' : 'password';
      });
    }
    if (t.matches('[data-image]') && t.files[0]) {
      var img = document.querySelector('[data-preview]');
      if (t.files[0].size > 5 * 1024 * 1024) { alert('Fotka je větší než 5 MB. Vyberte menší.'); t.value = ''; return; }
      img.src = URL.createObjectURL(t.files[0]);
    }
  });

  function norm(t) { return (t || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); }

  // okamžité zúžení seznamu
  document.querySelectorAll('[data-live]').forEach(function (input) {
    var rows = [].slice.call(document.querySelectorAll(input.getAttribute('data-live') + ' tr[data-text]'));
    var out = document.querySelector('[data-count]');
    function run() {
      var words = norm(input.value).split(/\s+/).filter(Boolean), n = 0;
      rows.forEach(function (r) {
        var t = norm(r.getAttribute('data-text'));
        var ok = words.every(function (w) { return t.indexOf(w) > -1; });
        r.hidden = !ok; if (ok) n++;
      });
      if (out) out.textContent = n + (n === 1 ? ' produkt' : n >= 2 && n <= 4 ? ' produkty' : ' produktů');
    }
    input.addEventListener('input', run);
    run();
  });

  // přepínač „Na webu“ se uloží sám
  document.addEventListener('change', function (e) {
    var f = e.target.closest && e.target.closest('form[data-toggle]');
    if (!f) return;
    var box = e.target, d = new FormData(f);
    d.append('ajax', '1'); box.disabled = true;
    fetch(f.getAttribute('action'), { method: 'POST', body: d, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        box.checked = !!j.active; box.disabled = false;
        f.querySelector('span').textContent = j.active ? 'Na webu' : 'Skrytý';
        f.closest('tr').classList.toggle('off', !j.active);
      })
      .catch(function () { box.checked = !box.checked; box.disabled = false; alert('Nepodařilo se uložit. Obnovte stránku a zkuste to znovu.'); });
  });

  // přetažení fotky
  var drop = document.querySelector('[data-drop]');
  if (drop) {
    ['dragenter', 'dragover'].forEach(function (n) { drop.addEventListener(n, function (e) { e.preventDefault(); drop.classList.add('over'); }); });
    ['dragleave', 'drop'].forEach(function (n) { drop.addEventListener(n, function (e) { e.preventDefault(); drop.classList.remove('over'); }); });
    drop.addEventListener('drop', function (e) {
      if (!e.dataTransfer.files.length) return;
      var input = drop.querySelector('input[type=file]');
      input.files = e.dataTransfer.files;
      input.dispatchEvent(new Event('change', { bubbles: true }));
      dirty = true;
    });
  }

  // náhled toho, co uvidí zákazník
  if (document.querySelector('[data-peek-out]')) {
    var peek = function () {
      var v = function (k) { var i = document.querySelector('[data-peek="' + k + '"]'); return i ? i.value.trim() : ''; };
      document.querySelector('[data-peek-out="name"]').textContent = v('name') || 'Název produktu';
      document.querySelector('[data-peek-out="code"]').textContent = v('code') ? 'kód ' + v('code') : '';
      document.querySelector('[data-peek-out="specs"]').textContent = [].slice.call(document.querySelectorAll('[data-peek-spec]'))
        .filter(function (i) { return i.value.trim(); })
        .map(function (i) { return i.getAttribute('data-peek-spec') + ': ' + i.value.trim(); }).join(' · ');
    };
    document.addEventListener('input', peek);
    peek();
  }
})();
