// FORMA – šablony týdenních plánů pro trenéry.
(function () {
  'use strict';
  var token = null; try { token = localStorage.getItem('forma_token'); } catch (e) {}
  if (!token) { location.href = '/prihlaseni'; return; }
  var $ = function (id) { return document.getElementById(id); };
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function api(m, u, b) { return fetch('/api' + u, { method: m, headers: { Authorization: 'Bearer ' + token, 'Content-Type': 'application/json' }, body: b ? JSON.stringify(b) : undefined }).then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.error || 'Nepodařilo se'); return j; }); }); }
  var SPN = { beh: 'Běh', cyklistika: 'Kolo', plavani: 'Plavání', fitness: 'Síla', joga: 'Jóga', chuze: 'Chůze', turistika: 'Turistika' }, DN = ['', 'Po', 'Út', 'St', 'Čt', 'Pá', 'So', 'Ne'];
  function hm(m) { return m >= 60 ? Math.floor(m / 60) + ' h' + (m % 60 ? ' ' + (m % 60) + ' min' : '') : m + ' min'; }
  var T = null, clients = [];

  function card(t, starter) {
    var tags = Object.keys(t.sports || {}).map(function (k) { return '<span>' + esc(SPN[k] || k) + ' ' + hm(t.sports[k]) + '</span>'; }).join('');
    return '<div class="tp"><b>' + esc(t.name) + '</b><small>' + t.sessions.length + ' ' + (t.sessions.length === 1 ? 'trénink' : t.sessions.length < 5 ? 'tréninky' : 'tréninků') + ' · ' + hm(t.minutes) + (t.note ? ' · ' + esc(t.note) : '') + '</small><div class="tags">' + tags + '</div>' +
      '<details><summary class="hint">Ukázat týden</summary><div class="wkd">' + t.sessions.map(function (s) { return '<b>' + DN[s.day] + '</b><span>' + esc(s.title) + ' · ' + hm(s.minutes || 0) + '</span>'; }).join('') + '</div></details>' +
      '<div class="acts">' + (starter ? '<button class="btn2" data-add="' + t.id + '">Přidat do mých</button><button class="btn2 alt" data-use="' + t.id + '">Použít u klienta</button>'
        : '<button class="btn2" data-use="' + t.id + '">Použít u klienta</button><button class="btn2 alt" data-ren="' + t.id + '">Přejmenovat</button><button class="btn2 del" data-del="' + t.id + '">Smazat</button>') + '</div></div>';
  }
  function render() {
    $('mine').innerHTML = T.templates.length ? T.templates.map(function (t) { return card(t, false); }).join('') : '<p class="hint">Zatím žádné. Přidej si startovací sadu níže, nebo ulož týden klienta.</p>';
    $('starters').innerHTML = T.starters.map(function (t) { return card(t, true); }).join('');
  }
  function load() { return api('GET', '/trainer/templates').then(function (d) { T = d; render(); }).catch(function (e) { $('mine').innerHTML = '<p>' + esc(e.message) + '</p>'; }); }
  function find(id) { return T.templates.concat(T.starters).filter(function (t) { return String(t.id) === String(id); })[0]; }
  function close() { $('modal').hidden = true; }
  function modal(html) { $('mbody').innerHTML = html; $('modal').hidden = false; }
  $('modal').onclick = function (e) { if (e.target === $('modal')) close(); };

  function useModal(id) {
    var t = find(id);
    modal('<h2>Použít „' + esc(t.name) + '“</h2><label>Klient<select id="uc"><option value="">Vyber klienta</option>' + clients.map(function (c) { return '<option value="' + c.id + '">' + esc(c.name) + '</option>'; }).join('') + '</select></label>' +
      '<label>Týden<select id="uw" disabled><option>Nejdřív vyber klienta</option></select></label>' +
      '<label>Rozsah: <b id="uv">100 %</b> <small>(upraví délku všech tréninků, třeba 50 % pro regenerační týden)</small></label><input id="us" type="range" min="50" max="150" step="5" value="100" style="width:100%;accent-color:#c2370f">' +
      '<label><input type="checkbox" id="ua"> Rovnou schválit (jinak zůstane jako koncept)</label><label>Poznámka klientovi<textarea id="un" rows="2" maxlength="1000"></textarea></label>' +
      '<div id="um" class="hint"></div><div class="acts"><button class="btn2" id="ug">Vložit do plánu</button><button class="btn2 alt" id="ux">Zavřít</button></div>');
    $('ux').onclick = close; $('us').oninput = function () { $('uv').textContent = this.value + ' %'; };
    $('uc').onchange = function () {
      var sel = $('uw'); if (!this.value) { sel.disabled = true; return; }
      api('GET', '/trainer/clients/' + this.value + '/frame').then(function (f) {
        sel.disabled = false; sel.innerHTML = (f.weeks_ahead || []).map(function (d) { var has = (f.drafts || []).some(function (x) { return x.starts_on === d; }); return '<option value="' + d + '">' + new Date(d + 'T12:00:00').toLocaleDateString('cs-CZ', { day: 'numeric', month: 'numeric' }) + (has ? ' (přepíše koncept)' : '') + '</option>'; }).join('');
      }).catch(function (e) { $('um').textContent = e.message; });
    };
    $('ug').onclick = function () {
      if (!$('uc').value || $('uw').disabled) { $('um').textContent = 'Vyber klienta a týden.'; return; }
      $('ug').disabled = true;
      api('POST', '/trainer/clients/' + $('uc').value + '/apply-template', { template_id: String(id), day: $('uw').value, scale: +$('us').value / 100, approved: $('ua').checked, trainer_note: $('un').value })
        .then(function () { $('mbody').innerHTML = '<h2>Hotovo</h2><p>Šablona je vložená. ' + ($('ua').checked ? 'Klient ji uvidí od pondělí.' : 'Zůstala jako koncept, schválíš ji v detailu klienta.') + '</p><div class="acts"><a class="btn2" style="text-decoration:none" href="/trener/klienti/' + $('uc').value + '">Otevřít klienta</a><button class="btn2 alt" id="ux2">Zavřít</button></div>'; $('ux2').onclick = close; })
        .catch(function (e) { $('um').textContent = e.message; $('ug').disabled = false; });
    };
  }

  document.addEventListener('click', function (e) {
    var a = e.target.closest('[data-add]'); if (a) { a.disabled = true; api('POST', '/trainer/templates', { from_starter: a.dataset.add }).then(load).catch(function (er) { alert(er.message); a.disabled = false; }); return; }
    var u = e.target.closest('[data-use]'); if (u) { useModal(u.dataset.use); return; }
    var d = e.target.closest('[data-del]'); if (d) { if (confirm('Smazat šablonu?')) api('DELETE', '/trainer/templates/' + d.dataset.del).then(load); return; }
    var r = e.target.closest('[data-ren]'); if (r) { var t = find(r.dataset.ren), n = prompt('Nový název', t.name); if (n && n.trim()) api('PATCH', '/trainer/templates/' + t.id, { name: n.trim() }).then(load).catch(function (er) { alert(er.message); }); return; }
  });

  // uložení týdne klienta jako šablony
  $('sc').onchange = function () {
    var box = $('sw'); if (!this.value) { box.innerHTML = ''; return; }
    box.innerHTML = '<p class="hint">Načítám…</p>';
    api('GET', '/trainer/clients/' + this.value + '/plan').then(function (d) {
      var ws = (d.weeks || []).filter(function (w) { return (w.sessions || []).length; });
      box.innerHTML = ws.length ? '<label class="lb">Týden<select id="sk">' + ws.map(function (w) { return '<option value="' + w.id + '">Týden ' + w.week_no + (w.starts_on ? ' (od ' + new Date(w.starts_on + 'T12:00:00').toLocaleDateString('cs-CZ', { day: 'numeric', month: 'numeric' }) + ')' : '') + ' · ' + w.sessions.length + ' tréninků</option>'; }).join('') + '</select></label><label class="lb">Název šablony<input id="sn" type="text" maxlength="80" placeholder="Např. Běh + síla, 6 h"></label><p><button class="btn2" id="ss">Uložit jako šablonu</button> <span class="hint" id="sm"></span></p>' : '<p class="hint">Klient zatím nemá žádný týden s tréninky.</p>';
      if ($('ss')) $('ss').onclick = function () {
        api('POST', '/trainer/templates', { name: $('sn').value, week_id: +$('sk').value }).then(function () { $('sm').textContent = 'Uloženo ✓'; $('sn').value = ''; load(); }).catch(function (e) { $('sm').textContent = e.message; });
      };
    }).catch(function (e) { box.innerHTML = '<p>' + esc(e.message) + '</p>'; });
  };
  api('GET', '/trainer/clients').then(function (c) { clients = c; $('sc').innerHTML += c.map(function (x) { return '<option value="' + x.id + '">' + esc(x.name) + '</option>'; }).join(''); });
  load();
})();
