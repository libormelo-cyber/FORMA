(function () {
  'use strict';
  var b = document.querySelector('.burger'), n = document.querySelector('.nav nav');
  if (b) b.addEventListener('click', function () { n.classList.toggle('open'); b.setAttribute('aria-expanded', n.classList.contains('open')); });
  // ceník se načítá živě z databáze aplikace, takže nikdy neukazuje jiné ceny, než jaké platí
  var box = document.getElementById('packages');
  if (box) {
    fetch('/api/packages').then(function (r) { return r.json(); }).then(function (list) {
      if (!Array.isArray(list) || !list.length) throw 0;
      box.innerHTML = list.map(function (p, i) {
        var f = (p.features || []).map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('');
        return '<div class="card price"><h3>' + esc(p.name) + '</h3><p>' + esc(p.tagline || '') + '</p><div class="amt">' + (p.price ? p.price.toLocaleString('cs-CZ') + ' Kč <small>/ měsíc</small>' : 'Zdarma') + '</div><ul>' + f + '</ul><a class="btn' + (i ? ' alt' : '') + '" href="/dotaznik">Vyzkoušet</a></div>';
      }).join('');
      box.className = 'grid g' + Math.min(4, Math.max(2, list.length));
    }).catch(function () { box.innerHTML = '<div class="card"><h3>Ceník uvidíš v aplikaci</h3><p>Po vyplnění krátkého dotazníku ti nabídneme balíček, který sedí k tvému cíli.</p><p><a class="btn" href="/dotaznik">Vyplnit dotazník</a></p></div>'; });
  }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
})();
