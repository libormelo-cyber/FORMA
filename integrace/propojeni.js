// FORMA – stránka Propojení (Strava). Čistý JS, přihlášení přebírá z appky (forma_token).
(function () {
  'use strict';
  var $ = function (id) { return document.getElementById(id); };
  var token = null;
  try { token = localStorage.getItem('forma_token'); } catch (e) {}
  var msg = $('msg');

  function say(text, bad) { msg.textContent = text || ''; msg.style.color = bad ? 'var(--danger,#ff6b4a)' : 'var(--accent,#c8ff2e)'; }
  function api(method, path) {
    return fetch('/api' + path, { method: method, headers: { Authorization: 'Bearer ' + token, 'Content-Type': 'application/json' } })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok) throw new Error(j.error || 'Něco se nepovedlo'); return j; }); });
  }
  function btn(label, cls, fn) {
    var b = document.createElement('button'); b.className = cls; b.textContent = label;
    b.onclick = function () { b.disabled = true; fn().then(function () { b.disabled = false; }, function (e) { say(e.message, true); b.disabled = false; }); };
    return b;
  }
  function when(s) {
    if (!s) return 'ještě nic nepřišlo';
    var d = new Date(s.replace(' ', 'T') + 'Z');
    return d.toLocaleString('cs-CZ', { day: 'numeric', month: 'numeric', hour: '2-digit', minute: '2-digit' });
  }

  function render(data) {
    var s = data.providers.strava, tag = $('strava-tag'), info = $('strava-info'), act = $('strava-actions');
    act.innerHTML = '';
    if (!s.available) { tag.textContent = 'zatím vypnuto'; info.textContent = 'Propojení se Stravou se právě připravuje.'; return; }
    if (!s.connected) {
      tag.textContent = 'nepropojeno'; tag.className = 'tag';
      info.textContent = data.health_consent === 'granted'
        ? 'Aktivity z hodinek, které se nahrávají do Stravy, se ti budou ukládat do tréninků samy.'
        : 'Nejdřív potvrď souhlas se zdravotními údaji v Nastavení → Soukromí.';
      if (data.health_consent === 'granted') act.appendChild(btn('Propojit Stravu', 'primary', function () {
        return api('POST', '/integrations/strava/connect').then(function (r) { location.href = r.url; });
      }));
      return;
    }
    if (s.status === 'error') {
      tag.textContent = 'vyžaduje pozornost'; tag.className = 'tag err';
      info.textContent = (s.last_error || 'Propojení nefunguje') + '. Propoj Stravu znovu.';
      act.appendChild(btn('Propojit znovu', 'primary', function () {
        return api('POST', '/integrations/strava/connect').then(function (r) { location.href = r.url; });
      }));
    } else {
      tag.textContent = 'propojeno'; tag.className = 'tag ok';
      info.textContent = 'Načteno aktivit: ' + s.activities + '. Poslední přenos: ' + when(s.last_sync_at) + '.';
      act.appendChild(btn('Synchronizovat teď', 'ghost', function () {
        say('Stahuji…');
        return api('POST', '/integrations/strava/sync').then(function (r) {
          var n = r.result; say('Hotovo: ' + n['new'] + ' nových, ' + n.updated + ' aktualizovaných.'); return load();
        });
      }));
    }
    act.appendChild(btn('Odpojit', 'ghost', function () {
      if (!confirm('Odpojit Stravu? Už načtené tréninky ti zůstanou.')) return Promise.resolve();
      return api('DELETE', '/integrations/strava').then(function () { say('Strava je odpojená.'); return load(); });
    }));
  }

  function load() { return api('GET', '/integrations').then(render).catch(function (e) { say(e.message, true); }); }

  if (!token) { location.href = '/prihlaseni'; return; }
  var q = new URLSearchParams(location.search).get('strava');
  var texts = {
    ok: ['Strava je propojená. Poslední aktivity se právě načetly.', false],
    zruseno: ['Propojení jsi zrušil(a) u Stravy.', true],
    opravneni: ['U Stravy musí být povolen přístup k aktivitám, jinak je nepřečteme.', true],
    souhlas: ['Nejdřív potvrď souhlas se zdravotními údaji.', true],
    obsazeno: ['Tenhle účet Stravy už používá jiný účet FORMY.', true],
    chyba: ['Propojení se nepovedlo, zkus to znovu.', true]
  };
  if (q && texts[q]) say(texts[q][0], texts[q][1]);
  load();
})();
