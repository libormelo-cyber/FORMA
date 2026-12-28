/* FORMA – doplňkové stránky v menu. Plovoucí tlačítko „Více“ s odkazy na Týden, Výsledky, Propojení, Mapu a Kredity.
   Nezasahuje do zkompilované aplikace, jen se přidá na konec stránky. Zobrazí se přihlášeným na cestách /app, /trener, /admin. */
(function () {
  'use strict';
  var LINKS = [['/tyden.html', 'Týdenní trénink'], ['/vysledky.html', 'Výsledky a rekordy'], ['/propojeni.html', 'Propojení hodinek'], ['/mapa.html', 'Mapa míst'], ['/kredity.html', 'Kredity']];
  var root = null;
  function token() { try { return localStorage.getItem('forma_token'); } catch (e) { return null; } }
  function wanted() { return !!token() && /^\/(app|trener|admin)(\/|$)/.test(location.pathname); }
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
    var w = wanted();
    if (w && !root) build();
    if (root) root.style.display = w ? '' : 'none';
  }
  // aplikace mění adresu bez načtení stránky → hlídat změnu cesty
  var last = '';
  setInterval(function () { var k = location.pathname + '|' + !!token(); if (k !== last) { last = k; sync(); } }, 800);
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', sync); else sync();
})();
