// FORMA – mapa míst. Leaflet + podklad Mapy.cz (outdoor: turistické a cyklo trasy jsou přímo v mapě). Bez inline skriptů (CSP).
(function () {
  'use strict';
  var token = null;
  try { token = localStorage.getItem('forma_token'); } catch (e) {}
  if (!token) { location.href = '/prihlaseni'; return; }
  var $ = function (id) { return document.getElementById(id); };
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function say(t, bad) { $('msg').textContent = t || ''; $('msg').style.color = bad ? 'var(--danger,#ff6b4a)' : 'var(--accent,#c8ff2e)'; }
  function api(method, path, body) {
    return fetch('/api' + path, { method: method, headers: { Authorization: 'Bearer ' + token, 'Content-Type': 'application/json' }, body: body ? JSON.stringify(body) : undefined })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok) throw new Error(j.error || 'Něco se nepovedlo'); return j; }); });
  }
  var COLORS = { gym: '#e5484d', studio: '#f76b15', yoga: '#ab4aba', athletics: '#e5a000', pool_indoor: '#0091ff', pool_outdoor: '#00a2c7', swim_natural: '#12a594', run_spot: '#46a758', bike_spot: '#8e4ec6' };
  var types = {}, active = {}, onlyFree = false, markers = null, map, pickMarker = null, picked = null, timer;

  function money(n) { return n.toLocaleString('cs-CZ') + ' Kč'; }
  function when(d) { return d ? new Date(d + 'T12:00:00').toLocaleDateString('cs-CZ') : ''; }
  function priceLine(p) {
    if (p.free_entry === true) return 'Vstup zdarma' + (p.prices_checked_on ? ' (ověřeno ' + when(p.prices_checked_on) + ')' : '');
    var parts = [];
    if (p.price_single != null) parts.push('jednorázově ' + money(p.price_single));
    if (p.price_month != null) parts.push('měsíčně ' + money(p.price_month));
    if (!parts.length) return p.free_entry === false ? 'Vstup je placený, cenu zatím neznáme.' : 'Cena zatím není známá. Víš ji? Doplň ji níže.';
    return 'Vstup: ' + parts.join(', ') + (p.price_note ? ' (' + p.price_note + ')' : '') + (p.prices_checked_on ? ' · ověřeno ' + when(p.prices_checked_on) : '');
  }

  function showDetail(p) {
    var el = $('detail'); el.classList.remove('hidden');
    var water = ['pool_indoor', 'pool_outdoor', 'swim_natural'].indexOf(p.type) >= 0;
    el.innerHTML = '<h2>' + esc(p.name) + '</h2><p><span class="tag">' + esc(p.type_label) + '</span> ' + esc([p.address, p.city].filter(Boolean).join(', ')) + '</p>' +
      '<p><b>' + esc(priceLine(p)) + '</b></p>' +
      (water ? '<p>Kvalita vody: <b>' + esc(p.water_quality_label || 'neznámá') + '</b>' + (p.water_checked_on ? ' (ověřeno ' + when(p.water_checked_on) + ')' : '') + '</p>' : '') +
      (p.opening ? '<p>Otevřeno: ' + esc(p.opening) + '</p>' : '') +
      (p.rating ? '<p>Hodnocení: ' + p.rating.toFixed(1).replace('.', ',') + ' / 5 (' + p.rating_n + ')</p>' : '') +
      '<div class="row">' + (p.website && /^https?:\/\//.test(p.website) ? '<a class="btn ghost" target="_blank" rel="noopener" href="' + esc(p.website) + '">Web</a>' : '') +
      '<a class="btn ghost" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination=' + p.lat + ',' + p.lon + '">Navigovat</a>' +
      '<a class="btn ghost" target="_blank" rel="noopener" href="' + esc(p.google_url) + '">Mapy Google</a></div>' +
      '<details><summary>Ohodnotit</summary><div class="row" id="stars"></div></details>' +
      '<details><summary>Doplnit cenu' + (water ? ' nebo kvalitu vody' : '') + '</summary>' +
      '<label>Vstup zdarma?</label><select id="r-free"><option value="">Nevím</option><option value="1">Ano, zdarma</option><option value="0">Ne, placený</option></select>' +
      '<label>Jednorázový vstup (Kč)</label><input id="r-single" type="number" min="0" max="5000" inputmode="numeric" />' +
      '<label>Měsíční členství (Kč)</label><input id="r-month" type="number" min="0" max="20000" inputmode="numeric" />' +
      (water ? '<label>Kvalita vody</label><select id="r-water"><option value="">Nevím</option><option value="excellent">Výborná</option><option value="good">Dobrá</option><option value="bad">Zhoršená / nekoupat se</option></select>' : '') +
      '<label>Poznámka (např. studentská sleva)</label><input id="r-note" maxlength="200" />' +
      '<div class="row"><button class="primary" id="r-send">Odeslat ke kontrole</button></div></details>';
    for (var i = 1; i <= 5; i++) (function (n) {
      var b = document.createElement('button'); b.className = 'chip'; b.textContent = '★'.repeat(n);
      b.onclick = function () { api('POST', '/places/' + p.id + '/rating', { stars: n }).then(function (r) { say('Díky za hodnocení.'); showDetail(r); }).catch(function (e) { say(e.message, true); }); };
      $('stars').appendChild(b);
    })(i);
    $('r-send').onclick = function () {
      var body = { free_entry: $('r-free').value === '' ? null : $('r-free').value === '1', price_single: $('r-single').value, price_month: $('r-month').value, price_note: $('r-note').value };
      if ($('r-water')) body.water_quality = $('r-water').value;
      api('POST', '/places/' + p.id + '/report', body).then(function (r) { say(r.message); }).catch(function (e) { say(e.message, true); });
    };
    el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  function draw(list) {
    markers.clearLayers();
    list.forEach(function (p) {
      var m = L.circleMarker([p.lat, p.lon], { radius: 9, color: '#fff', weight: 2, fillColor: COLORS[p.type] || '#666', fillOpacity: .95 });
      m.bindTooltip(p.name); m.on('click', function () { showDetail(p); });
      markers.addLayer(m);
    });
  }
  function query() {
    var b = map.getBounds(), t = Object.keys(active).filter(function (k) { return active[k]; });
    if (!t.length) { markers.clearLayers(); return; }
    var qs = '?type=' + t.join(',') + '&bbox=' + [b.getSouth(), b.getWest(), b.getNorth(), b.getEast()].join(',') + (onlyFree ? '&free=1' : '') + ($('q').value.trim() ? '&q=' + encodeURIComponent($('q').value.trim()) : '');
    api('GET', '/places' + qs).then(function (r) { draw(r.places); if (map.getZoom() < 10 && r.places.length >= 300) say('Přibliž mapu, ať vidíš všechna místa.'); else say(''); }).catch(function (e) { say(e.message, true); });
  }
  function later() { clearTimeout(timer); timer = setTimeout(query, 350); }

  function best(kind) {
    if (!navigator.geolocation) return say('Prohlížeč neumí zjistit polohu.', true);
    say('Zjišťuji polohu…');
    navigator.geolocation.getCurrentPosition(function (pos) {
      api('GET', '/places/best?for=' + kind + '&lat=' + pos.coords.latitude + '&lon=' + pos.coords.longitude + '&km=20').then(function (r) {
        say(''); map.setView([pos.coords.latitude, pos.coords.longitude], 12);
        var el = $('list'); el.classList.remove('hidden');
        el.innerHTML = '<h2>Nejlepší místa do 20 km</h2>' + (r.places.length ? '' : '<p>V okolí zatím nic nemáme. Přidej oblíbené místo níže.</p>');
        r.places.forEach(function (p) {
          var d = document.createElement('div'); d.className = 'place'; d.style.cursor = 'pointer';
          d.innerHTML = '<b>' + esc(p.name) + '</b><small>' + esc(p.type_label) + ' · ' + String(p.km).replace('.', ',') + ' km' + (p.rating ? ' · ★ ' + p.rating.toFixed(1).replace('.', ',') : '') + '</small>';
          d.onclick = function () { map.setView([p.lat, p.lon], 15); showDetail(p); };
          el.appendChild(d);
        });
        el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      }).catch(function (e) { say(e.message, true); });
    }, function () { say('Bez povolení polohy to nejde. Povol ji v nastavení prohlížeče.', true); }, { timeout: 10000 });
  }

  api('GET', '/places/config').then(function (cfg) {
    types = cfg.types;
    map = L.map('map', { center: [49.8, 15.5], zoom: 7, zoomControl: true });
    if (cfg.mapy_key) L.tileLayer('https://api.mapy.cz/v1/maptiles/outdoor/256/{z}/{x}/{y}?apikey=' + encodeURIComponent(cfg.mapy_key), { minZoom: 0, maxZoom: 19, attribution: '<a href="https://api.mapy.cz/copyright" target="_blank" rel="noopener">© Seznam.cz a.s. a další</a>' }).addTo(map);
    else say('Podklad mapy zatím není nastavený (mapy_api_key). Místa jsou vidět, ale bez podkladu.', true);
    markers = L.layerGroup().addTo(map);
    map.on('moveend', later);
    map.on('click', function (e) {
      picked = e.latlng;
      if (pickMarker) pickMarker.setLatLng(e.latlng); else pickMarker = L.circleMarker(e.latlng, { radius: 8, color: '#000', fillColor: '#fff', fillOpacity: 1 }).addTo(map);
      $('addbox').classList.remove('hidden');
    });
    Object.keys(types).forEach(function (k) {
      active[k] = ['gym', 'athletics', 'pool_indoor', 'pool_outdoor', 'swim_natural', 'run_spot', 'bike_spot', 'yoga', 'studio'].indexOf(k) >= 0;
      var b = document.createElement('button'); b.className = 'chip' + (active[k] ? ' on' : ''); b.textContent = types[k]; b.style.borderLeft = '4px solid ' + COLORS[k];
      b.onclick = function () { active[k] = !active[k]; b.classList.toggle('on', active[k]); query(); };
      $('chips').appendChild(b);
      var o = document.createElement('option'); o.value = k; o.textContent = types[k]; $('a-type').appendChild(o);
    });
    query();
  }).catch(function (e) { say(e.message, true); });

  $('free').onclick = function () { onlyFree = !onlyFree; this.classList.toggle('on', onlyFree); query(); };
  $('q').oninput = later;
  document.querySelectorAll('#best button').forEach(function (b) { b.onclick = function () { best(b.getAttribute('data-for')); }; });
  $('a-cancel').onclick = function () { $('addbox').classList.add('hidden'); if (pickMarker) { map.removeLayer(pickMarker); pickMarker = null; } picked = null; };
  $('a-save').onclick = function () {
    if (!picked) return say('Nejdřív klepni do mapy na místo.', true);
    api('POST', '/places', { type: $('a-type').value, name: $('a-name').value, lat: picked.lat, lon: picked.lng }).then(function (r) { say(r.message); $('a-name').value = ''; $('a-cancel').onclick(); }).catch(function (e) { say(e.message, true); });
  };
})();
