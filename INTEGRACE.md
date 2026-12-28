# FORMA – integrace (návrh, ke schválení)

Cíl: klient má na jednom místě tréninky, zdraví, jídlo a data z hodinek; trenér je vidí spolu.

## Jednotný datový model (backend)
- `integration_accounts` – user_id, provider, tokeny (šifrované), stav, poslední sync, povolená oprávnění.
- `activities` – user_id, zdroj, externí id (unikátní, kvůli duplicitám), typ, start, doba, vzdálenost, převýšení, tep prům./max, kalorie, surový soubor (FIT/GPX).
- `health_metrics` – user_id, zdroj, typ (kroky, spánek, klidový tep, HRV, váha, tuk, tlak), hodnota, čas.
- `nutrition_days` – user_id, zdroj, den, kcal, bílkoviny, sacharidy, tuky, voda.
- Pravidla: deduplikace (stejná aktivita přijde ze Stravy i z Garminu), priorita zdrojů, souhlas per zdroj (zdravotní údaje!), tlačítko Odpojit + smazat data.
- Párování aktivity s plánovaným tréninkem (splněno / jinak) → trenér to vidí v týdenním zhodnocení.

## Fáze
**Fáze 1 – bez nativní aplikace (jde hned)**
1. **Strava** – OAuth + webhook. Pokrývá Garmin, Coros, Polar, Suunto, Apple Watch (přes Stravu).
2. **Import souborů FIT/GPX/TCX** – záloha pro cokoli.
3. **Polar AccessLink, Withings (váha, tlak)** – otevřená API, registrace zdarma.
4. **Kalorické tabulky** – veřejné API jsem nenašel/neznám; nejdřív oslovit provozovatele (partnerství/API), do té doby import exportu (CSV) nebo ruční zápis kcal a makra ve FORMĚ.
5. **Apple Zdraví – dočasně** přes iOS Zkratky / aplikaci typu Health Auto Export, která posílá data na webhook FORMY (osobní token klienta). Pro pokročilé, ne pro masy.

**Fáze 2 – nativní aplikace (bod 9)**
6. **Apple Zdraví (HealthKit)** a **Health Connect (Android)** – čtou se jen z nativní aplikace, z webu/PWA ne. Tím se nativní aplikace stává nutnou, ne jen hezkou.
7. **Garmin Connect Developer Program** – žádost o přístup (firmy, schvalování, momentálně prý pozastaveno).

**Fáze 3 – volitelně**
8. Agregátor (Terra, Junction/Vital, Rook): jedno napojení za měsíční poplatek místo mnoha vlastních, včetně mobilního SDK pro Apple Zdraví. Rozhodnout podle ceny a GDPR (zpracovatel dat!).
9. Whoop, Oura, Fitbit/Google (Fitbit API se mění, ověřit).

## Co stojí za rozhodnutí
- Vlastní napojení vs. agregátor.
- Kdo může co vidět: klient povolí trenérovi jen vybrané metriky.
- Zdravotní data = zvláštní kategorie GDPR: zpracovatelé v zásadách, výslovný souhlas per zdroj, DPIA.
- Strava API: ověřit aktuální podmínky (limit uživatelů před schválením, zákaz některých použití dat vč. AI).
