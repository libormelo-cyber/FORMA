// FORMA – mapa míst. Leaflet + podklad Mapy.cz (je-li klíč) nebo OpenStreetMap. Bez inline skriptů (CSP).
(function () {
  'use strict';
  var token = null;
  try { token = localStorage.getItem('forma_token'); } catch (e) {}
  if (!token) { location.href = '/prihlaseni'; return; }
  var $ = function (id) { return document.getElementById(id); };
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  var toastT;
  function say(t, bad) { var m = $('msg'); clearTimeout(toastT); if (!t) { m.classList.add('hidden'); return; } m.textContent = t; m.style.background = bad ? '#b3261e' : '#1b1612'; m.classList.remove('hidden'); toastT = setTimeout(function () { m.classList.add('hidden'); }, bad ? 6000 : 3500); }
  function api(method, path, body) {
    return fetch('/api' + path, { method: method, headers: { Authorization: 'Bearer ' + token, 'Content-Type': 'application/json' }, body: body ? JSON.stringify(body) : undefined })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok) throw new Error(j.error || 'Něco se nepovedlo'); return j; }); });
  }
  var COLORS = { gym: '#e5484d', studio: '#f76b15', yoga: '#ab4aba', athletics: '#e5a000', pool_indoor: '#0091ff', pool_outdoor: '#00a2c7', swim_natural: '#12a594', run_spot: '#46a758', bike_spot: '#8e4ec6' };
  var ICON = { gym: '🏋', studio: '🤸', yoga: '🧘', athletics: '🏃', pool_indoor: '🏊', pool_outdoor: '🏊', swim_natural: '🌊', run_spot: '🌳', bike_spot: '🚴' };
  var SHORT = { gym: 'Posilovny', studio: 'Tělocvičny', yoga: 'Jóga', athletics: 'Atletika', pool_indoor: 'Kryté bazény', pool_outdoor: 'Venkovní bazény', swim_natural: 'Koupání v přírodě', run_spot: 'Běh', bike_spot: 'Kolo' };
  var types = {}, active = {}, onlyFree = false, markers, map, me = null, meMarker = null, picked = null, pickMarker = null, timer, cfg = {}, current = null, seq = 0;

  function money(n) { return n.toLocaleString('cs-CZ') + ' Kč'; }
  function when(d) { return d ? new Date(d + 'T12:00:00').toLocaleDateString('cs-CZ') : ''; }
  function km(a, b, c, d) { var R = 6371, r = Math.PI / 180, x = (c - a) * r, y = (d - b) * r, h = Math.sin(x / 2) * Math.sin(x / 2) + Math.cos(a * r) * Math.cos(c * r) * Math.sin(y / 2) * Math.sin(y / 2); return 2 * R * Math.asin(Math.sqrt(h)); }
  function dist(p) { if (!me) return ''; var d = km(me.lat, me.lon, p.lat, p.lon); return (d < 10 ? d.toFixed(1) : Math.round(d)).toString().replace('.', ',') + ' km'; }
  function priceLine(p) {
    if (p.free_entry === true) return 'Vstup zdarma';
    var parts = [];
    if (p.price_single != null) parts.push(money(p.price_single) + ' jednorázově');
    if (p.price_month != null) parts.push(money(p.price_month) + ' měsíčně');
    if (!parts.length) return p.free_entry === false ? 'Placený vstup, cena zatím neznámá' : 'Cena zatím neznámá';
    return parts.join(' · ');
  }

  // ------------------------------------------------------------ spodní panel
  var sheet = $('sheet');
  function setSheet(html, min) { sheet.innerHTML = '<div class="gh" id="grab"><div class="grab"></div></div>' + html; sheet.classList.toggle('min', !!min); sheet.style.transform = ''; sheet.scrollTop = 0; $('grab').onclick = function () { sheet.classList.toggle('min'); }; }
  // Panel jde stáhnout prstem dolů (zmenší se na proužek) a zase vytáhnout nahoru; tažení funguje za úchyt a za horní část panelu
  (function () {
    var y0 = null, dy = 0, base = 0, moved = false;
    function minOffset() { return Math.max(0, sheet.offsetHeight - 64); }
    sheet.addEventListener('touchstart', function (e) {
      var t = e.touches[0], r = sheet.getBoundingClientRect();
      if (t.clientY - r.top > 90 && !sheet.classList.contains('min')) { y0 = null; return; }   // dole v obsahu se jen posouvá
      if (sheet.scrollTop > 0) { y0 = null; return; }
      y0 = t.clientY; dy = 0; moved = false; base = sheet.classList.contains('min') ? minOffset() : 0; sheet.style.transition = 'none';
    }, { passive: true });
    sheet.addEventListener('touchmove', function (e) {
      if (y0 === null) return; dy = e.touches[0].clientY - y0; if (Math.abs(dy) > 6) moved = true;
      var off = Math.min(minOffset(), Math.max(0, base + dy)); sheet.style.transform = 'translateY(' + off + 'px)';
      if (moved && e.cancelable) e.preventDefault();
    }, { passive: false });
    sheet.addEventListener('touchend', function () {
      if (y0 === null) return; sheet.style.transition = ''; var wasMin = sheet.classList.contains('min'); y0 = null;
      sheet.style.transform = '';
      if (!moved) return;
      if (!wasMin && dy > 60) sheet.classList.add('min'); else if (wasMin && dy < -40) sheet.classList.remove('min');
    });
  })();
  function listItems(list) {
    return list.map(function (p, i) {
      return '<div class="item" data-i="' + i + '"><div class="dot" style="background:' + (COLORS[p.type] || '#666') + '">' + (ICON[p.type] || '•') + '</div><div><b>' + esc(p.name) + '</b><small>' + esc(p.type_label) + (p.city ? ' · ' + esc(p.city) : '') + (dist(p) ? ' · ' + dist(p) : '') + (p.rating ? ' · ★ ' + p.rating.toFixed(1).replace('.', ',') : '') + '</small></div></div>';
    }).join('');
  }
  function bindItems(list) { [].forEach.call(sheet.querySelectorAll('.item'), function (el) { el.onclick = function () { var p = list[+el.getAttribute('data-i')]; map.setView([p.lat, p.lon], Math.max(map.getZoom(), 14)); showDetail(p); }; }); }

  function home() {
    current = null;
    var empty = cfg.total === 0;
    setSheet('<h2>Kde cvičit, běhat a plavat</h2><p class="sub">Posilovny, bazény, koupání v přírodě a místa pro běh a kolo v celé ČR.</p>' +
      '<div class="acts"><button class="main" id="locbtn">📍 ' + (me ? 'Aktualizovat moji polohu' : 'Určit, kde teď jsem') + '</button></div>' +
      (empty ? importCard() : '<div class="quick"><button data-k="run"><b>🏃</b>Běh u mě</button><button data-k="bike"><b>🚴</b>Kolo u mě</button><button data-k="swim"><b>🏊</b>Plavání u mě</button><button data-k="gym"><b>🏋</b>Posilovny u mě</button></div>') +
      '<div class="acts"><button id="addplace">+ Přidat místo</button>' + (cfg.is_admin && !empty ? '<button id="reimport">Obnovit data</button>' : '') + '</div>');
    [].forEach.call(sheet.querySelectorAll('.quick button'), function (b) { b.onclick = function () { best(b.getAttribute('data-k')); }; });
    $('locbtn').onclick = function () { locate(function () { query(); home(); }); };
    $('addplace').onclick = addForm;
    if ($('doimport')) $('doimport').onclick = doImport;
    if ($('reimport')) $('reimport').onclick = function () { if (confirm('Znovu stáhnout místa z OpenStreetMap? Trvá pár minut.')) doImport(); };
  }
  function importCard() {
    if (!cfg.is_admin) return '<div class="item" style="cursor:default"><div><b>Mapa se právě plní.</b><small>Místa se objeví v nejbližší době.</small></div></div>';
    return '<div class="item" style="cursor:default"><div><b>Mapa je zatím prázdná</b><small>Jako správce ji můžeš naplnit daty z OpenStreetMap (posilovny, bazény, koupání, místa pro běh a kolo v ČR). Trvá několik minut, nech stránku otevřenou.</small></div></div><div class="acts"><button class="main" id="doimport">Načíst místa z OpenStreetMap</button></div><div id="impst"></div>';
  }
  function doImport() {
    var st = $('impst'); if (!st) { setSheet('<h2>Načítám místa</h2><div id="impst"></div>'); st = $('impst'); }
    var b = $('doimport'); if (b) b.disabled = true;
    st.innerHTML = '<div class="prog"><div id="pb"></div></div><p class="sub" id="pt">Začínám…</p>';
    var total = 31, step = 0, sums = {}, fails = 0;
    try { var sv = +localStorage.getItem('forma_imp_step') || 0; if (sv > 0 && sv < total) { step = sv; st.insertAdjacentHTML('afterbegin', '<p class="sub">Pokračuji od kroku ' + (sv + 1) + ' (předchozí už je stažené).</p>'); } } catch (e) {}
    (function next() {
      $('pt').textContent = 'Načítám… (' + (step + 1) + ' z ' + total + ')';
      api('POST', '/admin/places/import', { step: step }).then(function (r) {
        fails = 0; total = r.total; step = r.step + 1; try { localStorage.setItem('forma_imp_step', r.done ? '0' : String(step)); } catch (e) {} $('pb').style.width = Math.round(step / total * 100) + '%'; $('pt').textContent = r.label + ': ' + r.saved + ' míst (' + step + ' z ' + total + ')';
        sums[r.label] = (sums[r.label] || 0) + r.saved;
        if (r.done) {
          cfg.total = r.places; query();
          setSheet('<h2>Hotovo, v mapě je ' + r.places + ' míst</h2><p class="sub">Z OpenStreetMap se načetlo:</p><dl class="kv">' + Object.keys(sums).map(function (k) { return '<dt>' + esc(k) + '</dt><dd>' + sums[k] + '</dd>'; }).join('') + '</dl><p class="sub">Co v OpenStreetMap chybí, můžou doplnit uživatelé tlačítkem „Přidat místo“.</p><div class="acts"><button class="main" id="close">Zpět na mapu</button></div>');
          $('close').onclick = home;
        } else next();
      }, function (e) {
        if (++fails <= 6) { $('pt').textContent = 'Server OpenStreetMap je vytížený, zkouším znovu (' + fails + ' z 6)…'; setTimeout(next, 6000); return; }
        $('pt').textContent = e.message; $('pt').style.color = '#b3261e'; st.insertAdjacentHTML('beforeend', '<div class="acts"><button class="main" id="retry">Zkusit znovu od tohoto kroku</button></div>'); $('retry').onclick = function () { $('retry').remove(); $('pt').style.color = ''; fails = 0; next(); };
      });
    })();
  }

  function showDetail(p) {
    current = p;
    var water = ['pool_indoor', 'pool_outdoor', 'swim_natural'].indexOf(p.type) >= 0;
    var h = '<h2>' + esc(p.name) + '</h2><p class="sub">' + esc(p.type_label) + (p.city ? ' · ' + esc(p.city) : '') + (dist(p) ? ' · ' + dist(p) : '') + (p.rating ? ' · ★ ' + p.rating.toFixed(1).replace('.', ',') + ' (' + p.rating_n + ')' : '') + '</p>' +
      '<dl class="kv"><dt>Vstup</dt><dd>' + esc(priceLine(p)) + (p.price_note ? ' (' + esc(p.price_note) + ')' : '') + '</dd>' +
      (water ? '<dt>Voda</dt><dd>' + esc(p.water_quality_label || 'neznámá') + (p.water_checked_on ? ' · ověřeno ' + when(p.water_checked_on) : '') + '</dd>' : '') +
      (p.address ? '<dt>Adresa</dt><dd>' + esc(p.address) + '</dd>' : '') + (p.opening ? '<dt>Otevřeno</dt><dd>' + esc(p.opening) + '</dd>' : '') +
      (p.phone ? '<dt>Telefon</dt><dd><a href="tel:' + esc(p.phone.replace(/[^\d+]/g, '')) + '">' + esc(p.phone) + '</a></dd>' : '') + '</dl>' +
      '<div class="acts"><a class="main" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination=' + p.lat + ',' + p.lon + '">Navigovat</a>' +
      (p.website && /^https?:\/\//.test(p.website) ? '<a target="_blank" rel="noopener" href="' + esc(p.website) + '">Web</a>' : '') +
      '<a target="_blank" rel="noopener" href="' + esc(p.google_url) + '">Google Mapy</a></div>' +
      '<p class="sub">Ohodnoť: <span id="stars"></span></p>' +
      '<details><summary><b>Doplnit cenu' + (water ? ' nebo kvalitu vody' : '') + '</b></summary>' +
      '<label>Vstup zdarma?</label><select id="r-free"><option value="">Nevím</option><option value="1">Ano, zdarma</option><option value="0">Ne, placený</option></select>' +
      '<label>Jednorázový vstup (Kč)</label><input id="r-single" type="number" min="0" max="5000" inputmode="numeric" />' +
      '<label>Měsíční členství (Kč)</label><input id="r-month" type="number" min="0" max="20000" inputmode="numeric" />' +
      (water ? '<label>Kvalita vody</label><select id="r-water"><option value="">Nevím</option><option value="excellent">Výborná</option><option value="good">Dobrá</option><option value="bad">Zhoršená / nekoupat se</option></select>' : '') +
      '<label>Poznámka (třeba studentská sleva)</label><input id="r-note" maxlength="200" /><div class="acts"><button class="main" id="r-send">Odeslat ke kontrole</button></div></details>' +
      '<div class="acts"><button id="close">← Zpět na přehled</button></div>';
    setSheet(h);
    for (var i = 1; i <= 5; i++) (function (n) {
      var b = document.createElement('button'); b.textContent = '☆'; b.style.cssText = 'border:0;background:none;font-size:26px;color:#e5a000;cursor:pointer;padding:0 3px';
      b.onclick = function () { api('POST', '/places/' + p.id + '/rating', { stars: n }).then(function (r) { say('Díky za hodnocení.'); showDetail(r); }, function (e) { say(e.message, true); }); };
      $('stars').appendChild(b);
    })(i);
    $('r-send').onclick = function () {
      var body = { free_entry: $('r-free').value === '' ? null : $('r-free').value === '1', price_single: $('r-single').value, price_month: $('r-month').value, price_note: $('r-note').value };
      if ($('r-water')) body.water_quality = $('r-water').value;
      api('POST', '/places/' + p.id + '/report', body).then(function (r) { say(r.message); }, function (e) { say(e.message, true); });
    };
    $('close').onclick = home;
  }

  function addForm() {
    setSheet('<h2>Přidat místo</h2><p class="sub" id="addhint">Klepni do mapy na místo, které chceš přidat.</p>' +
      '<label>Druh</label><select id="a-type"></select><label>Název</label><input id="a-name" maxlength="160" placeholder="Např. Koupaliště u řeky" />' +
      '<div class="acts"><button class="main" id="a-save">Odeslat ke kontrole</button><button id="a-cancel">Zrušit</button></div>');
    Object.keys(types).forEach(function (k) { var o = document.createElement('option'); o.value = k; o.textContent = types[k]; $('a-type').appendChild(o); });
    sheet.classList.add('min'); setTimeout(function () { sheet.classList.remove('min'); }, 0);
    $('a-cancel').onclick = function () { picked = null; if (pickMarker) { map.removeLayer(pickMarker); pickMarker = null; } home(); };
    $('a-save').onclick = function () {
      if (!picked) return say('Nejdřív klepni do mapy na místo.', true);
      api('POST', '/places', { type: $('a-type').value, name: $('a-name').value, lat: picked.lat, lon: picked.lng }).then(function (r) { say(r.message); $('a-cancel').onclick(); }, function (e) { say(e.message, true); });
    };
  }

  // ------------------------------------------------------------ mapa
  function pin(p) {
    return L.divIcon({ className: '', iconSize: [26, 26], iconAnchor: [13, 26], html: '<div class="pin" style="background:' + (COLORS[p.type] || '#666') + '"><span>' + (ICON[p.type] || '•') + '</span></div>' });
  }
  function draw(list) {
    markers.clearLayers();
    list.forEach(function (p) { L.marker([p.lat, p.lon], { icon: pin(p), keyboard: false }).on('click', function () { showDetail(p); }).addTo(markers); });
  }
  function query() {
    var my = ++seq, b = map.getBounds(), t = Object.keys(active).filter(function (k) { return active[k]; });
    if (!t.length) { markers.clearLayers(); return; }
    var qs = '?type=' + t.join(',') + '&bbox=' + [b.getSouth(), b.getWest(), b.getNorth(), b.getEast()].join(',') + (onlyFree ? '&free=1' : '') + ($('q').value.trim() ? '&q=' + encodeURIComponent($('q').value.trim()) : '') + '&limit=' + (map.getZoom() < 10 ? 150 : 400);
    api('GET', '/places' + qs).then(function (r) {
      if (my !== seq) return; draw(r.places);
      if (!current && cfg.total > 0 && !sheet.querySelector('.quick') === false) { /* přehled zůstává */ }
      if (!r.places.length && cfg.total > 0 && map.getZoom() >= 9) say('V této oblasti nic není. Zkus oddálit nebo změnit filtry.');
    }, function (e) { say(e.message, true); });
  }
  function later() { clearTimeout(timer); timer = setTimeout(query, 350); }
  function search() {
    var v = $('q').value.trim(); if (!v) return query();
    api('GET', '/places?bbox=48.5,12,51.1,18.9&q=' + encodeURIComponent(v) + '&type=' + Object.keys(types).join(',') + '&limit=60').then(function (r) {
      if (!r.places.length) return say('Nic jsme nenašli. Zkus jiný název nebo město.');
      me && r.places.sort(function (a, b) { return km(me.lat, me.lon, a.lat, a.lon) - km(me.lat, me.lon, b.lat, b.lon); });
      setSheet('<h2>Nalezeno ' + r.places.length + '</h2>' + listItems(r.places) + '<div class="acts"><button id="close">← Zpět na přehled</button></div>'); bindItems(r.places); $('close').onclick = function () { $('q').value = ''; home(); query(); };
      map.fitBounds(L.latLngBounds(r.places.map(function (p) { return [p.lat, p.lon]; })).pad(.2), { maxZoom: 14 }); draw(r.places);
    }, function (e) { say(e.message, true); });
  }

  function locate(cb) {
    if (!navigator.geolocation) return say('Prohlížeč neumí zjistit polohu.', true);
    say('Zjišťuji polohu…');
    navigator.geolocation.getCurrentPosition(function (pos) {
      me = { lat: pos.coords.latitude, lon: pos.coords.longitude }; say('');
      if (meMarker) meMarker.setLatLng([me.lat, me.lon]); else meMarker = L.circleMarker([me.lat, me.lon], { radius: 8, color: '#fff', weight: 3, fillColor: '#007aff', fillOpacity: 1, className: 'me' }).addTo(map);
      map.setView([me.lat, me.lon], 13); say('Poloha určena.'); if (cb) cb();
    }, function () { say('Bez povolení polohy to nejde. Povol ji v nastavení telefonu pro tuto aplikaci.', true); }, { timeout: 12000, maximumAge: 60000 });
  }
  function best(kind) {
    var go = function () {
      api('GET', '/places/best?for=' + kind + '&lat=' + me.lat + '&lon=' + me.lon + '&km=25').then(function (r) {
        var names = { run: 'k běhu', bike: 'pro kolo', swim: 'k plavání', gym: 'na cvičení' };
        setSheet('<h2>Nejlepší místa ' + names[kind] + '</h2><p class="sub">Do 25 km od tebe</p>' + (r.places.length ? listItems(r.places) : '<p class="sub">V okolí zatím nic nemáme. Přidej oblíbené místo.</p>') + '<div class="acts"><button id="close">← Zpět na přehled</button></div>');
        bindItems(r.places); $('close').onclick = home; draw(r.places);
      }, function (e) { say(e.message, true); });
    };
    me ? go() : locate(go);
  }

  api('GET', '/places/config').then(function (c) {
    cfg = c; types = c.types;
    map = L.map('map', { center: [49.8, 15.5], zoom: 7, zoomControl: false, attributionControl: true });
    L.control.attribution({ prefix: false, position: 'bottomright' }).addTo(map);
    var osm = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© přispěvatelé <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>' });
    if (c.mapy_key) {
      var mapy = L.tileLayer('https://api.mapy.cz/v1/maptiles/outdoor/256/{z}/{x}/{y}?apikey=' + encodeURIComponent(c.mapy_key), { minZoom: 0, maxZoom: 19, attribution: '<a href="https://api.mapy.cz/copyright" target="_blank" rel="noopener">© Seznam.cz a.s. a další</a>' }).addTo(map);
      var fails = 0; mapy.on('tileerror', function () { if (++fails === 3) { map.removeLayer(mapy); osm.addTo(map); } });   // klíč nefunguje → náhradní podklad
    } else osm.addTo(map);
    markers = L.layerGroup().addTo(map);
    map.on('moveend', later);
    map.on('click', function (e) {
      if (!$('a-save')) { if (current) home(); return; }
      picked = e.latlng; $('addhint').textContent = 'Místo vybráno. Doplň název a odešli.';
      if (pickMarker) pickMarker.setLatLng(e.latlng); else pickMarker = L.marker(e.latlng).addTo(map);
    });
    // Filtry: když je vše zapnuto, klepnutí na druh ukáže jen ten druh; další klepnutí druhy přidává/ubírá; když nezbude žádný, zobrazí se zase vše
    var pills = {};
    function allOn() { return Object.keys(types).every(function (k) { return active[k]; }); }
    function refreshChips() { var all = allOn(); Object.keys(pills).forEach(function (k) { pills[k].classList.toggle('off', !all && !active[k]); pills[k].classList.toggle('sel', !all && !!active[k]); }); }
    Object.keys(types).forEach(function (k) {
      active[k] = true;
      var b = document.createElement('button'); b.className = 'pill'; b.innerHTML = '<i style="background:' + COLORS[k] + '"></i>' + esc(SHORT[k] || types[k]);
      b.onclick = function () {
        if (allOn()) { Object.keys(types).forEach(function (x) { active[x] = x === k; }); }
        else { active[k] = !active[k]; if (!Object.keys(types).some(function (x) { return active[x]; })) Object.keys(types).forEach(function (x) { active[x] = true; }); }
        refreshChips(); query();
      };
      pills[k] = b; $('chips').appendChild(b);
    });
    var f = document.createElement('button'); f.className = 'pill'; f.textContent = 'Zdarma';
    f.onclick = function () { onlyFree = !onlyFree; f.classList.toggle('on', onlyFree); query(); }; $('chips').insertBefore(f, $('chips').firstChild);
    var all = document.createElement('button'); all.className = 'pill'; all.textContent = 'Vše'; all.onclick = function () { Object.keys(types).forEach(function (x) { active[x] = true; }); onlyFree = false; f.classList.remove('on'); refreshChips(); query(); }; $('chips').insertBefore(all, $('chips').firstChild);
    home(); query();
  }, function (e) { setSheet('<h2>Mapu se nepodařilo načíst</h2><p class="sub">' + esc(e.message) + '</p><div class="acts"><a class="main" href="/app">Zpět do aplikace</a></div>'); });

  $('q').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); this.blur(); search(); } });
  $('q').addEventListener('input', function () { if (!this.value) { later(); } });
  $('locate').onclick = function () { locate(query); };
})();
