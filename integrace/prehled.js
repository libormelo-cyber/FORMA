// FORMA – trenérský přehled klientů („ranní kontrola“): kdo vypadl, kdo je v ohrožení, kdo jede.
(function () {
  'use strict';
  var token = null; try { token = localStorage.getItem('forma_token'); } catch (e) {}
  if (!token) { location.href = '/prihlaseni'; return; }
  var $ = function (id) { return document.getElementById(id); };
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  var TXT = { lost: 'Vypadl(a)', risk: 'Ohrožen(a)', ok: 'V pohodě', new: 'Zatím nic', private: 'Soukromé' };
  fetch('/api/trainer/overview', { headers: { Authorization: 'Bearer ' + token } })
    .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.error || 'Nepodařilo se načíst'); return j; }); })
    .then(function (d) {
      var s = d.summary;
      $('lead').textContent = s.total ? 'Nahoře jsou klienti s bolestí, pak ti, komu se vyplatí napsat jako prvním.' : 'Zatím nemáš žádné online klienty.';
      $('sum').innerHTML = '<div class="st lost"><b>' + s.lost + '</b>vypadlo (14+ dní)</div><div class="st risk"><b>' + s.risk + '</b>v ohrožení</div><div class="st ok"><b>' + s.ok + '</b>v pohodě</div>';
      $('list').innerHTML = d.clients.map(function (c) {
        var line = c.status === 'private' ? 'Klient neposkytl zdravotní údaje.' : [
          c.days_since === null ? 'ještě necvičil(a)' : (c.days_since === 0 ? 'cvičil(a) dnes' : 'naposledy před ' + c.days_since + ' dny'),
          'tento týden ' + c.week_minutes + ' min (minule ' + c.prev_week_minutes + ')',
          c.plan_pct === null ? '' : 'plán ' + c.plan_pct + ' %',
          c.streak_weeks > 1 ? c.streak_weeks + ' týdnů v řadě' : '',
          c.food ? 'jí ø ' + c.food.avg_kcal + (c.food.target ? ' z ' + c.food.target : '') + ' kcal' : '',
          c.new_records ? '🏅 nový rekord' : ''
        ].filter(Boolean).join(' · ');
        var al = (c.alerts || []).map(function (a) { return '<small class="al ' + a.type + '">' + (a.type === 'pain' ? '⚠️ ' : '• ') + esc(a.text) + '</small>'; }).join('');
        return '<a class="cl" href="/trener/klienti/' + c.id + '"><b>' + esc(c.name) + '</b><span class="st ' + c.status + '">' + TXT[c.status] + '</span>' + al + '<small>' + esc(line) + '</small></a>';
      }).join('');
    })
    .catch(function (e) { $('lead').textContent = e.message; });
})();
