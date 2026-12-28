// FORMA – stránka Propojení (Strava). Čistý JS, přihlášení přebírá z appky (forma_token).
(function () {
  'use strict';
  var $ = function (id) { return document.getElementById(id); };
  var token = null;
  try { token = localStorage.getItem('forma_token'); } catch (e) {}
  var msg = $('msg');

  function say(text, bad) { msg.textContent = text || ''; msg.style.color = bad ? 'var(--danger,#ff6b4a)' : 'var(--accent,#c8ff2e)'; }
  function api(method, path, body) {
    return fetch('/api' + path, { method: method, headers: { Authorization: 'Bearer ' + token, 'Content-Type': 'application/json' }, body: body ? JSON.stringify(body) : undefined })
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
    if (!s.available) { tag.textContent = 'zatím vypnuto'; info.textContent = isAdmin() ? 'Strava ještě není nastavená. Dole v kartě „Nastavení Stravy“ ji zapneš za pár minut.' : 'Propojení se Stravou se právě připravuje.'; return; }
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


  var admin = false;
  function isAdmin() { return admin; }
  function copyable() {
    [].forEach.call(document.querySelectorAll('#admin-strava .copy'), function (el) {
      var val = el.getAttribute('data-copy') || el.querySelector('b').textContent;
      el.onclick = function () { (navigator.clipboard ? navigator.clipboard.writeText(val) : Promise.reject()).then(function () { say('Zkopírováno: ' + val); }, function () { say(val); }); };
    });
  }
  function adminLoad() {
    var box = $('admin-strava'); if (!isAdmin()) return;
    box.hidden = false;
    api('GET', '/admin/integrations/strava/setup').then(function (a) {
      $('adm-site').querySelector('b').textContent = a.website; $('adm-domain').querySelector('b').textContent = a.callback_domain; copyable();
      var tag = $('adm-tag'), info = $('adm-info');
      if (a.configured) {
        tag.textContent = a.webhook === false ? 'bez automatiky' : 'zapnuto'; tag.className = 'tag ' + (a.webhook === false ? 'err' : 'ok');
        info.textContent = 'Nastaveno (Client ID ' + a.client_id + '). Propojených uživatelů: ' + a.connected_users + '.' + (a.source === 'config' ? ' Klíče jsou v api/config.php.' : '') + (a.error ? ' ' + a.error : '');
        $('adm-off').hidden = a.source === 'config';
        if (a.source === 'config') { $('adm-save').disabled = true; }
      } else { tag.textContent = 'nenastaveno'; tag.className = 'tag'; info.textContent = ''; }
    }, function (e) { $('adm-info').textContent = e.message; });
    $('adm-save').onclick = function () {
      var b = this; b.disabled = true; say('Ověřuji u Stravy…');
      api('PUT', '/admin/integrations/strava/setup', { client_id: $('adm-id').value, client_secret: $('adm-secret').value }).then(function () {
        $('adm-secret').value = ''; say('Hotovo. Strava je zapnutá a stahování tréninků je automatické.'); b.disabled = false; adminLoad(); load();
      }, function (e) { say(e.message, true); b.disabled = false; });
    };
    $('adm-off').onclick = function () {
      if (!confirm('Smazat nastavení Stravy? Propojení uživatelů přestanou fungovat.')) return;
      api('DELETE', '/admin/integrations/strava/setup').then(function () { say('Nastavení smazáno.'); adminLoad(); load(); });
    };
  }

  function load() { return api('GET', '/integrations').then(render).catch(function (e) { if (isAdmin()) { $('strava-tag').textContent = 'účet správce'; $('strava-info').textContent = 'Propojení si zkoušíš jako klient. Nastavení pro správce je níže.'; } else say(e.message, true); }); }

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
  fetch('/api/me', { headers: { Authorization: 'Bearer ' + token } }).then(function (r) { return r.ok ? r.json() : null; }).then(function (j) { admin = !!(j && j.user && j.user.is_admin); }, function () {}).then(function () { load(); adminLoad(); });
})();
