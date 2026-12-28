// FORMA – Výživa: denní cíle podle plánu (víc kcal v dny s tréninkem), deník jídla a pití. Čistý JS + SVG.
(function () {
  'use strict';
  var token = null; try { token = localStorage.getItem('forma_token'); } catch (e) {}
  if (!token) { location.href = '/prihlaseni'; return; }
  var $ = function (id) { return document.getElementById(id); };
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function api(m, u, b) { return fetch('/api' + u, { method: m, headers: { Authorization: 'Bearer ' + token, 'Content-Type': 'application/json' }, body: b ? JSON.stringify(b) : undefined }).then(function (r) { return r.json().then(function (j) { if (r.status === 403) throw new Error('Tahle část je jen pro klienty. Jsi přihlášený jako trenér nebo správce, přepni se do pohledu klienta.'); if (!r.ok) throw new Error(j.error || 'Nepodařilo se'); return j; }); }); }
  var day = null, S = null;
  var SPN = { beh: 'běh', cyklistika: 'kolo', plavani: 'plavání', fitness: 'posilování', joga: 'jóga', chuze: 'chůze', turistika: 'turistika' };
  var MEALS = [['snidane', 'Snídaně'], ['obed', 'Oběd'], ['vecere', 'Večeře'], ['svacina', 'Svačiny']];
  function iso(d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }
  function addDays(s, n) { var d = new Date(s + 'T12:00:00'); d.setDate(d.getDate() + n); return iso(d); }
  var today = iso(new Date());
  function label(s) { if (s === today) return 'Dnes'; if (s === addDays(today, -1)) return 'Včera'; return new Date(s + 'T12:00:00').toLocaleDateString('cs-CZ', { weekday: 'short', day: 'numeric', month: 'numeric' }); }

  function ring(v, t) {
    var p = t ? Math.min(1.25, v / t) : 0, R = 54, C = 2 * Math.PI * R, over = t && v > t * 1.1;
    return '<svg viewBox="0 0 140 140" class="ring"><circle cx="70" cy="70" r="' + R + '" fill="none" stroke="#ece6da" stroke-width="14"/><circle cx="70" cy="70" r="' + R + '" fill="none" stroke="' + (over ? '#d98b00' : '#c2370f') + '" stroke-width="14" stroke-linecap="round" stroke-dasharray="' + (C * Math.min(p, 1)).toFixed(1) + ' ' + C.toFixed(1) + '" transform="rotate(-90 70 70)"/><text x="70" y="68" text-anchor="middle" font-size="26" font-weight="800">' + v + '</text><text x="70" y="88" text-anchor="middle" font-size="12" fill="#6b655b">z ' + (t || '?') + ' kcal</text></svg>';
  }
  function macro(n, v, t) { var p = t ? Math.min(100, Math.round(v / t * 100)) : 0; return '<div class="mac"><span>' + n + '</span><div class="track"><div class="fill" style="width:' + p + '%"></div></div><small>' + v + ' / ' + t + ' g</small></div>'; }

  function render() {
    $('dayLabel').textContent = label(day); $('next').disabled = day >= today;
    var T = S.targets, tot = S.totals;
    if (!T.ok) { $('goalCard').innerHTML = '<h2>Denní cíle</h2><p>' + esc(T.reason) + '</p><p><a class="shareBtn" style="display:block;text-align:center;text-decoration:none" href="/dotaznik">Doplnit údaje</a></p>'; }
    else {
      var left = T.kcal - tot.kcal;
      $('goalCard').innerHTML = '<div class="goalrow">' + ring(tot.kcal, T.kcal) + '<div><h2 style="margin:0 0 6px">' + (left >= 0 ? 'Zbývá ' + left + ' kcal' : 'Nad cílem o ' + (-left) + ' kcal') + '</h2><p class="hint" style="margin:0">Cíl ' + T.kcal + ' kcal: základ ' + T.base_kcal + (T.training_kcal ? ' + trénink ' + T.training_kcal : '') + '.</p></div></div>' +
        (T.sessions.length ? '<p class="trainline">V plánu: ' + T.sessions.map(function (s) { return esc(SPN[s.sport] || s.sport) + ' ' + s.minutes + ' min (+' + s.kcal + ' kcal)'; }).join(', ') + '</p>' : '<p class="trainline">V plánu na ten den není trénink, cíl je proto nižší.</p>') +
        macro('Bílkoviny', tot.protein_g, T.protein_g) + macro('Sacharidy', tot.carbs_g, T.carbs_g) + macro('Tuky', tot.fat_g, T.fat_g) + '<p class="hint">' + esc(T.note) + '</p>';
    }
    $('mealsCard').hidden = false; $('waterCard').hidden = false; $('weekCard').hidden = false;
    $('meals').innerHTML = S.entries.length ? MEALS.map(function (m) {
      var es = S.entries.filter(function (e) { return e.meal === m[0]; }); if (!es.length) return '';
      return '<div class="rec-group">' + m[1] + '</div>' + es.map(function (e) { return '<div class="ent"><div><b>' + esc(e.name) + '</b><small>' + e.kcal + ' kcal' + (e.protein_g || e.carbs_g || e.fat_g ? ' · B ' + e.protein_g + ' S ' + e.carbs_g + ' T ' + e.fat_g : '') + '</small></div><button data-del="' + e.id + '" aria-label="Smazat">✕</button></div>'; }).join('');
    }).join('') : '<p class="hint">Zatím nic. Přidej první jídlo níže.</p>';
    $('recent').innerHTML = S.recent.length ? '<small>Rychle znovu:</small>' + S.recent.map(function (r, i) { return '<button data-r="' + i + '">' + esc(r.name) + ' · ' + r.kcal + '</button>'; }).join('') : '';
    $('waterTxt').textContent = (S.water_ml / 1000).toFixed(2).replace('.', ',') + ' l dnes' + (T.ok ? ' (doporučeno asi ' + (Math.round(T.weight * 0.035 * 10 + (T.training_minutes || 0) / 60 * 5) / 10).toString().replace('.', ',') + ' l)' : '');
    var max = Math.max.apply(null, S.week.map(function (w) { return Math.max(w.kcal, w.target || 0); }).concat([1])), W = 320, H = 120, bw = (W - 20) / 7, out = '';
    S.week.forEach(function (w, i) {
      var h = Math.round((H - 30) * w.kcal / max), x = 10 + i * bw + 3, y = H - 18 - h;
      out += '<rect class="bar' + (w.kcal ? '' : ' zero') + (w.day === day ? ' now' : '') + '" x="' + x + '" y="' + (w.kcal ? y : H - 20) + '" width="' + (bw - 6) + '" height="' + (w.kcal ? h : 2) + '" rx="3"/>';
      if (w.target) { var ty = H - 18 - Math.round((H - 30) * w.target / max); out += '<line x1="' + x + '" x2="' + (x + bw - 6) + '" y1="' + ty + '" y2="' + ty + '" stroke="#171411" stroke-width="2"/>'; }
      out += '<text x="' + (x + (bw - 6) / 2) + '" y="' + (H - 4) + '" text-anchor="middle">' + new Date(w.day + 'T12:00:00').toLocaleDateString('cs-CZ', { weekday: 'narrow' }) + '</text>';
    });
    $('week').innerHTML = '<svg viewBox="0 0 ' + W + ' ' + H + '">' + out + '</svg>';
  }
  function load() { return api('GET', '/nutrition?day=' + day).then(function (s) { S = s; render(); }).catch(function (e) { $('goalCard').innerHTML = '<p>' + esc(e.message) + '</p>'; }); }
  function set(s) { S = s; render(); }
  $('prev').onclick = function () { day = addDays(day, -1); load(); };
  $('next').onclick = function () { if (day < today) { day = addDays(day, 1); load(); } };
  $('add').onsubmit = function (e) {
    e.preventDefault();
    api('POST', '/nutrition/entries', { day: day, name: $('fName').value, kcal: $('fKcal').value, protein_g: $('fP').value, carbs_g: $('fC').value, fat_g: $('fF').value, meal: $('fMeal').value }).then(function (s) { $('add').reset(); $('fMeal').value = 'svacina'; set(s); }).catch(function (er) { alert(er.message); });
  };
  document.addEventListener('click', function (e) {
    var d = e.target.closest('[data-del]'); if (d) { api('DELETE', '/nutrition/entries/' + d.dataset.del).then(set); return; }
    var r = e.target.closest('[data-r]'); if (r) { var x = S.recent[+r.dataset.r]; api('POST', '/nutrition/entries', { day: day, name: x.name, kcal: x.kcal, protein_g: x.protein_g, carbs_g: x.carbs_g, fat_g: x.fat_g, meal: $('fMeal').value }).then(set); return; }
    var w = e.target.closest('[data-ml]'); if (w) api('PUT', '/nutrition/water', { day: day, ml: Math.max(0, S.water_ml + (+w.dataset.ml)) }).then(set);
  });
  day = today; load();
})();
