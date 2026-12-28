/* FORMA – doplňkové stránky v menu. Plovoucí tlačítko „Více“ s odkazy na Týden, Výsledky, Propojení, Mapu a Kredity.
   Nezasahuje do zkompilované aplikace, jen se přidá na konec stránky. Tlačítko vidí trenéři a správce (klienti mají stejné odkazy v Profilu); okno „Co je nového“ vidí všichni. */
(function () {
  'use strict';
  var LINKS = [['/tyden.html', 'Týdenní trénink'], ['/vysledky.html', 'Výsledky a rekordy'], ['/propojeni.html', 'Propojení hodinek'], ['/mapa.html', 'Mapa míst'], ['/jidelnicek.html', 'Výživa'], ['/prehled.html', 'Přehled klientů'], ['/sablony.html', 'Šablony plánů'], ['/vyzvy.html', 'Výzvy'], ['/kredity.html', 'Kredity']];
  var root = null;
  function token() { try { return localStorage.getItem('forma_token'); } catch (e) { return null; } }
  function wanted() { return !!token() && /^\/(app|trener|admin)(\/|$)/.test(location.pathname); }
  function showFab() { return wanted() && role() === 'trainer'; }   // klienti mají odkazy přímo v Profilu
  function build() {
    root = document.createElement('div'); root.id = 'forma-ext';
    root.innerHTML = '<style>#forma-ext{position:fixed;right:14px;bottom:calc(84px + env(safe-area-inset-bottom));z-index:60;font-family:"FORMA Text",system-ui,sans-serif}' +
      '#forma-ext button.fx{width:48px;height:48px;border-radius:50%;border:0;background:var(--accent,#c8ff2e);color:var(--accent-ink,#07110a);font-size:22px;font-weight:800;box-shadow:0 4px 14px rgba(0,0,0,.35);cursor:pointer}' +
      '#forma-ext .fxm{display:none;position:absolute;right:0;bottom:58px;min-width:210px;background:var(--surface,#121519);color:var(--text,#f5f7f8);border:1px solid var(--line,rgba(255,255,255,.12));border-radius:16px;padding:6px;box-shadow:0 8px 24px rgba(0,0,0,.4)}' +
      '#forma-ext.open .fxm{display:block}#forma-ext .fxm a{display:block;padding:12px 14px;border-radius:10px;color:inherit;text-decoration:none;font-weight:600;font-size:15px}#forma-ext .fxm a:active{background:var(--surface-3,#252a32)}</style>' +
      '<div class="fxm" role="menu">' + LINKS.map(function (l) { return '<a role="menuitem" href="' + l[0] + '">' + l[1] + '</a>'; }).join('') + '</div>' +
      '<button class="fx" type="button" aria-label="Další stránky" aria-haspopup="true">⋯</button>';
    root.querySelector('button').onclick = function (e) { e.stopPropagation(); root.classList.toggle('open'); };
    document.addEventListener('click', function () { if (root) root.classList.remove('open'); });
    document.body.appendChild(root);
  }
  function sync() {
    var w = showFab();
    if (w && !root) build();
    if (root) root.style.display = w ? '' : 'none';
  }
  // aplikace mění adresu bez načtení stránky → hlídat změnu cesty
  var last = '';
  setInterval(function () { var k = location.pathname + '|' + !!token(); if (k !== last) { last = k; sync(); } }, 800);

  /* ---------- Co je nového: ukáže se jednou po každé aktualizaci, znovu v Profilu → Co je nového ---------- */
  var NEWS = {
    client: [
      ['Zrušení tréninku', 'V plánu klepni na trénink a zvol „Zrušit trénink“. Řekneš proč a trenér to uvidí. Jde to vrátit zpět.', '/app/plan', 'Otevřít plán'],
      ['Hodinky a Strava', 'Tréninky z Garminu, Apple Watch a dalších hodinek se ukládají samy. Návod krok za krokem tam najdeš.', '/propojeni.html', 'Propojit'],
      ['Výsledky a rekordy', 'Přehledné grafy, vývoj po týdnech a tvoje nejlepší časy.', '/vysledky.html', 'Zobrazit výsledky'],
      ['Nová mapa míst', 'Celá obrazovka, filtry nahoře, nejlepší místa u tebe. Posilovny, bazény, koupání a místa pro běh a kolo po celé ČR.', '/mapa.html', 'Otevřít mapu'],
      ['Kredity', 'Dokup si jen to, co potřebuješ, třeba jídelníček nebo konzultaci s trenérem.', '/kredity.html', 'Zobrazit kredity'],
      ['Výživa', 'Cíl kalorií se mění podle tréninku v plánu: v dny s tréninkem je vyšší. Zapisuj jídlo a pití a sleduj týden.', '/jidelnicek.html', 'Otevřít výživu'],
      ['Odznaky a série', 'Ve výsledcích najdeš odznaky, kolik ti chybí k dalšímu, a můžeš sdílet svůj měsíc.', '/vysledky.html', 'Zobrazit odznaky'],
      ['Světlý vzhled', 'Aplikace je teď celá ve světlém, přehledném vzhledu.', null, null]
    ],
    trainer: [
      ['Výzvy s ostatními', 'Trenér vypíše výzvu, přidáš se pod přezdívkou a vidíš žebříček svých kolegů.', '/vyzvy.html', 'Otevřít výzvy'],
      ['Šablony plánů', 'Ulož si osvědčený týden a vlož ho klientovi na pár klepnutí, i pro více sportů najednou.', '/sablony.html', 'Otevřít šablony'],
      ['Přehled klientů', 'Kdo cvičí, kdo vypadává a komu napsat jako prvnímu. Nahoře jsou ti, kdo to nejvíc potřebují.', '/prehled.html', 'Otevřít přehled'],
      ['Objednávky za kredity', 'Klienti si u tebe mohou objednat služby za kredity. Splněné označ jako hotové a podíl se ti připíše.', '/kredity.html', 'Zobrazit objednávky'],
      ['Klient zrušil trénink', 'Když klient trénink zruší, dostaneš upozornění s důvodem.', null, null],
      ['Výsledky klienta', 'Grafy a rekordy klienta najdeš v jeho detailu.', null, null],
      ['Mapa míst', 'Posilovny, bazény a místa pro trénink po celé ČR.', '/mapa.html', 'Otevřít mapu'],
      ['Světlý vzhled', 'Aplikace je teď celá ve světlém vzhledu.', null, null]
    ]
  };
  // Role přihlášeného: appka ji do paměti prohlížeče neukládá, proto se zjistí jednou z /api/me a drží se do konce relace.
  function role() { try { return sessionStorage.getItem('forma_role') || 'client'; } catch (e) { return 'client'; } }
  function loadRole(cb) {
    var t = token(); if (!t) return cb();
    var have = null; try { have = sessionStorage.getItem('forma_role_for'); } catch (e) {}
    if (have === t.slice(0, 12)) return cb();
    fetch('/api/me', { headers: { Authorization: 'Bearer ' + t } }).then(function (r) { return r.ok ? r.json() : null; }).then(function (j) {
      if (j && j.user) { try { sessionStorage.setItem('forma_role', (j.user.role === 'trainer' || j.user.is_admin) ? 'trainer' : 'client'); sessionStorage.setItem('forma_role_for', t.slice(0, 12)); } catch (e) {} }
      cb();
    }, cb);
  }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function showNews(version, force) {
    if (document.getElementById('forma-news')) return;
    var items = NEWS[role()];
    var box = document.createElement('div'); box.id = 'forma-news'; box.setAttribute('role', 'dialog'); box.setAttribute('aria-modal', 'true'); box.setAttribute('aria-label', 'Co je nového');
    box.innerHTML = '<style>#forma-news{position:fixed;inset:0;z-index:2147483600;background:rgba(30,18,8,.45);display:flex;align-items:flex-end;justify-content:center;font-family:"FORMA Text",system-ui,sans-serif}' +
      '#forma-news .fn{background:var(--surface,#fff);color:var(--text,#15120f);width:100%;max-width:520px;max-height:88vh;overflow:auto;border-radius:24px 24px 0 0;padding:22px 18px calc(22px + env(safe-area-inset-bottom))}' +
      '#forma-news h2{margin:0 0 4px;font-size:22px}#forma-news .sub{margin:0 0 14px;color:var(--muted,#6d635b);font-size:14px}' +
      '#forma-news .it{padding:12px 0;border-top:1px solid var(--line,rgba(0,0,0,.08))}#forma-news .it b{display:block;font-size:16px}#forma-news .it p{margin:4px 0 0;font-size:14px;line-height:1.45;color:var(--muted,#6d635b)}' +
      '#forma-news .it a{display:inline-block;margin-top:8px;font-weight:700;font-size:14px;color:var(--accent,#c8421a)}' +
      '#forma-news button{margin-top:14px;width:100%;min-height:50px;border:0;border-radius:16px;background:var(--accent,#c8421a);color:var(--accent-ink,#fff);font:inherit;font-weight:800;font-size:16px;cursor:pointer}</style>' +
      '<div class="fn"><h2>Co je nového</h2><p class="sub">FORMA ' + esc(version || '') + '</p>' +
      items.map(function (i) { return '<div class="it"><b>' + esc(i[0]) + '</b><p>' + esc(i[1]) + '</p>' + (i[2] ? '<a href="' + i[2] + '">' + esc(i[3]) + ' →</a>' : '') + '</div>'; }).join('') +
      '<button type="button">Rozumím</button><p class="sub" style="margin-top:10px;text-align:center">Znovu to najdeš v Profilu → Co je nového.</p></div>';
    function close() { try { localStorage.setItem('forma_whatsnew', version || '1'); } catch (e) {} box.remove(); }
    box.querySelector('button').onclick = close;
    box.addEventListener('click', function (e) { if (e.target === box) close(); });
    document.body.appendChild(box); box.querySelector('button').focus();
  }
  function version(cb) { fetch('/version.txt', { cache: 'no-store' }).then(function (r) { return r.ok ? r.text() : ''; }).then(function (t) { cb(t.trim()); }, function () { cb(''); }); }
  window.formaWhatsNew = { show: function () { version(function (v) { showNews(v, true); }); } };
  var newsDone = false;
  function newsCheck() {
    if (newsDone || !wanted()) return;
    newsDone = true;
    loadRole(function () { version(function (v) {
      var seen = null; try { seen = localStorage.getItem('forma_whatsnew'); } catch (e) {}
      if (v && seen !== v) setTimeout(function () { if (wanted()) showNews(v, false); }, 1500);
    }); });
  }
  setInterval(newsCheck, 1200);
  loadRole(function () {});
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', sync); else sync();
})();
