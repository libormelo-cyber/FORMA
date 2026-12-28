(function () {
  'use strict';
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  var b = document.querySelector('.burger'), n = document.querySelector('.nav nav');
  if (b) b.addEventListener('click', function () { n.classList.toggle('open'); b.setAttribute('aria-expanded', n.classList.contains('open')); });
  // ikony místo emoji
  var P = { users: 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75', heart: 'M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7z', chart: 'M3 3v18h18M7 14l4-4 4 4 5-6', watch: 'M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8M9 6l1-4h4l1 4M9 18l1 4h4l1-4M12 10v2l1 1', map: 'M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0zM12 7a3 3 0 1 0 0 6 3 3 0 0 0 0-6', chat: 'M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z', calendar: 'M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z', medal: 'M12 15a6 6 0 1 0 0-12 6 6 0 0 0 0 12M8.2 13.9L7 22l5-3 5 3-1.2-8.1', target: 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20M12 18a6 6 0 1 0 0-12 6 6 0 0 0 0 12M12 14a2 2 0 1 0 0-4 2 2 0 0 0 0 4', coin: 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20M14.5 9a3 3 0 0 0-5 1.5c0 3 5 2 5 5a3 3 0 0 1-5 1.5M12 6v2M12 16v2', lock: 'M5 11h14v10H5zM8 11V7a4 4 0 0 1 8 0v4', shield: 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z', list: 'M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01', siren: 'M7 18v-6a5 5 0 0 1 10 0v6M5 21h14M12 2v2M3 8l2 1M21 8l-2 1', swap: 'M17 1l4 4-4 4M3 11V9a4 4 0 0 1 4-4h14M7 23l-4-4 4-4M21 13v2a4 4 0 0 1-4 4H3' };
  var E = { '👥': 'users', '🩺': 'heart', '📈': 'chart', '⌚': 'watch', '🗺️': 'map', '💬': 'chat', '🗓️': 'calendar', '📅': 'calendar', '🏅': 'medal', '🎯': 'target', '🪙': 'coin', '🔒': 'lock', '🛡️': 'shield', '📋': 'list', '🚨': 'siren' };
  function svg(k) { return '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="' + P[k] + '"/></svg>'; }
  window.formaIcon = svg;
  [].forEach.call(document.querySelectorAll('.ic'), function (el) { var k = el.getAttribute('data-i') || E[el.textContent.trim()]; if (k && P[k]) el.innerHTML = svg(k); });
  // zobrazení při posunu
  var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }); }, { threshold: .12 }) : null;
  [].forEach.call(document.querySelectorAll('.rv'), function (el) { if (io) io.observe(el); else el.classList.add('in'); });
  // ceník živě z databáze aplikace
  var box = document.getElementById('packages');
  if (box) {
    fetch('/api/packages').then(function (r) { return r.json(); }).then(function (list) {
      if (!Array.isArray(list) || !list.length) throw 0;
      box.innerHTML = list.map(function (p, i) {
        return '<div class="card price"><h3>' + esc(p.name) + '</h3><p>' + esc(p.tagline || '') + '</p><div class="amt">' + (p.price ? p.price.toLocaleString('cs-CZ') + ' Kč <small>/ měsíc</small>' : 'Zdarma') + '</div><ul>' + (p.features || []).map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul><a class="btn' + (i ? ' alt' : '') + '" href="/dotaznik">Vyzkoušet</a></div>';
      }).join('');
      box.className = 'grid g' + Math.min(4, Math.max(2, list.length));
    }).catch(function () { box.innerHTML = '<div class="card"><h3>Ceník uvidíš v aplikaci</h3><p>Po krátkém dotazníku ti nabídneme balíček, který sedí k tvému cíli.</p><p><a class="btn" href="/dotaznik">Vyplnit dotazník</a></p></div>'; });
  }
})();
