# Propojení se Stravou – nasazení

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

## Postup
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
