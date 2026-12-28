#!/usr/bin/env python3
"""Úpravy zkompilované aplikace (bez zdrojáků Reactu): vloží nové části přímo do menu, plánu a nastavení.
Použití: patch_bundle.py <složka-aplikace> <verze>
Hledá v balíku konkrétní úseky kódu; když se nějaký nenajde (aplikace se mezitím změnila), skončí chybou a nic nepřepíše.
Výsledek se uloží pod novým názvem souboru (kvůli mezipaměti prohlížečů) a odkaz v index.html se přepíše."""
import hashlib, re, sys, pathlib

root = pathlib.Path(sys.argv[1]); version = sys.argv[2]
index = (root / 'index.html').read_text(encoding='utf-8')
m = re.search(r'/assets/(index-[A-Za-z0-9_-]+\.js)', index)
if not m: sys.exit('V index.html není odkaz na balík aplikace')
old_name = m.group(1)
s = (root / 'assets' / old_name).read_text(encoding='utf-8')
if '__CancelSess' in s: sys.exit('Balík už je upravený: spusť to nad čistou kopií aplikace')

def once(old, new, label):
    global s
    c = s.count(old)
    if c != 1: sys.exit(f'Úsek „{label}“ se v balíku nenašel jednou (nalezeno {c}×), aplikace se změnila')
    s = s.replace(old, new)

# 1) řádek menu umí odkaz na samostatnou stránku (.html)
once('return l?n.jsx(K,{to:l,className:"fm-mr",children:c}):',
     'return l?(String(l).includes(".html")?n.jsx("a",{href:l,className:"fm-mr",children:c}):n.jsx(K,{to:l,className:"fm-mr",children:c})):',
     'řádek menu')

# 2) Profil: nové položky
rows = ('n.jsx(__MenuRow,{icon:js,title:"Výsledky a rekordy",sub:"Grafy, nejlepší časy, vývoj",to:"/vysledky.html?v=' + version + '"}),'
        'n.jsx(__MenuRow,{icon:Va,title:"Týdenní trénink přehledně",sub:"Přesunout nebo zrušit trénink",to:"/tyden.html?v=' + version + '"}),'
        'n.jsx(__MenuRow,{icon:Ai,title:"Propojit hodinky a Stravu",sub:"Tréninky z hodinek samy v aplikaci",to:"/propojeni.html?v=' + version + '"}),'
        'n.jsx(__MenuRow,{icon:Va,title:"Mapa míst",sub:"Posilovny, bazény, místa k běhu a kolu",to:"/mapa.html?v=' + version + '"}),'
        'n.jsx(__MenuRow,{icon:Va,title:"Výživa",sub:"Cíl kalorií podle plánu, deník jídla a pití",to:"/jidelnicek.html?v=' + version + '"}),'
        'n.jsx(__MenuRow,{icon:Va,title:"Výzvy s ostatními",sub:"Soutěž s klienty svého trenéra, dobrovolně",to:"/vyzvy.html?v=' + version + '"}),'
        'n.jsx(__MenuRow,{icon:dx,title:"Kredity",sub:"Dokup jídelníček a další služby",to:"/kredity.html?v=' + version + '"}),'
        'n.jsx(__MenuRow,{icon:Rf,title:"Co je nového",sub:"Novinky v aplikaci",onClick:()=>window.formaWhatsNew&&window.formaWhatsNew.show(!0)}),')
once('to:"/app/profil/mereni"}),', 'to:"/app/profil/mereni"}),' + rows, 'profil: menu')
if '"0.38.0-12160734"' not in s: sys.exit('Číslo verze se v balíku nenašlo')
s = s.replace('"0.38.0-12160734"', f'"{version}"')

# 2b) Správce a trenér: odkazy v jejich vlastním nastavení (jiná obrazovka než klientský Profil)
once('return a?n.jsx(K,{to:a,className:"list-item",children:o}):n.jsx("button",{type:"button",className:"list-item",style:{width:"100%",textAlign:"left"},onClick:l,children:o})}',
     'return a?(String(a).includes(".html")?n.jsx("a",{href:a,className:"list-item",children:o}):n.jsx(K,{to:a,className:"list-item",children:o})):n.jsx("button",{type:"button",className:"list-item",style:{width:"100%",textAlign:"left"},onClick:l,children:o})}', 'správce: řádek')
