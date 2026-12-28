// FORMA – přehledný týdenní plán s možností tréninek přesunout, zrušit nebo vrátit. Čistý JS nad /api/plan.
(function () {
  'use strict';
  var token = null;
  try { token = localStorage.getItem('forma_token'); } catch (e) {}
  if (!token) { location.href = '/prihlaseni'; return; }
  var $ = function (id) { return document.getElementById(id); };
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function say(t, bad) { $('msg').textContent = t || ''; $('msg').style.color = bad ? 'var(--danger,#ff6b4a)' : 'var(--accent,#c8ff2e)'; }
  function api(method, path, body) {
    return fetch('/api' + path, { method: method, headers: { Authorization: 'Bearer ' + token, 'Content-Type': 'application/json' }, body: body ? JSON.stringify(body) : undefined })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (r.status === 403) throw new Error('Tahle část je jen pro klienty. Jsi přihlášený jako trenér nebo správce, přepni se do pohledu klienta.'); if (!r.ok) throw new Error(j.error || 'Něco se nepovedlo'); return j; }); });
  }
  var DAYS = ['', 'Pondělí', 'Úterý', 'Středa', 'Čtvrtek', 'Pátek', 'Sobota', 'Neděle'];
  var REASONS = [['ill', 'Jsem nemocný(á)'], ['injury', 'Zranění nebo bolest'], ['time', 'Nemám čas'], ['weather', 'Počasí'], ['other', 'Jiný důvod']];
  var INT = { easy: 'lehký', moderate: 'střední', hard: 'náročný' };
  var week = null;

  function state(x) {
    if (x.status === 'cancelled') return ['zrušeno', 'cancelled'];
    if (x.done) return ['splněno', 'done'];
    if (x.status === 'partial') return ['část splněna', 'partial'];
    return ['čeká', 'todo'];
  }
  function closeSheet() { $('sheet').classList.add('hidden'); }
  function openSheet(title, node) { $('sheet-title').textContent = title; var b = $('sheet-body'); b.innerHTML = ''; b.appendChild(node); $('sheet').classList.remove('hidden'); $('sheet').scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
  function patch(idx, body, okMsg) {
    return api('PATCH', '/plan/weeks/' + week.id + '/sessions/' + idx, body).then(function (w) { say(okMsg); closeSheet(); return load(); }).catch(function (e) { say(e.message, true); });
  }
  function moveSheet(x) {
    var d = document.createElement('div'); d.className = 'chips';
    DAYS.forEach(function (n, i) { if (!i || i === x.day) return; var b = document.createElement('button'); b.className = 'chip'; b.textContent = n; b.onclick = function () { patch(x.idx, { day: i }, 'Přesunuto na ' + n.toLowerCase() + '.'); }; d.appendChild(b); });
    openSheet('Přesunout: ' + (x.title || 'trénink'), d);
  }
  function cancelSheet(x) {
    var d = document.createElement('div'); d.innerHTML = '<p>Proč trénink rušíš? Trenér to uvidí a podle toho ti plán upraví.</p>';
    var c = document.createElement('div'); c.className = 'chips';
    REASONS.forEach(function (r) { var b = document.createElement('button'); b.className = 'chip'; b.textContent = r[1]; b.onclick = function () { patch(x.idx, { cancel: true, reason: r[0] }, 'Trénink je zrušený.'); }; c.appendChild(b); });
    d.appendChild(c); openSheet('Zrušit: ' + (x.title || 'trénink'), d);
  }

  function render() {
    var s = week.sessions || [], active = s.filter(function (x) { return x.status !== 'cancelled'; }), done = active.filter(function (x) { return x.done; }).length;
    $('lead').textContent = 'Týden ' + week.week_no + (week.status === 'pending' ? ' – plán ještě kontroluje trenér.' : '. Splněno ' + done + ' z ' + active.length + (week.cancelled ? ' (zrušeno: ' + week.cancelled + ')' : '') + '.');
    var days = $('days'); days.innerHTML = '';
    for (var d = 1; d <= 7; d++) {
      var items = s.filter(function (x) { return +x.day === d; });
      var card = document.createElement('section'); card.className = 'card';
      card.innerHTML = '<h2>' + DAYS[d] + '</h2>' + (items.length ? '' : '<p>Volno. Odpočinek je součást tréninku.</p>');
      items.forEach(function (x) {
        var st = state(x), row = document.createElement('div'); row.className = 'place';
        row.innerHTML = '<b' + (st[1] === 'cancelled' ? ' style="text-decoration:line-through;opacity:.6"' : '') + '>' + esc(x.title || 'Trénink') + ' <span class="tag ' + (st[1] === 'done' ? 'ok' : st[1] === 'cancelled' ? 'err' : '') + '">' + st[0] + '</span></b>' +
          '<small>' + (x.minutes ? x.minutes + ' min' : '') + (x.intensity ? ' · ' + (INT[x.intensity] || x.intensity) : '') + (x.actual_min ? ' · zapsáno ' + x.actual_min + ' min' : '') + '</small>';
        var r = document.createElement('div'); r.className = 'row';
        var locked = x.done || (x.log_ids && x.log_ids.length);
        if (st[1] === 'cancelled') { var b = document.createElement('button'); b.className = 'ghost'; b.textContent = 'Vrátit zpět'; b.onclick = function () { patch(x.idx, { cancel: false }, 'Trénink je zpět v plánu.'); }; r.appendChild(b); }
        else if (!locked && week.status !== 'pending') {
          var m = document.createElement('button'); m.className = 'ghost'; m.textContent = 'Přesunout'; m.onclick = function () { moveSheet(x); }; r.appendChild(m);
          var c = document.createElement('button'); c.className = 'ghost'; c.textContent = 'Zrušit'; c.onclick = function () { cancelSheet(x); }; r.appendChild(c);
        }
        row.appendChild(r); card.appendChild(row);
      });
      days.appendChild(card);
    }
  }
  function load() {
    return api('GET', '/plan').then(function (p) { week = p.current; if (!week) { $('lead').textContent = 'Zatím nemáš žádný týdenní plán. Vytvoříš ho v aplikaci v části Plán.'; $('days').innerHTML = ''; return; } render(); })
      .catch(function (e) { $('lead').textContent = ''; say(e.message, true); });
  }
  $('sheet-close').onclick = closeSheet;
  load();
})();
