#!/usr/bin/env python3
# Sestaví statické stránky marketingového webu do integrace/web/*.html
import os
OUT = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'web')


def page(fn, title, desc, active, body, extra_js=''):
    nav = lambda k, href, txt: '<a href="%s"%s>%s</a>' % (href, ' class="on"' if k == active else '', txt)
    html = f'''<!doctype html>
<html lang="cs">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{title}</title>
<meta name="description" content="{desc}">
<meta name="theme-color" content="#f6f3ed">
<meta property="og:title" content="{title}"><meta property="og:description" content="{desc}"><meta property="og:type" content="website">
<link rel="icon" href="/favicon.ico" sizes="any"><link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="stylesheet" href="/web/web.css">
</head>
<body>
<header class="nav"><div class="w">
  <a class="logo" href="/web/">FORM<b>A</b></a>
  <button class="burger" aria-label="Menu" aria-expanded="false">☰</button>
  <nav>{nav('funkce','/web/funkce.html','Funkce')}{nav('trenery','/web/pro-trenery.html','Pro trenéry')}{nav('cenik','/web/cenik.html','Ceník')}<a href="/prihlaseni">Přihlásit</a><a class="btn sm" href="/dotaznik">Vyzkoušet zdarma</a></nav>
</div></header>
{body}
<div class="mcta"><a class="btn" href="/dotaznik">Vyplnit dotazník – 4 minuty</a></div>
<footer><div class="w"><div><b>FORMA</b> · Jeden plán pro všechny tvoje sporty.</div><div><a href="/web/funkce.html">Funkce</a><a href="/web/pro-trenery.html">Pro trenéry</a><a href="/web/cenik.html">Ceník</a><a href="/soukromi.html">Ochrana soukromí</a></div></div></footer>
<script src="/web/web.js"></script>{extra_js}
</body></html>
'''
    open(os.path.join(OUT, fn), 'w', encoding='utf-8').write(html)


def ic(i): return f'<div class="ic" data-i="{i}"></div>'
def card(i, h, p): return f'<div class="card rv">{ic(i)}<h3>{h}</h3><p>{p}</p></div>'
def band(h, p, cta, href='/dotaznik'): return f'<section class="s"><div class="w"><div class="band rv"><h2>{h}</h2><p>{p}</p><a class="btn" href="{href}">{cta}</a></div></div></section>'


PLANNER = '''
<div class="pl rv" id="planner">
  <div class="pl-top">
    <div><h3>1 · Čemu se věnuješ</h3><div class="sp" id="sp"></div></div>
    <div><h3>2 · Kolik máš času týdně</h3><div class="hrs" id="hv"></div><input class="rng" id="hr" type="range" min="3" max="15" step="1" value="8" aria-label="Hodin týdně"></div>
  </div>
  <div class="wk" id="wk"></div>
  <div class="days" id="days"></div>
  <div class="pl-bot">
    <div><h3>Zátěž tento týden podle sportů</h3><div id="load"></div></div>
    <div><h3>Cyklus: 3 týdny nahoru, 1 volněji</h3><div class="cyc" id="cyc"></div></div>
  </div>
  <div class="why" id="why"></div>
  <p class="disc">Ukázka principu. Skutečný plán vychází z tvého dotazníku (cíl, úroveň, zdraví, termíny závodů) a kontrolují ho trenéři.</p>
</div>'''

PHONE = '''<div class="phone" aria-label="Ukázka reportu v aplikaci">
  <small>Ukázka reportu</small>
  <div class="score"><div class="ring"><i>61</i></div><div><b>Mírně pokročilý</b><div style="font-size:13px;color:#6a645a">Ukázková data: 10 km z 58:30 na 56:10</div></div></div>
  <div class="bar">Vytrvalost<span><b style="width:58%"></b></span>58</div><div class="bar">Síla<span><b style="width:44%"></b></span>44</div><div class="bar">Pohyblivost<span><b style="width:71%"></b></span>71</div><div class="bar">Pravidelnost<span><b style="width:65%"></b></span>65</div>
  <div class="mini"><i style="height:20%"></i><i style="height:35%"></i><i style="height:15%"></i><i style="height:55%"></i><i style="height:45%"></i><i style="height:70%"></i><i style="height:60%"></i><i style="height:100%"></i></div>
  <div style="font-size:12px;color:#6a645a">Minuty pohybu po týdnech</div>
  <div class="chips"><span>4 týdny v řadě</span><span>Desítka</span><span>Nový rekord</span></div>
</div>'''

