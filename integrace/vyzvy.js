// FORMA – výzvy mezi klienty jednoho trenéra (dobrovolné, pod přezdívkou).
(function () {
  'use strict';
  var token = null; try { token = localStorage.getItem('forma_token'); } catch (e) {}
  if (!token) { location.href = '/prihlaseni'; return; }
  var $ = function (id) { return document.getElementById(id); }, app = $('app');
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function api(m, u, b) { return fetch('/api' + u, { method: m, headers: { Authorization: 'Bearer ' + token, 'Content-Type': 'application/json' }, body: b ? JSON.stringify(b) : undefined }).then(function (r) { return r.json().then(function (j) { if (!r.ok) { var e = new Error(j.error || 'Nepodařilo se'); e.status = r.status; throw e; } return j; }); }); }
  function dt(d) { return new Date(d + 'T12:00:00').toLocaleDateString('cs-CZ', { day: 'numeric', month: 'numeric' }); }
  function num(v) { return String(v).replace('.', ','); }
  var STATE = { soon: 'Začne ' , running: 'Probíhá', ended: 'Skončila' };
  function when(c) { return c.state === 'running' ? 'Zbývá ' + c.days_left + ' ' + (c.days_left === 1 ? 'den' : c.days_left < 5 ? 'dny' : 'dní') : c.state === 'soon' ? 'Začne ' + dt(c.starts_on) : 'Skončila ' + dt(c.ends_on); }
  function board(c, trainer) {
    if (!c.board.length) return '<p class="hint">Zatím se nikdo nepřihlásil.</p>';
    var max = Math.max.apply(null, c.board.map(function (r) { return r.value; }).concat([c.target || 0, 0.1]));
    return c.board.map(function (r) {
      return '<div class="lbrow' + (r.me ? ' me' : '') + '"><span class="rk">' + r.rank + '.</span><span class="nm">' + esc(r.nick) + (r.me ? ' (ty)' : '') + '</span><span class="vl">' + num(r.value) + ' ' + esc(c.unit) + '</span><i style="width:' + Math.round(r.value / max * 100) + '%"></i></div>';
    }).join('');
  }
  function head(c) { return '<b>' + esc(c.title) + '</b><small>' + esc(c.label) + (c.target ? ' · cíl ' + num(c.target) + ' ' + esc(c.unit) : '') + ' · ' + dt(c.starts_on) + ' – ' + dt(c.ends_on) + ' · ' + when(c) + ' · ' + c.members + ' ' + (c.members === 1 ? 'účastník' : 'účastníků') + '</small>'; }

  function clientView(d) {
    if (!d.has_trainer) { app.innerHTML = '<section class="card"><p>Výzvy vytváří tvůj trenér. Až budeš mít trenéra, najdeš je tady.</p></section>'; return; }
    if (!d.challenges.length) { app.innerHTML = '<p class="lead">Trenér zatím žádnou výzvu nevypsal.</p>'; return; }
    app.innerHTML = '<p class="lead">Společné výzvy s ostatními klienty trenéra. Do žebříčku se dostaneš jen tehdy, když se sám(a) přihlásíš, a ostatní uvidí jen tvou přezdívku.</p>' + d.challenges.map(function (c) {
      var act = c.state === 'ended' ? '' : c.joined ? '<button class="btn2 alt" data-leave="' + c.id + '">Odhlásit se</button>' : '<div class="join"><input maxlength="20" placeholder="Přezdívka (2–20 znaků)" data-nick="' + c.id + '"><button class="btn2" data-join="' + c.id + '">Přidat se</button></div><small class="hint" data-err="' + c.id + '"></small>';
      return '<section class="card tp">' + head(c) + '<div class="lbd">' + board(c) + '</div>' + act + '</section>';
    }).join('');
    app.onclick = function (e) {
      var j = e.target.getAttribute('data-join'), l = e.target.getAttribute('data-leave');
      if (j) api('POST', '/club-challenges/' + j + '/join', { nick: app.querySelector('[data-nick="' + j + '"]').value }).then(load).catch(function (x) { app.querySelector('[data-err="' + j + '"]').textContent = x.message; });
      if (l && confirm('Odhlásit se z výzvy? Zmizíš ze žebříčku.')) api('POST', '/club-challenges/' + l + '/leave').then(load);
    };
  }

  function trainerView(d) {
    var today = new Date().toISOString().slice(0, 10), end = new Date(Date.now() + 28 * 864e5).toISOString().slice(0, 10);
    app.innerHTML = '<p class="lead">Vypiš výzvu pro své klienty (máš jich ' + d.clients + '). Přidají se dobrovolně a ostatní uvidí jen přezdívky.</p>' +
      '<section class="card"><h2>Nová výzva</h2><label class="lb">Název<input id="ct" maxlength="80" placeholder="Např. Březnový závod v kilometrech"></label>' +
      '<label class="lb">Co se počítá<select id="cy">' + d.types.map(function (t) { return '<option value="' + t.type + '">' + esc(t.label) + ' (' + esc(t.unit) + ')</option>'; }).join('') + '</select></label>' +
      '<label class="lb">Cíl (nepovinné)<input id="cg" type="number" min="0" step="any" placeholder="Např. 100"></label>' +
      '<div class="row3"><label class="lb">Od<input id="ca" type="date" value="' + today + '"></label><label class="lb">Do<input id="cb" type="date" value="' + end + '"></label></div>' +
      '<div class="acts"><button class="btn2" id="cs">Vypsat výzvu</button></div><p id="cm" class="hint"></p></section>' +
      '<h2>Moje výzvy</h2>' + (d.challenges.length ? d.challenges.map(function (c) { return '<section class="card tp">' + head(c) + '<div class="lbd">' + board(c) + '</div><div class="acts"><button class="btn2 del" data-del="' + c.id + '">Smazat</button></div></section>'; }).join('') : '<p class="hint">Zatím žádné.</p>');
    $('cs').onclick = function () {
      api('POST', '/trainer/club-challenges', { title: $('ct').value, type: $('cy').value, target: $('cg').value, starts_on: $('ca').value, ends_on: $('cb').value }).then(load).catch(function (e) { $('cm').textContent = e.message; });
    };
    app.onclick = function (e) { var x = e.target.getAttribute('data-del'); if (x && confirm('Smazat výzvu i s žebříčkem?')) api('DELETE', '/trainer/club-challenges/' + x).then(load); };
  }

  function load() {
    return api('GET', '/club-challenges').then(clientView).catch(function (e) {
      if (e.status === 403) return api('GET', '/trainer/club-challenges').then(trainerView);
      throw e;
    }).catch(function (e) { app.innerHTML = '<p>' + esc(e.message) + '</p>'; });
  }
  load();
})();
