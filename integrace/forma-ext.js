/* FORMA – doplňkové stránky v menu. Plovoucí tlačítko „Více“ s odkazy na Týden, Výsledky, Propojení, Mapu a Kredity.
   Nezasahuje do zkompilované aplikace, jen se přidá na konec stránky. Tlačítko vidí trenéři a správce (klienti mají stejné odkazy v Profilu); okno „Co je nového“ vidí všichni. */
(function () {
  'use strict';
  // Ikony (24×24, obrysové)
  var IC = {
    users: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.6-3.6 3.2-5.5 6.5-5.5s5.900 1.900 6.500 5.500"/><path d="M16 4.800a3.500 3.500 0 010 6.400M18 14.800c2 .7 3.200 2.500 3.500 5.200"/>',
    copy: '<rect x="8" y="8" width="12" height="12" rx="3"/><path d="M4 16V7a3 3 0 013-3h9"/>',
    flag: '<path d="M5 21V4M5 4h11l-2 4 2 4H5"/>',
    pin: '<path d="M12 21s-7-6.200-7-11.500a7 7 0 0114 0C19 14.800 12 21 12 21z"/><circle cx="12" cy="9.500" r="2.500"/>',
    watch: '<rect x="6" y="6" width="12" height="12" rx="4"/><path d="M9 6l.5-3h5l.5 3M9 18l.5 3h5l.5-3M12 9.500V12l1.800 1.200"/>',
    coin: '<circle cx="12" cy="12" r="9"/><path d="M14.800 9.500c-.5-1-1.500-1.500-2.800-1.500-1.700 0-2.800.9-2.800 2.100 0 3 5.800 1.600 5.800 4 0 1.200-1.200 1.900-3 1.900-1.400 0-2.500-.6-3-1.600M12 6.500v11"/>'
  };
  // [adresa, název, popisek, ikona, jen správce]
  var LINKS = [
    ['/prehled.html', 'Přehled klientů', 'Komu se ozvat jako prvnímu', 'users'],
    ['/sablony.html', 'Šablony plánů', 'Hotový týden na pár klepnutí', 'copy'],
    ['/vyzvy.html', 'Výzvy', 'Žebříčky pro tvé klienty', 'flag'],
    ['/mapa.html', 'Mapa míst', 'Posilovny, bazény, trasy', 'pin'],
    ['/kredity.html', 'Kredity', 'Objednávky a zůstatky', 'coin'],
    ['/propojeni.html', 'Strava a hodinky', 'Nastavení propojení', 'watch', true]
  ];
  var root = null;
  function token() { try { return localStorage.getItem('forma_token'); } catch (e) { return null; } }
  function wanted() { return !!token() && /^\/(app|trener|admin)(\/|$)/.test(location.pathname); }
  function isAdmin() { try { return sessionStorage.getItem('forma_admin') === '1'; } catch (e) { return false; } }
  function showFab() { return wanted() && role() === 'trainer'; }   // klienti mají odkazy přímo v Profilu
  function svg(n) { return '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + IC[n] + '</svg>'; }
  function build() {
    root = document.createElement('div'); root.id = 'forma-ext'; root.dataset.admin = isAdmin() ? '1' : '0';
    root.innerHTML = '<style>#forma-ext{font-family:"FORMA Text",system-ui,sans-serif}' +
      '#forma-ext .fx{position:fixed;right:16px;bottom:calc(92px + env(safe-area-inset-bottom));z-index:60;width:52px;height:52px;border-radius:18px;border:0;padding:0;display:flex;align-items:center;justify-content:center;background:var(--accent,#c2370f);color:var(--accent-ink,#fff);box-shadow:0 8px 22px rgba(120,45,10,.32);cursor:pointer}' +
      '#forma-ext .bg{position:fixed;inset:0;z-index:2147483000;background:rgba(30,18,8,.42);display:none;align-items:flex-end;justify-content:center}#forma-ext.open .bg{display:flex}' +
      '#forma-ext .sh{width:100%;max-width:520px;max-height:85vh;overflow:auto;box-sizing:border-box;background:var(--bg,#f5f2ec);color:var(--text,#15120f);border-radius:28px 28px 0 0;padding:10px 16px calc(20px + env(safe-area-inset-bottom));animation:fxup .22s ease-out}' +
      '@keyframes fxup{from{transform:translateY(40px);opacity:.4}to{transform:none;opacity:1}}@media (prefers-reduced-motion:reduce){#forma-ext .sh{animation:none}}' +
      '#forma-ext .gr{width:40px;height:5px;border-radius:3px;background:rgba(0,0,0,.14);margin:0 auto 10px}' +
      '#forma-ext .hd{display:flex;align-items:center;justify-content:space-between;margin:0 2px 12px}#forma-ext h2{margin:0;font-size:22px}' +
      '#forma-ext .x{width:40px;height:40px;border-radius:50%;border:0;background:rgba(0,0,0,.06);color:inherit;font-size:22px;line-height:1;cursor:pointer}' +
      '#forma-ext .gd{display:grid;grid-template-columns:1fr 1fr;gap:10px}' +
      '#forma-ext .gd a{display:block;min-width:0;background:var(--surface,#fff);border-radius:20px;padding:14px;color:inherit;text-decoration:none;box-shadow:0 2px 10px rgba(60,35,15,.06)}#forma-ext .gd a:active{transform:scale(.98)}' +
      '#forma-ext .gd i{display:flex;width:40px;height:40px;border-radius:12px;align-items:center;justify-content:center;background:rgba(194,55,15,.09);color:var(--accent,#c2370f);margin-bottom:10px}' +
      '#forma-ext .gd b{display:block;font-size:15px;line-height:1.25}#forma-ext .gd small{display:block;margin-top:3px;font-size:12.5px;line-height:1.35;color:var(--muted,#6d635b)}</style>' +
      '<button class="fx" type="button" aria-label="Další nástroje" aria-haspopup="dialog"><svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true"><rect x="4" y="4" width="7" height="7" rx="2"/><rect x="13" y="4" width="7" height="7" rx="2"/><rect x="4" y="13" width="7" height="7" rx="2"/><rect x="13" y="13" width="7" height="7" rx="2"/></svg></button>' +
      '<div class="bg"><div class="sh" role="dialog" aria-modal="true" aria-label="Nástroje"><div class="gr"></div><div class="hd"><h2>Nástroje</h2><button class="x" type="button" aria-label="Zavřít">×</button></div><div class="gd">' +
      LINKS.filter(function (l) { return !l[4] || isAdmin(); }).map(function (l) { return '<a href="' + l[0] + '"><i>' + svg(l[3]) + '</i><b>' + l[1] + '</b><small>' + l[2] + '</small></a>'; }).join('') + '</div></div></div>';
    root.querySelector('.fx').onclick = function () { root.classList.add('open'); };
    root.querySelector('.x').onclick = function () { root.classList.remove('open'); };
    root.querySelector('.bg').onclick = function (e) { if (e.target === this) root.classList.remove('open'); };
    document.body.appendChild(root);
  }
  function sync() {
    var w = showFab();
    if (root && (!w || root.dataset.admin !== (isAdmin() ? '1' : '0'))) { root.remove(); root = null; }
    if (w && !root) build();
  }
  // Aplikace mění adresu i přihlášený účet bez načtení stránky → pravidelně ověřit roli a tlačítko
  function tick() { loadRole(sync); }
  setInterval(tick, 800);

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
  var asking = false;
  function loadRole(cb) {
    var tk = token(); if (!tk) return cb();
    var have = null; try { have = sessionStorage.getItem('forma_role_for'); } catch (e) {}
    if (have === tk.slice(0, 12)) return cb();
    if (asking) return;
    asking = true;
    fetch('/api/me', { headers: { Authorization: 'Bearer ' + tk } }).then(function (r) { return r.ok ? r.json() : null; }).then(function (j) {
      asking = false;
      if (j && j.user) { try { sessionStorage.setItem('forma_role', (j.user.role === 'trainer' || j.user.is_admin) ? 'trainer' : 'client'); sessionStorage.setItem('forma_admin', j.user.is_admin ? '1' : '0'); sessionStorage.setItem('forma_role_for', tk.slice(0, 12)); } catch (e) {} }
      cb();
    }, function () { asking = false; cb(); });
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
    loadRole(function () { if (newsDone) return; newsDone = true; version(function (v) {
      var seen = null; try { seen = localStorage.getItem('forma_whatsnew'); } catch (e) {}
      if (v && seen !== v) setTimeout(function () { if (wanted()) showNews(v, false); }, 1500);
    }); });
  }
  setInterval(newsCheck, 1200);
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', tick); else tick();
})();
