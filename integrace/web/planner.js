// Ukázka principu FORMY: jeden týdenní plán pro víc sportů, cyklus 3 týdny nahoru + 1 regenerační,
// a výměna tréninku za jiný sport se stejnou zátěží. Používá stejné poměry jako aplikace (tabulka LOAD_PER_MIN, cyklus 10/12, 12/12, 14/12, 6/12).
(function () {
  'use strict';
  var root = document.getElementById('planner'); if (!root) return;
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  var SP = { beh: { n: 'Běh', c: '#c2370f' }, cyklistika: { n: 'Kolo', c: '#d98b00' }, plavani: { n: 'Plavání', c: '#1c7ed6' }, fitness: { n: 'Síla', c: '#2a2622' }, joga: { n: 'Jóga', c: '#7b4bb7' }, chuze: { n: 'Chůze', c: '#2f9e5b' } };
  var CYC = [10 / 12, 1, 14 / 12, 0.5], DAYS = ['Po', 'Út', 'St', 'Čt', 'Pá', 'So', 'Ne'];
  var st = { sports: { beh: 1, cyklistika: 1, fitness: 1 }, hours: 8, week: 1 };
  function $(id) { return document.getElementById(id); }
  function r5(x) { return Math.round(x / 5) * 5; }
  function hm(m) { return m >= 60 ? Math.floor(m / 60) + ' h' + (m % 60 ? ' ' + (m % 60) : '') : m + ' min'; }
  function weekHours(i) { return Math.round(st.hours * CYC[i] * 2) / 2; }
  function fmtH(h) { return String(h).replace('.', ',') + ' h'; }

  function build() {
    var M = weekHours(st.week) * 60, deload = st.week === 3, S = Object.keys(st.sports);
    var plan = [[], [], [], [], [], [], []];
    var cardio = S.filter(function (k) { return k !== 'fitness' && k !== 'joga'; }), gym = S.indexOf('fitness') >= 0, yoga = S.indexOf('joga') >= 0;
    var used = 0;
    if (gym) { var gm = Math.min(60, r5(M * (cardio.length ? .17 : .3))); [1, cardio.length ? 4 : 3].concat(cardio.length ? [] : [5]).forEach(function (d) { plan[d].push({ s: 'fitness', m: gm, t: 'Silový trénink', i: 'moderate' }); used += gm; }); }
    if (yoga) { var ym = Math.min(45, Math.max(20, r5(M * .1))); plan[cardio.length ? 6 : 2].push({ s: 'joga', m: ym, t: 'Jóga a mobilita', i: 'easy' }); used += ym; }
    if (cardio.length) {
      var left = Math.max(60, M - used), slots = left > 360 ? [0, 2, 3, 5, 6] : left > 200 ? [0, 3, 5, 6] : [2, 5, 6];
      if (cardio.length > slots.length) slots = [0, 2, 3, 5, 6].slice(0, cardio.length);
      var shares = slots.map(function (d) { return d === 5 ? 1.5 : d === 3 ? 1.1 : 1; }), tot = shares.reduce(function (a, b) { return a + b; }, 0);
      slots.forEach(function (d, k) {
        var sp = cardio[(k + (d === 5 ? 1 : 0)) % cardio.length], mm = Math.max(25, r5(left * shares[k] / tot));
        var hard = d === 3 && !deload && st.hours >= 5, i = deload ? 'easy' : hard ? 'hard' : (d === 5 ? 'easy' : 'moderate');
        plan[d].push({ s: sp, m: mm, t: (d === 5 ? 'Dlouhý ' : hard ? 'Intervaly: ' : '') + SP[sp].n.toLowerCase(), i: i });
      });
    }
    return plan;
  }
  function IN(i) { return { easy: 'lehce', moderate: 'svižně', hard: 'náročně' }[i]; }
  function render() {
    var plan = build(), sum = {}, tot = 0;
    $('hv').innerHTML = fmtH(st.hours) + ' <small>týdně (základ)</small>';
    $('wk').innerHTML = [0, 1, 2, 3].map(function (i) { return '<button class="' + (i === 3 ? 'deload ' : '') + (i === st.week ? 'on' : '') + '" data-w="' + i + '"><b>' + (i === 3 ? 'Týden 4 · regenerace' : 'Týden ' + (i + 1)) + '</b><small>' + fmtH(weekHours(i)) + (i === 3 ? ' · tělo se zotaví' : '') + '</small></button>'; }).join('');
    $('days').innerHTML = plan.map(function (d, i) {
      d.forEach(function (x) { sum[x.s] = (sum[x.s] || 0) + x.m; tot += x.m; });
      return '<div class="day"><small>' + DAYS[i] + '</small>' + (d.length ? d.map(function (x) { return '<div class="ses ' + (x.i === 'hard' ? 'hard' : '') + '" style="--c:' + SP[x.s].c + '"><b>' + esc(x.t[0].toUpperCase() + x.t.slice(1)) + '</b><span>' + hm(x.m) + ' · ' + IN(x.i) + '</span></div>'; }).join('') : '<div class="rest">Volno</div>') + '</div>';
    }).join('');
    var max = Math.max.apply(null, Object.keys(sum).map(function (k) { return sum[k]; }).concat([1]));
    $('load').innerHTML = Object.keys(sum).map(function (k) { return '<div class="lb"><div>' + SP[k].n + '</div><span><b style="--c:' + SP[k].c + ';width:' + Math.round(sum[k] / max * 100) + '%"></b></span><em>' + hm(sum[k]) + '</em></div>'; }).join('');
    var mx = Math.max.apply(null, CYC);
    $('cyc').innerHTML = CYC.map(function (f, i) { return '<div class="' + (i === 3 ? 'deload ' : '') + (i === st.week ? 'on' : '') + '"><i style="height:' + Math.round(f / mx * 84) + 'px"></i>T' + (i + 1) + '</div>'; }).join('');
    $('why').textContent = st.week === 3 ? 'Čtvrtý týden je regenerační: poloviční objem a žádné intervaly. Tělo se v něm zlepšuje, ne na tréninku. Proto plán sám zvolní.' : st.week === 2 ? 'Třetí týden je vrchol cyklu. Proto je za ním týden odpočinku.' : 'Zátěž roste postupně: 3 týdny nahoru, pak 1 týden volněji. Plán počítá všechny sporty dohromady, ne každý zvlášť.';
  }
  function init() {
    $('sp').innerHTML = Object.keys(SP).map(function (k) { return '<button data-s="' + k + '" style="--c:' + SP[k].c + '" class="' + (st.sports[k] ? 'on' : '') + '"><i></i>' + SP[k].n + '</button>'; }).join('');
    $('sp').addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; var k = b.dataset.s; if (st.sports[k]) { if (Object.keys(st.sports).length < 2) return; delete st.sports[k]; } else st.sports[k] = 1; b.classList.toggle('on', !!st.sports[k]); render(); });
    $('hr').addEventListener('input', function () { st.hours = +this.value; render(); });
    $('wk').addEventListener('click', function (e) { var b = e.target.closest('button'); if (b) { st.week = +b.dataset.w; render(); } });
    render();
  }
  init();

  // ---- výměna tréninku za jiný sport se stejnou zátěží
  var LOAD = { beh: 1, cyklistika: .6, plavani: .9, chuze: .55, turistika: .5 }, IF = { easy: 1, moderate: 1.25, hard: 1.5 }, CAP = { beh: 150, cyklistika: 240, plavani: 90, chuze: 150 };
  var sw = { from: 'beh', min: 60, to: 'cyklistika' };
  function swap() {
    var load = sw.min * LOAD[sw.from] * IF.moderate, m = load / (LOAD[sw.to] * IF.moderate); m = Math.round(Math.max(20, Math.min(CAP[sw.to], m)) / 5) * 5;
    $('swNew').innerHTML = '<div class="kick">Náhrada se stejnou zátěží</div><div class="big">' + m + ' <small>min · ' + SP[sw.to].n.toLowerCase() + '</small></div><p>Zátěž tělo vnímá stejně. Rozehřátí, tempo i zklidnění plán dopíše sám.</p>';
    $('swOld').innerHTML = '<div class="kick">Původní trénink</div><div class="big">' + sw.min + ' <small>min · ' + SP[sw.from].n.toLowerCase() + '</small></div><p>Svižné tempo. Třeba zabolelo koleno, nebo prší.</p>';
  }
  function pick(id, key, vals) { $(id).innerHTML = vals.map(function (v) { return '<button data-v="' + v + '" class="' + (sw[key] == v ? 'on' : '') + '">' + (key === 'min' ? v + ' min' : SP[v].n) + '</button>'; }).join(''); $(id).onclick = function (e) { var b = e.target.closest('button'); if (!b) return; sw[key] = key === 'min' ? +b.dataset.v : b.dataset.v; if (sw.to === sw.from) sw.to = sw.from === 'cyklistika' ? 'plavani' : 'cyklistika'; pick('swFrom', 'from', ['beh', 'cyklistika', 'plavani']); pick('swTo', 'to', ['beh', 'cyklistika', 'plavani', 'chuze']); pick('swMin', 'min', [30, 45, 60, 90]); swap(); }; }
  if ($('swNew')) { pick('swFrom', 'from', ['beh', 'cyklistika', 'plavani']); pick('swTo', 'to', ['beh', 'cyklistika', 'plavani', 'chuze']); pick('swMin', 'min', [30, 45, 60, 90]); swap(); }

  // ---- scénáře
  var SC = {
    bolest: ['Zabolí koleno', 'Napíšeš trenérovi, co a kde bolí. Trenér upraví zbytek týdne a trénink může nahradit jiný sport se stejnou zátěží, takže nic nepropadne.', [['me', 'Po včerejším běhu mě bolí koleno.'], ['app', 'Trenér to vidí. Může běh nahradit plaváním nebo kolem se stejnou zátěží.']]],
    zavod: ['Mám závod', 'Zadáš termín a vzdálenost. Závod uvidí trenér a při přípravě týdnů s ním počítá. V den závodu ti zafandí.', [['me', 'Půlmaraton za 7 týdnů.'], ['app', 'Závod je v kalendáři. Trenér ho vidí a podle něj chystá týdny dopředu.']]],
    nemoc: ['Zruším trénink', 'Nemoc, zranění, počasí nebo čas: trénink zrušíš s důvodem a nic nepropadne. Trenér ví proč a plán počítá se skutečností.', [['me', 'Zrušit středu: nemoc.'], ['app', 'Trénink je zrušený a trenér vidí důvod.']]],
    cas: ['Nemám čas', 'Hodin týdně můžeš mít míň. Trenér je upraví a týdny v cyklu se přepočítají, pořád ve správném poměru: tři nahoru, jeden volněji.', [['me', 'Teď mám jen 5 hodin týdně.'], ['app', 'Hodiny týdně jsou změněné, cyklus se přepočítá.']]]
  };
  function scn(k) {
    var s = SC[k]; $('scn').innerHTML = '<div><h3>' + s[0] + '</h3><p>' + s[1] + '</p></div><div class="bub">' + s[2].map(function (x) { return '<div class="' + x[0] + '">' + esc(x[1]) + '</div>'; }).join('') + '</div>';
    [].forEach.call($('tabs').children, function (b) { b.classList.toggle('on', b.dataset.k === k); });
  }
  if ($('tabs')) { $('tabs').innerHTML = Object.keys(SC).map(function (k) { return '<button data-k="' + k + '">' + SC[k][0] + '</button>'; }).join(''); $('tabs').onclick = function (e) { var b = e.target.closest('button'); if (b) scn(b.dataset.k); }; scn('bolest'); }
})();
