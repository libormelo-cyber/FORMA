#!/usr/bin/env bash
# Sestaví aktualizace.zip: vezme rozbalenou aktuální aplikaci (složka "app" z posledního nasazení) a přidá integrace.
# Použití:  tools/build_update.sh <složka-app> <verze> <výstup.zip>
#   např.   tools/build_update.sh ./app 0.39.0-12281300 aktualizace.zip
set -euo pipefail
SRC="$(cd "$1" && pwd)"; VER="$2"; OUT="$(realpath -m "$3")"
HERE="$(cd "$(dirname "$0")/.." && pwd)"
W="$(mktemp -d)"; trap 'rm -rf "$W"' EXIT
rsync -a --exclude 'api/config.php' --exclude 'api/uploads/' --exclude 'migrace.sql' --exclude 'aktualizace*.zip' "$SRC"/ "$W"/
# patche (soubory aplikace)
for p in core.php privacy.php aktualizace.php zruseni-treninku htaccess-mapa; do
  f="$HERE/patches/$p"; [ -f "$f" ] || f="$HERE/patches/$p.patch"
  (cd "$W" && patch -p1 --no-backup-if-mismatch -s < "$f")
done
# správce: přepínač „Klient“. Cizí účet se pozná podle hesla (testovací klient žádné nemá), ne podle souhlasů –
# ty může správce v pohledu klienta sám potvrdit a přepínač by pak přestal fungovat.
python3 - "$W" <<'PY'
import sys, pathlib
f = pathlib.Path(sys.argv[1]) / 'api/routes/admin.php'
s = f.read_text(encoding='utf-8')
old = """    if ($c && one('SELECT 1 FROM consents WHERE user_id = ?', [$c['id']]))
        fail(409,"""
new = """    $foreign = fn ($row) => $row && one("SELECT 1 FROM users WHERE id = ? AND password_hash <> ''", [$row['id']]);
    if ($foreign($c)) {
        $email = 'test-' . $a['id'] . '-t@klient.forma';
        $c = one('SELECT id FROM users WHERE email = ?', [$email]);
    }
    if ($foreign($c))
        fail(409,"""
assert s.count(old) == 1, 'admin.php se změnil'
f.write_text(s.replace(old, new), encoding='utf-8')
PY
# náhradní testovací účet (test-ID-t@klient.forma) se musí chovat stejně jako test-ID@klient.forma
python3 - "$W" <<'PY'
import sys, pathlib
for rel in ['api/routes/client.php', 'api/lib/engage.php', 'api/lib/push.php']:
    f = pathlib.Path(sys.argv[1]) / rel
    s = f.read_text(encoding='utf-8'); o = s
    s = s.replace(r'test-\d+@klient\.forma', r'test-\d+(?:-t)?@klient\.forma').replace(r'test-(\d+)@klient\.forma', r'test-(\d+)(?:-t)?@klient\.forma')
    assert s != o, rel + ' se změnil'
    f.write_text(s, encoding='utf-8')
