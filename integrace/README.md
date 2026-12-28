# Integrace FORMA – nasazení (Strava, výsledky, mapa míst, zrušení tréninku)

Hotový backend + stránka „Propojení“. Otestováno lokálně proti kopii kódu 0.38.0 s MariaDB (import, aktualizace, deduplikace, šifrování tokenů, webhook, smazání účtu). **Neotestováno proti skutečné Stravě** – k tomu je potřeba tvoje aplikace u Stravy a skutečný účet (viz Krok 5).

## Co je uvnitř
| Soubor | Kam na server | Co dělá |
|---|---|---|
| `api/routes/strava.php` | `api/routes/` | celé napojení (OAuth, webhook, import, odpojení). Načte se samo. |
| `propojeni.html`, `propojeni.js` | kořen webu | stránka pro klienta: Propojit / Synchronizovat / Odpojit |
| `patches/core.php.patch` | `api/lib/core.php` | smazání účtu zruší přístup u Stravy a smaže tokeny |
| `patches/privacy.php.patch` | `api/routes/privacy.php` | export dat obsahuje stav propojení (bez tokenů) |
| `patches/aktualizace.php.patch` | `aktualizace.php` | stránka aktualizace se otevře jen s tajným klíčem |

Patche jdou použít příkazem `patch -p1 < patches/xxx.patch` v kořeni webu, nebo ručně (jsou to 2–7 řádků).

## Strava bez editace config.php
Správce otevře Profil → Propojit hodinky a Stravu → karta „Nastavení Stravy“, podle návodu založí aplikaci na strava.com/settings/api a vloží Client ID a Secret. Aplikace klíče ověří, uloží (secret šifrovaně, klíč v api/integ_key.php) a sama zapne webhook. Ruční `strava` v config.php má dál přednost.

## Zapojení přímo do aplikace (verze 0.39)
`tools/patch_bundle.py` upraví zkompilovaný balík aplikace (bez zdrojů Reactu) a `tools/build_update.sh` ho spustí: v Profilu přibudou položky (Výsledky, Týdenní trénink, Propojit hodinky a Stravu, Mapa míst, Kredity, Co je nového), v části Měření a hodinky je nahoře tlačítko Propojit Stravu, v okně tréninku je „Zrušit trénink“ s důvody, zrušený trénink je v plánu přeškrtnutý. Vzhled je pouze světlý (theme.js, index.html, manifest). „Co je nového“ se ukáže jednou po každé aktualizaci (`forma-ext.js`). Když se aplikace změní tak, že některý úsek nejde najít, skript skončí chybou a nic nepřepíše.

## Další části (2. dávka)
| Soubor | Kam | Co dělá |
|---|---|---|
| `api/routes/results.php` | `api/routes/` | `GET /api/results`: souhrny, 12 týdnů, měsíce, osobní rekordy (nejlepší časy), věty pro klienta; `GET /api/trainer/clients/{id}/results` pro trenéra |
| `vysledky.html`, `vysledky.js` | kořen webu | stránka Moje výsledky (grafy, rekordy, srozumitelné věty) |
| `api/routes/places.php` | `api/routes/` | mapa míst: seznam, nejlepší v okolí, hodnocení, doplnění cen a kvality vody (schvaluje správce), návrh nového místa |
| `tools/import_osm.php` | `tools/` (mimo veřejné soubory) | import míst z OpenStreetMap, spouští se z příkazové řádky |
| `mapa.html`, `mapa.js`, `vendor/leaflet/` | kořen webu | stránka s mapou (Leaflet, podklad Mapy.cz) |
| `integrace.css` | kořen webu | společné styly stránek |
| `patches/zruseni-treninku.patch` | `plan.php`, `trainer.php`, `admin.php`, `today.php` | zrušení tréninku s důvodem (ne jen přesun); zrušené se nepočítají do plánu; trenér dostane upozornění |
| `patches/htaccess-mapa.patch` | `.htaccess` | povolí obrázky map z api.mapy.cz |

**Zrušení tréninku (API):** `PATCH /api/plan/weeks/{id}/sessions/{idx}` s `{"cancel": true, "reason": "ill|injury|time|weather|other"}`; zpět `{"cancel": false}`. Tlačítko v aplikaci zatím chybí (frontend je zkompilovaný), API je připravené.

**Mapa:** v `api/config.php` musí být `mapy_api_key` (klíč z developer.mapy.com omezený na doménu app.melovi.cz). Data se naplní `php tools/import_osm.php` (potřebuje přístup na overpass-api.de; jinak na vlastním počítači `--dump=data.json` a na serveru `--file=data.json`). Data z Google Maps se neukládají (podmínky Google to zakazují), u každého místa je jen odkaz do Map Google.