page('index.html', 'FORMA – jeden plán pro všechny tvoje sporty', 'Běh, kolo, plavání i síla v jednom týdenním plánu, který počítá celkovou zátěž, zvolňuje včas a kontrolují ho živí trenéři.', '', f'''
<section class="hero center"><div class="w">
  <div class="kick">Běh · kolo · plavání · síla · jóga · chůze</div>
  <h1>Jeden plán pro<br><em class="o">všechny tvoje sporty.</em></h1>
  <p class="lead">Aplikace na běh neví, že jsi včera jel na kole. Aplikace na posilování neví, že v neděli závodíš. FORMA je spojí do jednoho týdne, který počítá tvoji celkovou zátěž.</p>
  <div class="cta"><a class="btn" href="/dotaznik">Vyplnit dotazník – 4 minuty →</a><a class="btn alt" href="#planner">Sestavit si týden</a></div>
  <p class="note">Bez platby na začátek · funguje v mobilu jako aplikace · plán kontrolují živí trenéři</p>
  <div class="pills"><span>Společná zátěž všech sportů</span><span>Cyklus 3 + 1</span><span>Zdravotní omezení</span><span>Závody a termíny</span></div>
  <div style="margin-top:48px;text-align:left">{PLANNER}</div>
</div></section>

<section class="s"><div class="w">
  <div class="kick">Proč to jinde nefunguje</div><h2>Pět aplikací, které o sobě nevědí</h2>
  <p class="lead">Běžci mají jednu aplikaci, cyklisti druhou, v posilovně třetí. Každá plánuje, jako by ostatní sporty neexistovaly. Přetížení přijde ze součtu, ne z jednoho tréninku.</p>
  <div class="grid g3">
    {card('swap','Společná zátěž','Běh, kolo a plavání mají různou zátěž na minutu. FORMA je převádí na společný základ, takže víš, kolik toho tělo opravdu zvládá.')}
    {card('calendar','Zvolnění ve správný čas','Tři týdny nahoru, čtvrtý volněji. Plán zvolní sám a ty nemusíš hádat, kdy si odpočinout.')}
    {card('users','Člověk za plánem','Plán kontrolují dva živí trenéři. AI pomáhá, ale může se mýlit, proto rozhoduje trenér.')}
  </div>
</div></section>

<section class="s alt"><div class="w">
  <div class="kick">Když se něco změní</div><h2>Nahraď trénink, ne jeho smysl</h2>
  <p class="lead">Bolí koleno, prší nebo máš míň času? Trénink vyměníš za jiný sport se stejnou zátěží. Vyzkoušej si, jak to funguje.</p>
  <div class="sw rv">
    <div class="swb" id="swOld"></div>
    <div class="arrow"><svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg></div>
    <div class="swb new" id="swNew"></div>
  </div>
  <div class="grid g3" style="margin-top:22px"><div><h3>Původní sport</h3><div class="ctl" id="swFrom"></div></div><div><h3>Délka</h3><div class="ctl" id="swMin"></div></div><div><h3>Nahradit sportem</h3><div class="ctl" id="swTo"></div></div></div>
</div></section>

<section class="s dark"><div class="w">
  <div class="kick">Život se nehraje podle plánu</div><h2>Plán, který se přizpůsobí tobě</h2>
  <div class="tabs" id="tabs"></div>
  <div class="scn" id="scn"></div>
</div></section>

<section class="s"><div class="w">
  <div class="kick">Všechno na jednom místě</div><h2>Víc než plán</h2>
  <div class="grid g3">
    {card('chart','Výsledky a rekordy','Grafy po týdnech, osobní rekordy v běhu, na kole i v bazénu a srozumitelné věty místo tabulek.')}
    {card('medal','Odznaky a série','17 odznaků od prvního tréninku po půlmaraton. U každého vidíš, kolik ti chybí.')}
    {card('watch','Hodinky a Strava','Garmin, Apple Watch, Polar a další pošlou trénink do Stravy a odtud do FORMY. Návod je v aplikaci.')}
    {card('map','Mapa míst v ČR','Posilovny, bazény, koupání v přírodě a místa pro běh a kolo. Najdeš nejlepší místa kolem sebe.')}
    {card('heart','Zdraví v plánu','Zlomená noha nebo bolavá záda? Omezení uvidí trenér i plán a cviky se podle toho upraví.')}
    {card('coin','Kredity','Dokup si jen to, co potřebuješ: jídelníček, konzultaci nebo individuální trénink.')}
  </div>
</div></section>

<section class="s alt"><div class="w"><div class="hero" style="padding:0;background:none"><div class="g">
  <div><div class="kick">Vidíš, že to funguje</div><h2>Pokrok, který je vidět</h2><p class="lead">Týdny v řadě, nové rekordy a přehled, jak plníš plán. Svůj měsíc jedním klepnutím sdílíš.</p><p style="margin-top:24px"><a class="btn alt" href="/web/funkce.html">Všechny funkce →</a></p></div>
  {PHONE}
</div></div></div></section>

<section class="s"><div class="w center">
  <div class="kick">Pro trenéry</div><h2>Víc klientů, méně administrativy</h2><p class="lead">Přehled, kdo vypadává, plány s kontrolou, rezervace a objednávky za kredity.</p>
  <p style="margin-top:26px"><a class="btn" href="/web/pro-trenery.html">Jsem trenér →</a></p>
</div></section>

<section class="s alt"><div class="w">
  <div class="kick center">Ceník</div><h2 class="center">Vyber si, kolik podpory chceš</h2>
  <div id="packages" class="grid g3"><div class="card"><p>Načítám ceník…</p></div></div>
</div></section>

<section class="s"><div class="w" style="max-width:820px">
  <div class="kick">Časté otázky</div><h2>Než začneš</h2>
  <details><summary>Musím si aplikaci stahovat z App Storu?</summary><p>Ne. FORMA funguje v prohlížeči a na iPhonu i Androidu ji přidáš na plochu jedním klepnutím. Chová se jako běžná aplikace a aktualizuje se sama.</p></details>
  <details><summary>Kdo plán vlastně sestavuje?</summary><p>Návrh vzniká podle dotazníku a kontrolují ho trenéři. AI se může mýlit, proto rozhoduje živý člověk.</p></details>
  <details><summary>Co když mám zdravotní omezení?</summary><p>Napiš to v dotazníku nebo trenérovi do chatu. Plán se podle toho upraví. Souhlas se zpracováním zdravotních údajů můžeš kdykoli odvolat.</p></details>
  <details><summary>Jak propojím hodinky?</summary><p>Přes Stravu: hodinky pošlou trénink do Stravy a Strava ho předá do FORMY. Návod krok za krokem je v aplikaci.</p></details>
  <details><summary>Dá se předplatné zrušit?</summary><p>Ano, kdykoli v nastavení účtu v aplikaci.</p></details>
</div></section>
{band('Začni dnes, první krok trvá 4 minuty','Vyplň dotazník a hned uvidíš, kde jsi a jaký plán by ti seděl.','Vyplnit dotazník →')}
''', '<script src="/web/planner.js"></script>')

