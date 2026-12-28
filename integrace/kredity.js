// FORMA – stránka Kredity (klient, trenér, správce). Čistý JS.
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
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok) throw new Error(j.error || 'Něco se nepovedlo'); return j; }); });
  }
  function dt(s) { return new Date(s.replace(' ', 'T') + 'Z').toLocaleDateString('cs-CZ', { day: 'numeric', month: 'numeric', year: 'numeric' }); }
  var ST = { open: 'čeká na trenéra', done: 'hotovo', cancelled: 'zrušeno' };
  function btn(label, cls, fn) { var b = document.createElement('button'); b.className = cls; b.textContent = label; b.onclick = function () { b.disabled = true; fn().then(null, function (e) { say(e.message, true); }).then(function () { b.disabled = false; }); }; return b; }

  function render(d) {
    $('tiles').innerHTML = '<div class="tile"><b>' + d.balance + '</b><span>kreditů (' + d.balance + ' Kč)</span>' + (d.next_expiry ? '<small>nejdřív vyprší ' + dt(d.next_expiry) + '</small>' : '') + '</div>';
    $('topup').textContent = d.topup_text;
    $('packs').innerHTML = d.packs.map(function (n) { return '<span class="chip">' + n + ' kreditů = ' + n + ' Kč</span>'; }).join('');
    var sv = $('services'); sv.innerHTML = '';
    d.services.forEach(function (s) {
      var row = document.createElement('div'); row.className = 'place';
      row.innerHTML = '<b>' + esc(s.name) + ' <span class="tag">' + s.cost + ' kr.</span></b><small>' + esc(s.description || '') + '</small>';
      var r = document.createElement('div'); r.className = 'row';
      r.appendChild(btn(d.balance >= s.cost ? 'Objednat' : 'Chybí ' + (s.cost - d.balance) + ' kreditů', d.balance >= s.cost ? 'primary' : 'ghost', function () {
        if (d.balance < s.cost) { say('Nejdřív dobij kredity (viz níže).', true); return Promise.resolve(); }
        var note = prompt('Co chceš, aby trenér věděl? (nepovinné)', '') || '';
        return api('POST', '/credits/order', { service: s.code, note: note }).then(function () { say('Objednáno. Trenér to uvidí a ozve se.'); return load(); });
      }));
      row.appendChild(r); sv.appendChild(row);
    });
    $('orders').innerHTML = d.orders.length ? '' : '<p>Zatím nic.</p>';
    d.orders.forEach(function (o) {
      var row = document.createElement('div'); row.className = 'place';
      row.innerHTML = '<b>' + esc(o.service_name) + ' · ' + o.cost + ' kr.</b><small>' + dt(o.created_at) + ' · ' + ST[o.status] + (o.note ? ' · ' + esc(o.note) : '') + '</small>';
      if (o.status === 'open') { var r = document.createElement('div'); r.className = 'row'; r.appendChild(btn('Zrušit a vrátit kredity', 'ghost', function () { return api('POST', '/credits/orders/' + o.id + '/cancel').then(function () { say('Kredity jsou zpět.'); return load(); }); })); row.appendChild(r); }
      $('orders').appendChild(row);
    });
    $('history').innerHTML = d.history.length ? d.history.map(function (h) {
      return '<div class="place"><b class="' + (h.delta >= 0 ? 'up' : '') + '">' + (h.delta >= 0 ? '+' : '') + h.delta + ' kr.</b><small>' + dt(h.created_at) + ' · ' + esc(h.note || h.kind) + '</small></div>';
    }).join('') : '<p>Zatím žádný pohyb.</p>';
    if (d.trainer_orders) {
      $('trainer-card').classList.remove('hidden');
      var t = $('trainer-orders'); t.innerHTML = d.trainer_orders.length ? '' : '<p>Žádné objednávky.</p>';
      d.trainer_orders.forEach(function (o) {
        var row = document.createElement('div'); row.className = 'place';
        row.innerHTML = '<b>' + esc(o.client_name) + ': ' + esc(o.service_name) + '</b><small>' + dt(o.created_at) + ' · ' + ST[o.status] + ' · tvůj podíl ' + Math.floor(o.cost * o.trainer_share_pct / 100) + ' Kč' + (o.note ? ' · ' + esc(o.note) : '') + '</small>';
        if (o.status === 'open') { var r = document.createElement('div'); r.className = 'row';
          r.appendChild(btn('Hotovo', 'primary', function () { return api('POST', '/credits/orders/' + o.id + '/done').then(function () { say('Označeno jako hotové.'); return load(); }); }));
          r.appendChild(btn('Zrušit', 'ghost', function () { if (!confirm('Zrušit objednávku a vrátit klientovi kredity?')) return Promise.resolve(); return api('POST', '/credits/orders/' + o.id + '/cancel').then(load); }));
          row.appendChild(r); }
        t.appendChild(row);
      });
      $('earn').textContent = 'K vyplacení: ' + d.earnings.pending + ' Kč · vyplaceno: ' + d.earnings.paid + ' Kč';
    }
    if (d.role === 'admin') {
      $('admin-card').classList.remove('hidden');
      api('GET', '/admin/credits/overview').then(function (o) {
        $('ad-over').innerHTML = '<p>Vydáno celkem: ' + o.issued + ' kr. · nevyčerpáno: ' + o.outstanding + ' kr. · otevřené objednávky: ' + o.open_orders.length + '</p>' +
          (o.earnings.filter(function (e) { return e.status === 'pending'; }).length ? '<h3>K vyplacení trenérům</h3>' : '');
        o.earnings.filter(function (e) { return e.status === 'pending'; }).forEach(function (e) {
          var row = document.createElement('div'); row.className = 'place'; row.innerHTML = '<b>' + esc(e.trainer) + ': ' + e.amount_czk + ' Kč</b>';
          row.appendChild(btn('Vyplaceno', 'ghost', function () { return api('POST', '/admin/credits/earnings/' + e.id + '/paid').then(load); })); $('ad-over').appendChild(row);
        });
      });
    }
  }
  function load() { return api('GET', '/credits').then(render).catch(function (e) { say(e.message, true); }); }
  $('ad-go').onclick = function () {
    api('POST', '/admin/credits/grant', { email: $('ad-email').value, amount: $('ad-amount').value, note: $('ad-note').value }).then(function (r) { say('Připsáno. Zůstatek ' + r.user + ': ' + r.balance + ' kr.'); load(); }).catch(function (e) { say(e.message, true); });
  };
  load();
})();
