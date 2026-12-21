<?php
declare(strict_types=1);

const ROLES = [
    'admin'    => ['Správce webu', 'Může všechno: produkty, poptávky, aktuality, nastavení webu i uživatele.'],
    'produkty' => ['Správce produktů (shop)', 'Přidává a upravuje produkty, obrázky, značky a kategorie. Nic jiného nevidí.'],
    'obchod'   => ['Obchodník (poptávky)', 'Vidí a vyřizuje poptávky od zákazníků. Na webu nic nemění.'],
    'redaktor' => ['Redaktor (aktuality)', 'Píše aktuality a nahrává PDF katalogy ke stažení.'],
];

/** Které role smějí kterou stránku administrace. '*' = každý přihlášený. */
const PAGE_ROLES = [
    'dashboard' => ['*'], 'account' => ['*'], 'help' => ['*'], 'export' => ['*'],
    'inquiries' => ['admin', 'obchod'], 'inquiry' => ['admin', 'obchod'],
    'products' => ['admin', 'produkty'], 'product' => ['admin', 'produkty'], 'import' => ['admin', 'produkty'],
    'categories' => ['admin', 'produkty'], 'series_edit' => ['admin', 'produkty'], 'cat_edit' => ['admin', 'produkty'],
    'news' => ['admin', 'redaktor'], 'news_edit' => ['admin', 'redaktor'], 'downloads' => ['admin', 'redaktor'],
    'settings' => ['admin'], 'users' => ['admin'],
];

function can(string $page, string $role): bool
{
    $allowed = PAGE_ROLES[$page] ?? [];
    return isset(ROLES[$role]) && (in_array('*', $allowed, true) || in_array($role, $allowed, true));
}

/** Doplní sloupec role do starší databáze (stávající uživatelé zůstanou správci). */
function ensure_role_column(): void
{
    try {
        db()->query('SELECT role FROM users LIMIT 1');
    } catch (PDOException $e) {
        db()->exec("ALTER TABLE users ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'admin'");
    }
}
