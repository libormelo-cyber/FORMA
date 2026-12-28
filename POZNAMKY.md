# FORMA – poznámky k aktualizaci (sběr)

Stav: sbíráme, nic se zatím nevydává.

## A. Texty a sdělení (web i app)
1. Napsat na web, že jde o **živé trenéry**, ne AI boty, které hodnotí. [P1, text]
2. Zdůraznit: **AI se může mýlit, rozhoduje živý trenér.** (landing, plán, asistent, report) [P1, text]

## B. Sporty a technika
3. Víc komplexnosti u sportů – je jich 7, má to být vidět (hloubka, úrovně, specifika sportu, ukázka na landingu). [P2, frontend + obsah]
4. **Analýza techniky z videa** u všech sportů, pod dohledem trenéra. [P2, backend + frontend, velká]
   - upload videa, fronta u trenéra, komentář/označení v čase, odpověď klientovi
   - AI jen jako předběžná pomoc, schvaluje trenér

## C. Propojení a data
5. **Garmin Connect**: návod, jak si klient vytvoří vlastní API přístup a zadá ho do FORMY; data pak využít v aplikaci. [P2, backend + frontend + návod]
   - nutno ověřit, co Garmin oficiálně dovoluje (Garmin Health API vyžaduje schválení partnera, "vlastní API" pro jednotlivce nemusí existovat)
6. Plán z vloženého textu (trenér/klient vloží text → plán). [P3, "uvidíme"]

## D. Motivace
7. **Výzvy s odznaky.** [P2, backend + frontend]

## E. Vzhled a platforma
8. **Kompletně přepsat vzhled na světlý režim.** [P2, frontend]
9. **Nativní aplikace** – začít řešit (rozhodnutí: PWA wrapper vs. nativní, App Store/Google Play, push, Apple Health). [P3, strategie]

## F. Doplnění (2. dávka)
10. **Automatický přenos z hodinek**: po tréninku hodinky samy pošlou data do FORMY (stejný princip jako Strava). [P1, backend] – viz bod 5, řešení přes Garmin partnerské API (schválení) nebo přes Strava API jako prostředníka.
11. **Karta klienta + zdravotní omezení**: dotazník a soubor klienta; událost typu zlomená noha musí trenér vidět; důležité poznámky a omezení u klienta; **generátor plánu a návrhy cviků s omezeními počítají** (nedávat cviky, které klient nezvládne). [P1, backend + frontend]
12. **Přehlednější reporty**: zhodnocení týdne přehlednější, v sekci Trenér na proklik. [P2, frontend]
13. **Garmin jako Strava**: klient dokončí aktivitu na Garminu, Strava ji převezme sama; FORMA to chce stejně. [= bod 5/10]
14. **Analýza aplikace Strava** a výběr nejdůležitějších prvků (viz odpověď v chatu). [hotovo, shrnutí níže]

### Garmin / Strava – zjištění
- Strava synchronizaci s Garminem nedělá přes veřejné API: je to partnerské propojení účtů (Garmin Connect → Strava, klient jen povolí oprávnění "Activities").
- Garmin Connect Developer Program je jen pro firmy, nutné schválení, nové žádosti jsou podle fór pozastavené (ověřit u Garminu).
- Alternativa: napojit se na Stravu (veřejné OAuth API, klient se přihlásí jedním klikem, data chodí přes webhook). Klient má Garmin → Strava → FORMA.

## G. Integrace (3. dávka)
15. **FORMA jako jedno místo pro všechny nejpoužívanější aplikace**: Strava, Kalorické tabulky, Apple Zdraví + další dle návrhu. [P1, velká] Rozpracováno v `INTEGRACE.md` (datový model, fáze, rozhodnutí).

## H. Stav po získání zdrojového kódu backendu (verze 0.38.0)
- Zdroj backendu (PHP) a zkompilovaný frontend dodán jako app.zip. **Nikdy ho necommitovat** (obsahuje `api/config.php` s přístupy k DB).
- Hotovo v `integrace/`: napojení Stravy (backend, stránka Propojení, patche smazání účtu / export / zabezpečení `aktualizace.php`). Postup v `integrace/README.md`.
- V 0.38 už je opraveno z mých dřívějších nálezů: omezení pokusů (rate limit), odhlášení ostatních zařízení po změně hesla, úplné smazání dat (erase_user_data).
- Světlý režim: `theme.css` už obsahuje motiv „Ranní světlo“ – bod 8 je nutné řešit nad ním, ne od nuly.
- `aktualizace.php` byl veřejný bez ochrany → patch s tajným klíčem připraven.

## I. 4. dávka (zrušení tréninku, výsledky, návody, mapa)
Hotovo v `integrace/` (backend + samostatné stránky), viz `integrace/README.md`:
- zrušení tréninku s důvodem (API + patch), výsledky a osobní rekordy (`vysledky.html`), návody k propojení hodinek (`propojeni.html`), mapa míst (posilovny, atletika, jóga, bazény, koupání, běh/kolo; ceny a kvalita vody od uživatelů po schválení; import z OSM).
Zbývá a vyžaduje zdrojový kód frontendu (React): tlačítko Zrušit/Přesunout v plánu a přehlednější týdenní trénink, odkazy na nové stránky v menu, generátor plánu s ohledem na zdravotní omezení (je ve frontendu, `planEngine.js`), světlý režim, analýza videa, odznaky (výzvy už v backendu jsou), nativní aplikace.

## J. Kredity (5. dávka)
16. **Nákup kreditů** použitelných v celé aplikaci (klientská i trenérská sekce). Příklad: klient s nejlevnějším balíčkem dokoupí jen jídelníček za kredity. Kredity se dají využít i v trenérské sekci. [P1, backend + platby + frontend, právní/daňové ověření]
   Návrh: kreditová účetní kniha (připsání/čerpání/expirace), katalog služeb s cenou v kreditech (jídelníček, konzultace, analýza techniky z videa, úprava plánu…), trenér dostane za provedenou službu podíl; nákup přes platební bránu (až bude), do té doby ruční připsání správcem v pilotu.
   Otevřené: hodnota kreditu, expirace, vratky, podíl trenéra, DPH (jednoúčelový vs. víceúčelový poukaz) – ověřit s účetní.

## K. Vydání 0.39.0 (aktualizace.zip)
Sestavuje `integrace/tools/build_update.sh <app> <verze> <zip>` z aktuální aplikace + složky `integrace/`. Obsahuje: Strava, výsledky a rekordy, návody, mapa míst, zrušení tréninku (API + stránka Týden), kredity (1 kr = 1 Kč, platnost 12 měsíců, propadají při smazání účtu), plovoucí menu „⋯“ s odkazy, patch zabezpečení aktualizace.php (klíč `update_key` volitelný). Rozhodnutí: podíl trenéra výchozí 70 % (nastavitelné), ceny služeb výchozí (nastavitelné).

## L. Vydání 0.39.0, 2. verze
Zapojeno přímo do aplikace (úprava zkompilovaného balíku): položky v Profilu, Strava v Měření a hodinky, zrušení tréninku v plánu, pouze světlý vzhled, okno „Co je nového“ po aktualizaci. Postup a omezení v `integrace/README.md`.