page('funkce.html', 'Funkce FORMY – víc sportů v jednom plánu, výsledky, odznaky, mapa', 'Týdenní plán pro víc sportů, výměna tréninku, závody, výsledky a rekordy, odznaky, Strava, mapa míst, kredity a chat s trenérem.', 'funkce', f'''
<section class="hero"><div class="w"><div class="kick">Funkce</div><h1>Všechno ke cvičení<br><em class="o">na jednom místě</em></h1><p class="lead">Žádné přepínání mezi pěti aplikacemi. Plán, deník, výsledky, hodinky a trenér dohromady.</p></div></section>
<section class="s"><div class="w"><div class="grid g2">
  {card('calendar','Týdenní plán pro víc sportů','Běh, kolo, plavání, síla, jóga i chůze v jednom týdnu. Cyklus tři týdny nahoru a jeden volněji. Trenér plán kontroluje a můžeš ho upravit.')}
  {card('swap','Výměna tréninku','Nahradíš trénink jiným sportem se stejnou zátěží. Když ho zrušíš (nemoc, zranění, čas), plán se přepočítá a nic nepropadne.')}
  {card('target','Závody a termíny','Zadáš závod nebo dobu, kdy nemůžeš trénovat. Termín uvidí trenér a při přípravě týdnů s ním počítá. V den závodu ti zafandí.')}
  {card('chart','Výsledky a rekordy','Grafy po týdnech a měsících, osobní rekordy v běhu, na kole i v bazénu, srovnání s minulým měsícem.')}
  {card('medal','Odznaky a série','17 odznaků za první trénink, pravidelnost, kilometry nebo desítku. Svůj měsíc můžeš sdílet.')}
  {card('watch','Hodinky a Strava','Garmin, Apple Watch, Polar, Suunto a další pošlou trénink do Stravy a odtud do FORMY.')}
  {card('map','Mapa míst','Posilovny, bazény, koupání v přírodě a místa pro běh a kolo po celé ČR. Přidáš vlastní a nahlásíš chybu.')}
  {card('chat','Chat s trenérem','Zprávy, fotky a odpovědi od živého trenéra. Když něco bolí, napíšeš to a plán se upraví.')}
  {card('heart','Zdraví v plánu','Zdravotní omezení vidí plán i trenér. Souhlas můžeš kdykoli odvolat, údaje stáhnout nebo smazat.')}
  {card('coin','Kredity','Dokup si jídelníček, konzultaci nebo individuální trénink bez závazku na celý měsíc.')}
</div></div></section>
<section class="s alt"><div class="w"><div class="grid g2" style="align-items:center"><div><div class="kick">Soukromí</div><h2>Tvoje data jsou tvoje</h2><p class="lead">Propojení se Stravou kdykoli odpojíš a tokeny jsou uložené šifrovaně. Zdravotní údaje můžeš odvolat, stáhnout nebo smazat účet.</p></div><div class="card">{ic('lock')}<h3>V praxi</h3><p>Trenér vidí jen to, co mu sdílíš. Podrobnosti jsou v <a href="/soukromi.html" style="color:#c2370f">zásadách ochrany soukromí</a>.</p></div></div></div></section>
{band('Vyzkoušej to na sobě','Dotazník zabere 4 minuty a nic tě nezavazuje.','Vyplnit dotazník →')}
''')

