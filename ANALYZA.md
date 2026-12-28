# FORMA – analýza konkurence a plán „být lepší než ostatní“

Zdroje: srovnání Trainerize / TrueCoach / Everfit (G2, Capterra, blogy výrobců), studie o udržení uživatelů fitness aplikací. Web Swag Lift se nepodařilo načíst (doména není v povolených sítích relace), proto není v analýze. Doplnit: screenshoty nebo povolit doménu.

## Co dělají nejlepší (a co lidé oceňují)
| Oblast | Trainerize | TrueCoach | Everfit | Strava / Hevy |
|---|---|---|---|---|
| Trenérský panel, šablony, knihovna cviků | ano | ano | **nejlepší (velká knihovna, snadné)** | – |
| Sledování pokroku, grafy, reporty | **hlavní síla** | týdenní reporty, dodržování | grafy, reporty | grafy, rekordy |
| Výživa | vlastní modul | přes MyFitnessPal | slabá (častá stížnost) | – |
| Zprávy, plánování, platby | vše v jednom | ano | ano | – |
| Komunita, výzvy, odznaky | ano | málo | ano | **jádro udržení uživatelů** |
| Hodinky / integrace | ano | částečně | ano | Strava je sama integrace |

## Co rozhoduje o udržení uživatelů
- Viditelný pokrok (grafy, rekordy, série dní) – nejspolehlivější způsob.
- Výzvy, odznaky, žebříčky – ale dobrovolné, ne vynucené (tlak škodí).
- Po 30 dnech aktivní jen asi 8 % uživatelů → důležité jsou připomínky a týdenní shrnutí.
- Nejčastější stížnosti: slabá výživa, složité ovládání, chybějící funkce.

## Kde může být FORMA lepší (naše výhody)
1. **Živí trenéři + AI, ne jen jedno z toho** – plán od trenéra, AI jako pomocník.
2. **Zdravotní omezení klienta přímo v plánu** (poznámka z notes) – konkurence to řeší slabě.
3. **Česky, s českou mapou míst, kredity a trenérským podílem.**
4. **Integrace v jednom** (Strava, Garmin přes Stravu, později Apple Zdraví).
5. **Srozumitelné reporty pro klienta i trenéra.**

## Plán (od nejdůležitějšího)
1. **Reporty a pokrok** – týdenní / měsíční report klienta (objem, dodržení plánu, rekordy, spánek, váha), PDF/odkaz ke sdílení; trenérský přehled „kdo vypadl / komu se nedaří“.
2. **Série, odznaky, výzvy** (dobrovolné), týdenní shrnutí v oznámení.
3. **Výživa** – jednoduchý deník + cíle (slabé místo konkurence).
4. **Trenérský panel** – šablony plánů, knihovna cviků s videi, hromadné přiřazení.
5. **Marketingový web** (landing, ceník, pro trenéry / pro klienty) – nový, samostatný, lze dělat hned.
6. **Nativní obal** (Apple Zdraví, push) – až po rozhodnutí o platbách.

## Omezení
Přepsat celou aplikaci nejde bez zdrojového kódu Reactu (máme jen přeložený balík). Nové části stavíme jako samostatné moduly a „záplaty“ (jako mapa a propojení). Pro hlubší přepracování je potřeba složka `D:\WEBOVKY\Melovi.cz\APP - FORMA`.