once('to:"/admin/nastaveni?sekce=mapy"}),n.jsx(__Line,{icon:Un,title:"Upozornění správců"',
     'to:"/admin/nastaveni?sekce=mapy"}),'
     'n.jsx(__Line,{icon:Ai,title:"Strava a hodinky – nastavení",sub:"Klíče ze Stravy, zapnutí propojení pro všechny",to:"/propojeni.html?v=' + version + '"}),'
     'n.jsx(__Line,{icon:Va,title:"Mapa míst – naplnit daty",sub:"Načtení posiloven, bazénů a míst z OpenStreetMap",to:"/mapa.html?v=' + version + '"}),'
     'n.jsx(__Line,{icon:dx,title:"Kredity – zůstatky a objednávky",sub:"Dobít kredity, vyplatit trenéry",to:"/kredity.html?v=' + version + '"}),'
     'n.jsx(__Line,{icon:Rf,title:"Co je nového",sub:"Novinky v aplikaci",onClick:()=>window.formaWhatsNew&&window.formaWhatsNew.show(!0)}),'
     'n.jsx(__Line,{icon:Un,title:"Upozornění správců"', 'správce: nastavení')
once('n.jsx(j,{icon:Rf,title:"Průvodce zónou trenéra",onClick:()=>{qu(e.team?"team":"external"),a("/trener")}}),',
     'n.jsx(j,{icon:Va,title:"Přehled klientů – kdo vypadává",onClick:()=>{location.href="/prehled.html?v=' + version + '"}}),'
     'n.jsx(j,{icon:Va,title:"Šablony plánů",onClick:()=>{location.href="/sablony.html?v=' + version + '"}}),'
     'n.jsx(j,{icon:Va,title:"Výzvy pro klienty",onClick:()=>{location.href="/vyzvy.html?v=' + version + '"}}),'
     'n.jsx(j,{icon:dx,title:"Kredity a objednávky",onClick:()=>{location.href="/kredity.html?v=' + version + '"}}),'
     'n.jsx(j,{icon:Va,title:"Mapa míst",onClick:()=>{location.href="/mapa.html?v=' + version + '"}}),'
     'n.jsx(j,{icon:Rf,title:"Co je nového",onClick:()=>window.formaWhatsNew&&window.formaWhatsNew.show(!0)}),'
     'n.jsx(j,{icon:Rf,title:"Průvodce zónou trenéra",onClick:()=>{qu(e.team?"team":"external"),a("/trener")}}),', 'trenér: profil')

# 3) Hodinky: Strava hned nahoře
once('n.jsx("p",{className:"small muted",children:"Nahraj soubor GPX nebo TCX. Zapíše se čas i vzdálenost a spáruje se s plánem. Automatické propojení zatím není."}),',
     'n.jsx("a",{href:"/propojeni.html",className:"btn primary block",children:"Propojit Stravu a hodinky"}),'
     'n.jsx("p",{className:"small muted",children:"Návod krok za krokem je uvnitř. Po propojení se tréninky z hodinek ukládají samy. Jde to i ručně: nahraj soubor GPX nebo TCX, zapíše se čas i vzdálenost a spáruje se s plánem."}),',
     'hodinky')

# 4) pouze světlý vzhled
once('[["light","☀ Světlý"],["dark","☾ Tmavý"],["auto","Podle telefonu"]].map(([a,l])=>n.jsx("button",{type:"button",className:J(t===a&&"on")',
     '[["light","☀ Světlý"]].map(([a,l])=>n.jsx("button",{type:"button",className:J("on")', 'vzhled')

# 5) plán: zrušený trénink v seznamu + zrušení v okně tréninku
once('n.jsx("b",{className:"small",children:F.title}),',
     'n.jsx("b",{className:"small",style:F.status==="cancelled"?{textDecoration:"line-through",opacity:.6}:void 0,children:F.title}),', 'plán: název')
once('F.actual_min," z ",F.minutes," min"]})]}),',
     'F.actual_min," z ",F.minutes," min"]}),F.status==="cancelled"&&n.jsx("p",{className:"tiny warn",children:"Zrušeno"})]}),', 'plán: zrušeno')
once('children:P.slice(0,2)},P))})]})]}),n.jsx(rl,{e:r,onClose',
     'children:P.slice(0,2)},P))})]}),(e.kind!=="race"&&!e.done||e.status==="cancelled")&&n.jsx(__CancelSess,{s:e,week:t,onChange:a,onClose:s})]}),n.jsx(rl,{e:r,onClose', 'plán: okno')
