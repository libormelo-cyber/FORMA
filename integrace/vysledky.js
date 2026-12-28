// FORMA – stránka Výsledky. Čistý JS + SVG grafy, žádné knihovny.
(function () {
  'use strict';
  var token = null;
  try { token = localStorage.getItem('forma_token'); } catch (e) {}
  if (!token) { location.href = '/prihlaseni'; return; }
  var $ = function (id) { return document.getElementById(id); };
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function dmy(iso) { var d = new Date(iso + 'T12:00:00'); return d.toLocaleDateString('cs-CZ', { day: 'numeric', month: 'numeric', year: 'numeric' }); }
  function hm(min) { return min >= 60 ? Math.floor(min / 60) + ' h ' + (min % 60 ? (min % 60) + ' min' : '') : min + ' min'; }
  function cz(n) { return String(n).replace(/(\d)\.(\d)/g, '$1,$2'); }
  var MONTHS = ['led', 'úno', 'bře', 'dub', 'kvě', 'čvn', 'čvc', 'srp', 'zář', 'říj', 'lis', 'pro'];

  function bars(el, items, label, valueOf, unit) {
    var W = 320, H = 130, pad = 18, max = Math.max.apply(null, items.map(valueOf).concat([1])), bw = (W - pad * 2) / items.length, out = '';
    items.forEach(function (it, i) {
      var v = valueOf(it), h = Math.round((H - 34) * v / max), x = pad + i * bw + 2, y = H - 18 - h;
      out += '<rect class="bar' + (v === 0 ? ' zero' : '') + (i === items.length - 1 ? ' now' : '') + '" x="' + x + '" y="' + (v === 0 ? H - 20 : y) + '" width="' + (bw - 4) + '" height="' + (v === 0 ? 2 : h) + '" rx="3"/>';
      if (v > 0 && (items.length <= 12)) out += '<text x="' + (x + (bw - 4) / 2) + '" y="' + (y - 3) + '" text-anchor="middle">' + v + '</text>';
      if (items.length <= 12 && (items.length < 12 || (items.length - 1 - i) % 2 === 0 || bw > 40)) out += '<text x="' + (x + (bw - 4) / 2) + '" y="' + (H - 4) + '" text-anchor="middle">' + label(it, i) + '</text>';
    });
    el.innerHTML = '<svg viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="' + esc(unit) + '">' + out + '</svg>';
  }

  fetch('/api/results', { headers: { Authorization: 'Bearer ' + token } })
    .then(function (r) { return r.json().then(function (j) { if (r.status === 403) throw new Error('Tahle část je jen pro klienty. Jsi přihlášený jako trenér nebo správce, přepni se do pohledu klienta.'); if (!r.ok) throw new Error(j.error || 'Nepodařilo se načíst'); return j; }); })
    .then(function (d) {
      var empty = d.this_month.workouts === 0 && d.last_month.workouts === 0 && !d.records.length;
      $('lead').textContent = empty ? 'Až zapíšeš první trénink, uvidíš tu svůj vývoj a rekordy.' : 'Tvůj pohyb přehledně: co se ti daří, kde jsi nejlepší a jak na tom jsi.';
      if (d.tips.length) { $('tips').classList.remove('hidden'); $('tips').innerHTML = d.tips.map(function (t) { return '<p class="tipline">' + esc(cz(t)) + '</p>'; }).join(''); }

      var ch = d.change_minutes_pct;
      var chTxt = ch === null ? '' : '<small class="' + (ch >= 0 ? 'up' : 'down') + '">' + (ch >= 0 ? '▲ +' : '▼ ') + ch + ' % proti minulému měsíci</small>';
      $('tiles').innerHTML =
        '<div class="tile"><b>' + d.this_month.workouts + '</b><span>tréninků tento měsíc</span></div>' +
        '<div class="tile"><b>' + hm(d.this_month.minutes) + '</b><span>čas pohybu</span>' + chTxt + '</div>' +
        '<div class="tile"><b>' + cz(d.this_month.km) + ' km</b><span>nachodil(a) / naběhal(a) / najel(a)</span></div>' +
        '<div class="tile"><b>' + d.streak_weeks + '</b><span>týdnů v řadě</span></div>' +
        (d.plan.total ? '<div class="tile"><b>' + Math.round(d.plan.done / d.plan.total * 100) + ' %</b><span>splněný plán (4 týdny)</span></div>' : '') +
        (d.best_week ? '<div class="tile"><b>' + hm(d.best_week.minutes) + '</b><span>nejlepší týden (od ' + dmy(d.best_week.start) + ')</span></div>' : '');

      bars($('weeks'), d.weeks, function (w) { var x = new Date(w.start + 'T12:00:00'); return x.getDate() + '.' + (x.getMonth() + 1) + '.'; }, function (w) { return w.minutes; }, 'Minuty pohybu po týdnech');
      bars($('months'), d.months, function (m) { return MONTHS[parseInt(m.month.slice(5), 10) - 1]; }, function (m) { return m.minutes; }, 'Minuty pohybu po měsících');

      var bd = d.badges || [], got = bd.filter(function (b) { return b.earned; }).length;
      $('badgeHint').textContent = 'Získáno ' + got + ' z ' + bd.length + '. Šedé ti ještě chybí, pod nimi vidíš, kolik.';
      $('badges').innerHTML = bd.slice().sort(function (a, b) { return (b.earned - a.earned) || (b.current / b.target - a.current / a.target); }).map(function (b) {
        var pct = Math.round(b.current / b.target * 100);
        return '<div class="badge' + (b.earned ? ' on' : '') + '"><div class="ic">' + b.icon + '</div><b>' + esc(b.title) + '</b><small>' + esc(b.desc) + '</small>' +
          (b.earned ? '<em>Hotovo ✓</em>' : '<div class="track"><div class="fill" style="width:' + pct + '%"></div></div><em>' + cz(b.current) + ' / ' + b.target + '</em>') + '</div>';
      }).join('');
      $('share').onclick = function () {
        var t = 'Můj měsíc ve FORMĚ: ' + d.this_month.workouts + ' tréninků, ' + hm(d.this_month.minutes) + ', ' + cz(d.this_month.km) + ' km' + (d.streak_weeks > 1 ? ', ' + d.streak_weeks + ' týdnů v řadě' : '') + '. Odznaků: ' + got + '.';
        if (navigator.share) navigator.share({ title: 'FORMA', text: t, url: 'https://app.melovi.cz/' }).catch(function () {});
        else if (navigator.clipboard) navigator.clipboard.writeText(t).then(function () { $('share').textContent = 'Zkopírováno ✓'; });
      };
      var recent = Date.now() - 14 * 86400000;
      $('records').innerHTML = d.records.length ? d.records.map(function (g) {
        return '<div class="rec-group">' + esc(g.label) + '</div>' + g.items.map(function (r) {
          var isNew = new Date(r.achieved_on + 'T12:00:00').getTime() >= recent;
          return '<div class="rec' + (isNew ? ' new' : '') + '"><div class="medal">' + (isNew ? '🏅' : '🏆') + '</div><div><div class="name">' + esc(r.label) + (isNew ? '<span class="newtag">nový</span>' : '') + '</div>' +
            '<div class="val">' + esc(cz(r.text)) + '</div><div class="when">' + dmy(r.achieved_on) + (r.extra ? ' · ' + esc(cz(r.extra)) : '') + '</div></div></div>';
        }).join('');
      }).join('') : '<p>Rekordy se objeví po prvních zapsaných trénincích.</p>';

      var maxMin = Math.max.apply(null, d.by_sport.map(function (s) { return s.minutes; }).concat([1]));
      $('sports').innerHTML = d.by_sport.length ? d.by_sport.sort(function (a, b) { return b.minutes - a.minutes; }).map(function (s) {
        return '<div class="sp"><span>' + esc(s.label) + '</span><div class="track"><div class="fill" style="width:' + Math.round(s.minutes / maxMin * 100) + '%"></div></div><small>' + hm(s.minutes) + (s.km ? ' · ' + cz(s.km) + ' km' : '') + '</small></div>';
      }).join('') : '<p>Za poslední 3 měsíce zatím nic.</p>';
    })
    .catch(function (e) { $('lead').textContent = e.message; });
})();
