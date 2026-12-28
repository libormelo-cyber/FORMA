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
# nové soubory
cp "$HERE"/api/routes/{strava,results,places,credits}.php "$W/api/routes/"
cp "$HERE"/{propojeni,vysledky,mapa,kredity,tyden}.html "$HERE"/{propojeni,vysledky,mapa,kredity,tyden,forma-ext}.js "$HERE/integrace.css" "$W/"
mkdir -p "$W/vendor" && cp -r "$HERE/vendor/leaflet" "$W/vendor/"
# menu: skript se načte na každé stránce aplikace
grep -q forma-ext.js "$W/index.html" || sed -i 's#<script src="/unread.js" defer></script>#<script src="/unread.js" defer></script>\n    <script src="/forma-ext.js" defer></script>#' "$W/index.html"
# nová verze + nová zásoba service workeru (klienti si načtou nové soubory)
echo -n "$VER" > "$W/version.txt"
n=$(grep -o "forma-v[0-9]*" "$W/sw.js" | head -1 | tr -dc 0-9); sed -i "s/forma-v$n/forma-v$((n+1))/" "$W/sw.js"
# kontrola syntaxe všech PHP
find "$W" -name '*.php' -print0 | xargs -0 -n1 php -l >/dev/null
rm -f "$OUT"; (cd "$W" && zip -qr "$OUT" .)
echo "Hotovo: $OUT ($(du -h "$OUT" | cut -f1))"