page('pro-trenery.html', 'FORMA pro trenéry – klienti, plány, rezervace i kredity', 'Přehled klientů, kdo vypadává, plány s kontrolou, rezervační systém s vlastním odkazem, chat a objednávky za kredity.', 'trenery', f'''
<section class="hero"><div class="w"><div class="g"><div><div class="kick">Pro trenéry</div><h1>Víc klientů,<br>méně <em class="o">administrativy</em></h1><p class="lead">Rezervace, plány, chat a přehled klientů v jedné aplikaci. Víš, komu napsat dřív, než přestane cvičit.</p><div class="cta" style="justify-content:flex-start"><a class="btn" href="/pro-trenery">Jsem trenér – chci začít →</a><a class="btn alt" href="/prihlaseni">Už mám účet</a></div></div>
<div class="phone" style="transform:rotate(-2deg)"><small>Přehled klientů · ukázka</small>
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:6px;margin:12px 0"><div style="background:#fde2e0;border-radius:12px;padding:8px;text-align:center"><b style="font-size:22px">2</b><div style="font-size:11px">vypadli</div></div><div style="background:#fff0d1;border-radius:12px;padding:8px;text-align:center"><b style="font-size:22px">3</b><div style="font-size:11px">v ohrožení</div></div><div style="background:#dff3e4;border-radius:12px;padding:8px;text-align:center"><b style="font-size:22px">11</b><div style="font-size:11px">v pohodě</div></div></div>
<div class="bar" style="grid-template-columns:1fr auto"><b>Klient A</b><span style="background:#fde2e0;color:#a3211b;padding:3px 9px;border-radius:9px;height:auto;font-size:11px">Vypadl</span></div><div style="font-size:12px;color:#6a645a">naposledy před 16 dny · plán 20 %</div>
<div class="bar" style="grid-template-columns:1fr auto;margin-top:12px"><b>Klient B</b><span style="background:#fff0d1;color:#8a5a00;padding:3px 9px;border-radius:9px;height:auto;font-size:11px">Ohrožen</span></div><div style="font-size:12px;color:#6a645a">naposledy před 8 dny · plán 35 %</div>
<div class="bar" style="grid-template-columns:1fr auto;margin-top:12px"><b>Klient C</b><span style="background:#dff3e4;color:#1d6b34;padding:3px 9px;border-radius:9px;height:auto;font-size:11px">V pohodě</span></div><div style="font-size:12px;color:#6a645a">dnes · 4 týdny v řadě · nový rekord</div></div></div></div></section>
<section class="s"><div class="w"><div class="kick">Co dostaneš</div><h2>Nástroje, které šetří čas</h2><div class="grid g3">
  {card('siren','Přehled klientů','Ranní kontrola: kdo vypadl, kdo je v ohrožení a kdo jede. Nahoře jsou ti, komu se vyplatí napsat první.')}
  {card('list','Plány s kontrolou','Návrh plánu vznikne automaticky, ty ho schválíš nebo upravíš. Klient ho uvidí, až je hotový.')}
  {card('calendar','Rezervace','Vlastní odkaz, dostupnost, potvrzení a připomínky. Klient si vybere termín sám.')}
  {card('chart','Výsledky klienta','Grafy, rekordy a splnění plánu v detailu každého klienta.')}
  {card('coin','Objednávky za kredity','Klient si u tebe objedná službu za kredity. Po splnění ji označíš a podíl se ti připíše.')}
  {card('shield','Zdraví pod kontrolou','Omezení klienta vidíš u plánu. Klient, který souhlas odvolá, se zobrazí jako soukromý.')}
</div></div></section>
<section class="s alt"><div class="w"><div class="kick">Jak začít</div><h2>Za tři kroky v provozu</h2><div class="grid g3 steps">
  <div class="card step rv"><h3>Zaregistruj se</h3><p>Vyplníš profil, specializace, ceny a místo působení.</p></div>
  <div class="card step rv"><h3>Počkej na schválení</h3><p>Každého trenéra schvalujeme osobně, aby klienti věděli, že mají kvalitu.</p></div>
  <div class="card step rv"><h3>Sdílej odkaz</h3><p>Pošli klientům odkaz na rezervaci. Plány, chat a výsledky se řeší v aplikaci.</p></div></div></div></section>
{band('Chceš s námi trénovat klienty?','Registrace trvá pár minut.','Jsem trenér →','/pro-trenery')}
''')

page('cenik.html', 'Ceník FORMY – balíčky pro každého', 'Balíčky FORMY podle toho, kolik podpory chceš. Začni dotazníkem a vyber si, co ti sedí.', 'cenik', f'''
<section class="hero center"><div class="w"><div class="kick">Ceník</div><h1>Vyber si <em class="o">tolik podpory</em>,<br>kolik chceš</h1><p class="lead">Balíčky se liší tím, jak rychle ti trenér odpoví a kolik péče dostaneš.</p></div></section>
<section class="s"><div class="w"><div id="packages" class="grid g3"><div class="card"><p>Načítám ceník…</p></div></div><p class="note" style="margin-top:22px">Předplatné můžeš kdykoli zrušit v aplikaci.</p></div></section>
<section class="s alt"><div class="w"><div class="kick">Doplňky</div><h2>Kredity na to, co zrovna potřebuješ</h2><p class="lead">Dokup si jídelníček, konzultaci s trenérem nebo individuální trénink bez závazku na celý měsíc.</p></div></section>
{band('Nevíš, který balíček?','Po dotazníku ti doporučíme ten, který sedí k tvému cíli.','Vyplnit dotazník →')}
''')
print('web hotov')