## Postup (Strava)
1. **Strava**: https://www.strava.com/settings/api → vytvoř aplikaci. „Authorization Callback Domain“ = `app.melovi.cz`. Zapiš Client ID a Client Secret.
2. **`api/config.php`** (soubor na serveru, do gitu nepatří) doplň:
   ```php
   'strava' => ['client_id' => '…', 'client_secret' => '…', 'verify_token' => 'dlouhý-náhodný-text'],
   'update_key' => 'dlouhý-náhodný-klíč-min-20-znaků',
   ```
3. Nahraj soubory z tabulky, použij patche. Aktualizace se pak otevírá jako `…/aktualizace.php?k=KLÍČ`.
4. **Webhook (jednou)**: jako přihlášený správce zavolej `POST https://app.melovi.cz/api/admin/integrations/strava/subscribe`. Stav ukáže `GET /api/admin/integrations/strava`.
5. **Test**: klient s platným souhlasem se zdravotními údaji otevře `/propojeni.html` → Propojit Stravu → po návratu se načte posledních 30 dní. Pak nahraj aktivitu z hodinek a zkontroluj, že se objeví během pár minut a že se v plánu označí trénink jako splněný.

## Jak to funguje
- Klient povolí Stravu (scope `read,activity:read_all`). Tokeny se ukládají šifrované (AES-256-GCM).
- Strava pošle webhook (nová / změněná / smazaná aktivita) → FORMA stáhne detail → uloží trénink (sport, čas, km, průměrný tep, kalorie) → spáruje s plánem.
- Aktivita, která je už zapsaná ručně nebo ze souboru GPX (začátek do 3 minut, stejný sport), se jen propojí, nezdvojí.
- Souhlas se zdravotními údaji je podmínkou. Po jeho odvolání se nic dalšího neukládá.
- Mapování sportů: běh, kolo (vč. horského, gravel, e-bike, virtuální), plavání, turistika, chůze, jóga, posilování/workout. Ostatní druhy se přeskočí.

## Před ostrým spuštěním ověřit
- **Podmínky Strava API**: nová aplikace smí zpočátku obsloužit jen malý počet sportovců; pro víc uživatelů je potřeba o navýšení požádat. Ověř také omezení použití dat (zejména pro AI). Do zásad ochrany údajů doplň Stravu jako příjemce/zdroj dat.
- Odkaz na `/propojeni.html` zatím v aplikaci není (frontend je zkompilovaný). Dočasně ho dej klientům přímo, nebo ho doplníme do menu ve zdrojovém kódu.
- Apple Zdraví a Kalorické tabulky: na stránce jsou jako „připravujeme“.

## Mapa míst: naplnění daty
Správce otevře mapu (Profil → Mapa míst). Je-li prázdná, ukáže se tlačítko „Načíst místa z OpenStreetMap“, které data stáhne ve 30 krocích přímo z aplikace (nic nespouští přes příkazový řádek). Podklad mapy: Mapy.cz, je-li v config.php `mapy_api_key` a funguje, jinak OpenStreetMap.

## Cache prohlížeče
`.htaccess` drží .js a .css celý rok. Naše soubory proto mají v odkazech `?v=<vydání>` a service worker má pro každé vydání vlastní název mezipaměti, takže se po aktualizaci načtou vždy nové.

## Marketingový web (0.42.0)
Statické stránky v `/web/`: `index.html` (úvod), `funkce.html`, `pro-trenery.html`, `cenik.html` (ceny se živě načítají z `/api/packages`, ukázky v telefonech jsou označené jako ukázky). Beze změny jdou přesunout na vlastní doménu (odkazy na aplikaci jsou absolutní od `/`, při přesunu je nutné je změnit na `https://app.melovi.cz/...`). Stránky mají `?v=` pro obejití cache.

## Výživa a šablony plánů (0.44.0)
- **Výživa** (`/jidelnicek.html`, API `GET /api/nutrition`, `POST /api/nutrition/entries`, `PUT /api/nutrition/water`): denní cíl kcal z dotazníku (věk, výška, váha, pohlaví, cíl) + energie plánovaného tréninku daného dne (MET podle sportu a intenzity). Odhad je orientační (Mifflin–St Jeor, aktivita 1,3). Tabulky `food_log`, `food_water` se vytvoří samy. Trenér vidí průměr za 7 dní v přehledu klientů.
- **Šablony plánů** (`/sablony.html`, API `/api/trainer/templates`, `POST /api/trainer/clients/{id}/apply-template`): uložení týdne klienta nebo startovací sady, vložení do konceptu týdne klienta s rozsahem 50–150 % a volitelným schválením. Tabulka `plan_templates` se vytvoří sama.
