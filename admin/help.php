<?php
declare(strict_types=1);

/** Nápověda ke každé stránce: [nadpis, [kroky]] */
const HELP = [
    'dashboard' => ['jak se tu vyznat', ['Vlevo je menu, na této stránce zkratky k nejčastějším úkolům.', 'Každá stránka má nahoře vlastní návod.', 'Před smazáním se systém vždy zeptá.']],
    'inquiries' => ['Poptávky od zákazníků', ['Nová poptávka je zvýrazněná tučně.', 'Klikněte na jméno zákazníka a uvidíte, co poptává.', 'Po vyřízení poptávku označte jako „Vyřízená“, ať v tom máte pořádek.']],
    'inquiry' => ['Jak poptávku vyřídit', ['1. Klikněte na „Začít vyřizovat“.', '2. Odpovězte zákazníkovi tlačítkem „Napsat e-mail“ nebo mu zavolejte.', '3. Do poznámky si zapište, na čem jste se domluvili.', '4. Nakonec klikněte na „Vyřízeno“.']],
    'products' => ['Seznam produktů', ['Vlevo vyberte značku a kategorii, nebo pište do políčka a seznam se hned zúží.', 'Přepínačem „Na webu“ produkt schováte nebo zobrazíte. Uloží se to samo.', '„Upravit“ otevře produkt. „Kopie“ vytvoří stejný produkt, u kterého jen změníte to, co se liší.']],
    'product' => ['Jak přidat nebo upravit produkt', ['1. Vyplňte název a vyberte kategorii (povinné).', '2. Nahrajte fotku, ideálně na bílém pozadí.', '3. Vyplňte parametry, které znáte. Prázdná pole se na webu neukážou.', '4. Vpravo klikněte na „Uložit produkt“. Vedle fotky vidíte náhled.']],
    'import' => ['Hromadná úprava v Excelu', ['Vhodné, když měníte hodně produktů najednou.', '1. Stáhněte si seznam produktů. 2. Upravte ho v Excelu. 3. Uložte jako CSV a nahrajte zpět.', 'Pro jeden nebo dva produkty je jednodušší upravit je přímo v seznamu.']],
    'categories' => ['Značky a kategorie', ['Značka (např. Cliro) obsahuje kategorie (např. Průmyslové role) a v nich jsou produkty.', 'Smazat jde jen prázdnou značku nebo kategorii.']],
    'series_edit' => ['Značka', ['Stačí vyplnit název. Ostatní je volitelné.']],
    'cat_edit' => ['Kategorie', ['Vyberte, ke které značce kategorie patří, a napište název.', 'Popis se zobrazí na webu nad produkty.']],
    'news' => ['Aktuality', ['Krátké zprávy na úvodní stránce: novinky, otevírací doba, akce.']],
    'news_edit' => ['Jak napsat aktualitu', ['1. Napište titulek. 2. Napište krátký úvod a text. 3. Uložte.', 'Když nastavíte datum v budoucnu, aktualita se zveřejní sama až v ten den.']],
    'downloads' => ['Katalogy ke stažení', ['PDF, která si zákazník může na webu stáhnout.', 'Nový katalog: napište název, vyberte PDF soubor a klikněte na „Nahrát“.', 'Starý katalog potom odeberte.']],
    'settings' => ['Texty a kontakty na webu', ['Co tady přepíšete, to se hned změní na webu.', 'Nezapomeňte dole kliknout na „Uložit nastavení“.']],
    'users' => ['Kdo se může přihlásit', ['Každý člověk má mít vlastní účet, nesdílejte hesla.', 'Role určuje, co uvidí. Kdo má na starosti jen produkty, dostane roli „Správce produktů“.', 'Když někdo odejde z firmy, jeho účet smažte.']],
    'account' => ['Můj účet', ['Tady si změníte heslo. Doporučujeme to udělat po prvním přihlášení.']],
    'help' => ['Nápověda', ['Přehled nejčastějších úkolů krok za krokem.']],
];

function help_box(string $page): string
{
    if (!isset(HELP[$page])) {
        return '';
    }
    [$title, $steps] = HELP[$page];
    $h = '<details class="help" data-help="' . e($page) . '"><summary>Návod: ' . e($title) . '</summary><ul>';
    foreach ($steps as $s) {
        $h .= '<li>' . e($s) . '</li>';
    }
    return $h . '</ul></details>';
}