cancel_comp = ('function __CancelSess({s:e,week:t,onChange:a,onClose:s}){const l=re(),[r,i]=x.useState(!1),[o,c]=x.useState(!1),'
  'd=async m=>{c(!0);try{const p=await pt(`/plan/weeks/${t.id}/sessions/${e.idx}`,m?{cancel:!0,reason:m}:{cancel:!1});s(),a(p),l(m?"Trénink je zrušený":"Trénink je zpět v plánu")}catch(p){l(p.message),c(!1)}};'
  'if(e.status==="cancelled")return n.jsx("button",{type:"button",className:"btn block",disabled:o,onClick:()=>d(null),children:"Vrátit zrušený trénink do plánu"});'
  'return r?n.jsxs("div",{className:"card tight stack",style:{gap:8},children:[n.jsx("p",{className:"small",style:{margin:0},children:"Proč trénink rušíš? Trenér to uvidí a podle toho ti plán upraví."}),'
  '...[["ill","Jsem nemocný(á)"],["injury","Zranění nebo bolest"],["time","Nemám čas"],["weather","Počasí"],["other","Jiný důvod"]].map(([k,v])=>n.jsx("button",{type:"button",className:"btn sm block",disabled:o,onClick:()=>d(k),children:v},k)),'
  'n.jsx("button",{type:"button",className:"btn sm ghost block",onClick:()=>i(!1),children:"Nechat v plánu"})]}):'
  'n.jsx("button",{type:"button",className:"btn ghost block sm",onClick:()=>i(!0),children:"Zrušit trénink (ne jen přesunout)"})}\n')
once('function __DropComp(', cancel_comp + 'function __DropComp(', 'definice zrušení')


# 6) knihovna cviků: vysvětlení svalů a doplňující informace v detailu cviku
import json as _json
sys.path.insert(0, str(pathlib.Path(__file__).parent))
from cviky_obsah import SVALY, CVIKY
_sv = {k: {'n': v[0], 'd': v[1], 't': v[2]} for k, v in SVALY.items()}
_cv = {k: dict(zip(['why', 'easy', 'hard', 'br', 'tip'], v)) for k, v in CVIKY.items()}
exinfo = ('const __SVALY=' + _json.dumps(_sv, ensure_ascii=False) + ',__CVIKY=' + _json.dumps(_cv, ensure_ascii=False) + ';'
  'function __ExInfo({e:e,p:a,s:l}){const c=__CVIKY[e.id],m=[...a,...l].filter((k,i,r)=>r.indexOf(k)===i&&__SVALY[k]),h=(t,o,ch)=>n.jsx(t,{...o,children:ch});'
  'if(!c&&!m.length)return null;'
  'return h("div",{className:"stack"},[c&&h("div",{className:"card stack",style:{gap:8},key:"c"},['
  'h("p",{className:"eyebrow",key:1},"Proč tento cvik"),h("p",{className:"small",key:2},c.why),'
  'h("p",{className:"small",key:3},[h("b",{key:1},"Dýchání: "),c.br]),'
  'h("p",{className:"small",key:4},[h("b",{key:1},"Lehčí: "),c.easy]),h("p",{className:"small",key:5},[h("b",{key:1},"Těžší: "),c.hard]),'
  'h("p",{className:"small",style:{background:"var(--bg)",borderRadius:12,padding:"8px 10px",margin:0},key:6},[h("b",{key:1},"Tip: "),c.tip])]),'
  'm.length>0&&h("div",{className:"card stack",style:{gap:8},key:"m"},[h("p",{className:"eyebrow",key:"e"},"Co tyto svaly dělají"),'
  '...m.map(k=>h("details",{key:k,style:{borderTop:"1px solid rgba(0,0,0,.08)",paddingTop:6}},[h("summary",{style:{cursor:"pointer",fontWeight:600},key:1},__SVALY[k].n+(a.includes(k)?" · hlavní":" · pomocný")),h("p",{className:"small",style:{margin:"6px 0 2px"},key:2},__SVALY[k].d),h("p",{className:"tiny muted",key:3},__SVALY[k].t)]))])])}\n')
once('n.jsxs("div",{className:"stack",children:[n.jsx("h3",{children:"Provedení"})',
     'n.jsx(__ExInfo,{e:e,p:a,s:l}),n.jsxs("div",{className:"stack",children:[n.jsx("h3",{children:"Provedení"})', 'detail cviku')
once('function __DropComp(', exinfo + 'function __DropComp(', 'definice ExInfo')

new_name = 'index-' + hashlib.sha1(s.encode()).hexdigest()[:8] + '.js'
(root / 'assets' / new_name).write_text(s, encoding='utf-8')
(root / 'index.html').write_text(index.replace(old_name, new_name), encoding='utf-8')
print(f'Balík upraven: {old_name} → {new_name}')