PY
# nové soubory
cp "$HERE"/api/routes/{strava,results,places,credits,templates,food,club}.php "$W/api/routes/"
cp "$HERE"/{propojeni,vysledky,mapa,kredity,tyden,prehled,jidelnicek,sablony,vyzvy}.html "$HERE"/{propojeni,vysledky,mapa,kredity,tyden,prehled,jidelnicek,sablony,vyzvy,forma-ext}.js "$HERE/integrace.css" "$HERE/mapa.css" "$W/"
mkdir -p "$W/vendor" && cp -r "$HERE/vendor/leaflet" "$W/vendor/"
# čistě světlý vzhled: motiv se nedá přepnout na tmavý
python3 - "$W" <<'PY'
import sys, pathlib, re
w = pathlib.Path(sys.argv[1])
t = (w/'theme.js').read_text(encoding='utf-8')
t2 = t.replace("function get() { try { return localStorage.getItem(KEY) || 'auto'; } catch (e) { return 'auto'; } }", "function get() { return 'light'; }").replace("set: function (v) { try { localStorage.setItem(KEY, v); } catch (e) {} apply(); }", "set: function () { apply(); }")
assert t2 != t and "return 'light'" in t2, 'theme.js se změnil'
(w/'theme.js').write_text(t2, encoding='utf-8')
h = (w/'index.html').read_text(encoding='utf-8')
h = h.replace('<html lang="cs">', '<html lang="cs" data-theme="light">').replace('content="#07080a"', 'content="#f5f2ec"').replace('content="black-translucent"', 'content="default"')
(w/'index.html').write_text(h, encoding='utf-8')
m = (w/'manifest.webmanifest').read_text(encoding='utf-8')
(w/'manifest.webmanifest').write_text(m.replace('#0b0c0e', '#f5f2ec'), encoding='utf-8')
PY
# úpravy zkompilované aplikace (menu, plán, hodinky)
python3 "$HERE/tools/patch_bundle.py" "$W" "$VER"
# klíč k aktualizační stránce: stejný při každém vydání (soubor update_key.txt), v zipu jako api/update_key.php
[ -s "$HERE/update_key.txt" ] || head -c 24 /dev/urandom | base64 | tr -dc 'A-Za-z0-9' | head -c 32 > "$HERE/update_key.txt"
printf '<?php return %s;\n' "'$(cat "$HERE/update_key.txt")'" > "$W/api/update_key.php"
# staré balíky aplikace do zipu nepatří (starší než 14 dní je aktualizace.php sama smaže)
new=$(grep -o "index-[A-Za-z0-9_-]*\.js" "$W/index.html" | head -1)
find "$W/assets" -name "index-*.js" ! -name "$new" -delete
# menu: skript se načte na každé stránce aplikace
grep -q forma-ext.js "$W/index.html" || sed -i 's#<script src="/unread.js" defer></script>#<script src="/unread.js" defer></script>\n    <script src="/forma-ext.js" defer></script>#' "$W/index.html"
# nová verze + nová zásoba service workeru (klienti si načtou nové soubory)
echo -n "$VER" > "$W/version.txt"
sed -i -E "s/forma-v[0-9]+(-[A-Za-z0-9.]+)?/forma-v$(echo "$VER" | tr -c "A-Za-z0-9\n" "-")/" "$W/sw.js"   # každé vydání má vlastní název mezipaměti, aby se staré soubory nikdy nedržely
sed -i "s#/forma-ext.js\"#/forma-ext.js?v=$VER\"#" "$W/index.html"
# ikona aplikace v barvách FORMY (oranžová + krémová); odkazy dostanou číslo vydání, protože telefony ikony drží v paměti
for f in icon.svg icon-192.png icon-512.png icon-maskable-512.png apple-touch-icon.png favicon.ico; do cp "$HERE/ikony/$f" "$W/$f"; done
sed -i -E "s#(href=\"/(favicon\.ico|icon\.svg|apple-touch-icon\.png))\"#\1?v=$VER\"#g" "$W/index.html"
sed -i -E "s#\"src\": \"/(icon[^\"?]*)\"#\"src\": \"/\1?v=$VER\"#g" "$W/manifest.webmanifest"
# naše nezahashované stránky a skripty se nesmí držet v mezipaměti (jinak telefon ukazuje starou verzi)
python3 - "$W" "$VER" <<'PY'
import sys, pathlib
w = pathlib.Path(sys.argv[1]); ver = sys.argv[2]
h = (w/'.htaccess').read_text(encoding='utf-8')
old = '(index\\.html|sw\\.js|version\\.txt|\\.php)$'
assert old in h, '.htaccess se změnil'
h = h.replace(old, '(index\\.html|sw\\.js|version\\.txt|\\.php|(propojeni|vysledky|mapa|kredity|tyden|prehled|jidelnicek|sablony|forma-ext|funkce|pro-trenery|cenik|web|planner)\\.(html|js|css)|integrace\\.css)$')
(w/'.htaccess').write_text(h, encoding='utf-8')
f = w/'forma-ext.js'; t = f.read_text(encoding='utf-8')
f.write_text(t.replace(".html'", ".html?v=" + ver + "'"), encoding='utf-8')
PY
# .js a .css se v prohlížeči drží celý rok (.htaccess), proto mají naše soubory v odkazech číslo vydání, jinak by telefon vozil staré
mkdir -p "$W/web" && cp "$HERE"/web/*.{html,css,js} "$W/web/"
for f in "$W"/web/*.html; do sed -i -E "s#(src|href)=\"/web/(web|planner)\.(js|css)\"#\1=\"/web/\2.\3?v=$VER\"#g" "$f"; done
for f in "$W"/{propojeni,vysledky,mapa,kredity,tyden,prehled,jidelnicek,sablony,vyzvy,index}.html; do
  sed -i -E "s#(src|href)=\"/(propojeni|vysledky|mapa|kredity|tyden|prehled|jidelnicek|sablony|integrace|forma-ext|theme)\.(js|css)\"#\1=\"/\2.\3?v=$VER\"#g" "$f"
done
# kontrola syntaxe všech PHP
find "$W" -name '*.php' -print0 | xargs -0 -n1 php -l >/dev/null
rm -f "$OUT"; (cd "$W" && zip -qr "$OUT" .)
echo "Hotovo: $OUT ($(du -h "$OUT" | cut -f1))"
