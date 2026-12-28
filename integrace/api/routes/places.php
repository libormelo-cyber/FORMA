<?php
/** @var Router $router */
// Mapa míst: posilovny, atletické dráhy, jóga, bazény (kryté i venkovní), koupání v přírodě, místa pro běh a kolo.
// Data: OpenStreetMap (import skriptem tools/import_osm.php) + doplňují uživatelé (ceny, vstup zdarma, kvalita vody) po schválení správcem.
// Data z Google Maps se do databáze NEUKLÁDAJÍ (podmínky Google to zakazují); u místa je jen odkaz „Otevřít v Mapách Google“.

const PLACE_TYPES = [
    'gym' => 'Posilovna', 'athletics' => 'Atletická dráha / stadion', 'yoga' => 'Jóga', 'studio' => 'Tělocvična / sportovní hala',
    'pool_indoor' => 'Krytý bazén', 'pool_outdoor' => 'Venkovní bazén / koupaliště', 'swim_natural' => 'Koupání v přírodě',
    'run_spot' => 'Místo pro běh', 'bike_spot' => 'Cyklotrasa / místo pro kolo',
];
const WATER_QUALITY = ['excellent' => 'výborná', 'good' => 'dobrá', 'bad' => 'zhoršená / nekoupat se', 'unknown' => 'neznámá'];

function places_tables(): void {
    static $ok = false;
    if ($ok) return;
    db()->exec('CREATE TABLE IF NOT EXISTS places (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, type VARCHAR(20) NOT NULL, name VARCHAR(160) NOT NULL,
        lat DECIMAL(9,6) NOT NULL, lon DECIMAL(9,6) NOT NULL, city VARCHAR(80) NULL, address VARCHAR(200) NULL,
        website VARCHAR(200) NULL, phone VARCHAR(40) NULL, opening VARCHAR(200) NULL,
        source VARCHAR(10) NOT NULL DEFAULT \'osm\', source_id VARCHAR(30) NULL, tags JSON NULL,
        free_entry TINYINT NULL, price_single INT UNSIGNED NULL, price_month INT UNSIGNED NULL, price_note VARCHAR(200) NULL, prices_checked_on DATE NULL,
        water_quality VARCHAR(10) NULL, water_checked_on DATE NULL,
        score DECIMAL(5,2) NOT NULL DEFAULT 0, rating_avg DECIMAL(3,2) NULL, rating_n INT UNSIGNED NOT NULL DEFAULT 0,
        status VARCHAR(10) NOT NULL DEFAULT \'active\', created_by INT UNSIGNED NULL,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY ux_pl_src (source, source_id), KEY ix_pl_geo (status, type, lat, lon), KEY ix_pl_city (city)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    db()->exec('CREATE TABLE IF NOT EXISTS place_reports (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, place_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL,
        free_entry TINYINT NULL, price_single INT UNSIGNED NULL, price_month INT UNSIGNED NULL, price_note VARCHAR(200) NULL, water_quality VARCHAR(10) NULL,
        note VARCHAR(300) NULL, status VARCHAR(10) NOT NULL DEFAULT \'pending\', created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY ix_pr_place (place_id, status), KEY ix_pr_user (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    db()->exec('CREATE TABLE IF NOT EXISTS place_ratings (
        place_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL, stars TINYINT UNSIGNED NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (place_id, user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $ok = true;
}

// Jedna kategorie = jeden dotaz; "typ" jde do places.type, "skóre" určuje pořadí v „Nejlepší místa“
const PLACE_OSM_CATS = [
    ['gym',         '[leisure=fitness_centre]', 0],
    ['gym',         '[amenity=gym]', 0],
    ['gym',         '[sport~"fitness|gym|bodybuilding|crossfit|weightlifting|powerlifting"][leisure!~"pitch|track|stadium|swimming_pool"][name]', 0],
    ['gym',         '[leisure=sports_centre][sport~"fitness|gym|bodybuilding|crossfit|weightlifting|powerlifting"][name]', 0],
    ['gym',         '[shop=sports][sport~"fitness|gym"][name]', 0],
    ['studio',      '[leisure=sports_hall][name]', 0],
    ['studio',      '[leisure=sports_centre][name]', 0],
    ['studio',      '[leisure=dance][name]', 0],
    ['studio',      '[sport~"martial_arts|boxing|judo|karate|taekwondo|climbing|pilates"][name]', 0],
    ['yoga',        '[sport=yoga][name]', 0],
    ['yoga',        '[amenity=yoga][name]', 0],
    ['athletics',   '[leisure=track][sport~"athletics|running"]', 3],
    ['athletics',   '[leisure=stadium][name]', 3],
    ['athletics',   '[leisure=pitch][sport=athletics]', 3],
    ['pool_indoor', '[leisure=swimming_pool][indoor=yes][name]', 0],
    ['pool_indoor', '[leisure=sports_centre][sport=swimming][name]', 0],
    ['pool_indoor', '[leisure=swimming_pool][access!~"private|no"][name][!indoor]', 0],
    ['pool_outdoor','[leisure=swimming_pool][indoor!=yes][access!~"private|no"][name]', 0],
    ['pool_outdoor','[leisure=water_park][name]', 1],
    ['swim_natural','[leisure=swimming_area][name]', 1],
    ['swim_natural','[leisure=bathing_place][name]', 1],
    ['swim_natural','[natural=beach][name]', 0],
    ['swim_natural','[natural=water][swimming=yes][name]', 0],
    ['run_spot',    '[leisure=park][name][wikidata]', 4],
    ['run_spot',    '[leisure=park][name][sport~"running|jogging"]', 3],
    ['run_spot',    '[leisure=fitness_station]', 1],
    ['run_spot',    '[highway=footway][name][sport=running]', 2],
    ['bike_spot',   '[route=bicycle][network~"ncn|rcn"][name]', 3],
    ['bike_spot',   '[leisure=track][sport=cycling]', 2],
    ['bike_spot',   '[leisure=bicycle_track]', 2],
    ['bike_spot',   '[amenity=bicycle_rental][name]', 0],
];

function osm_overpass(string $filter): array {
    $q = '[out:json][timeout:50];area["ISO3166-1"="CZ"]->.cz;(nwr' . $filter . '(area.cz););out center tags 20000;';
    $last = 0;
    // Overpass chce data jako application/x-www-form-urlencoded; když jeden veřejný server nestíhá (504), zkusí se další
    foreach (['https://overpass-api.de/api/interpreter', 'https://overpass.kumi.systems/api/interpreter', 'https://overpass.private.coffee/api/interpreter'] as $url) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query(['data' => $q]),
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded', 'Accept: application/json'], CURLOPT_TIMEOUT => 40, CURLOPT_CONNECTTIMEOUT => 6, CURLOPT_USERAGENT => 'FORMA-import/1.0']);
        $raw = curl_exec($ch); $last = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
        $j = is_string($raw) ? json_decode($raw, true) : null;
        if ($last === 200 && is_array($j) && !isset($j['remark'])) return $j['elements'] ?? [];
    }
    throw new RuntimeException("Overpass HTTP $last");
}

function osm_save(string $type, array $e, int $score): bool {
    $t = $e['tags'] ?? [];
    $lat = $e['lat'] ?? $e['center']['lat'] ?? null; $lon = $e['lon'] ?? $e['center']['lon'] ?? null;
    $name = trim((string) ($t['name'] ?? ''));
    if ($name === '') {   // dráhy a venkovní stanoviště bývají v mapě bez jména: dá se jim obecný název
        $name = ['fitness_centre' => 'Posilovna', 'track' => 'Atletická / běžecká dráha', 'pitch' => 'Atletické hřiště', 'fitness_station' => 'Venkovní posilovna', 'bicycle_track' => 'Cyklistická dráha'][$t['leisure'] ?? ''] ?? '';
        if ($name === '' && ($t['amenity'] ?? '') === 'gym') $name = 'Posilovna';
        $where = trim(($t['addr:street'] ?? '') . ' ' . ($t['addr:housenumber'] ?? $t['addr:conscriptionnumber'] ?? '')) ?: ($t['addr:city'] ?? '');
        if ($name !== '' && $where !== '') $name .= ' – ' . $where;
    }
    if ($lat === null || $lon === null || $name === '') return false;
    $addr = trim(($t['addr:street'] ?? '') . ' ' . ($t['addr:housenumber'] ?? $t['addr:conscriptionnumber'] ?? ''));
    $free = null;
    if (isset($t['fee'])) $free = $t['fee'] === 'no' ? 1 : ($t['fee'] === 'yes' ? 0 : null);
    $tags = array_intersect_key($t, array_flip(['sport', 'leisure', 'opening_hours', 'access', 'fee', 'network', 'ref', 'operator', 'wikidata', 'surface', 'lit']));
    $sid = ($e['type'] ?? 'n')[0] . ($e['id'] ?? 0);
    q("INSERT INTO places (type, name, lat, lon, city, address, website, phone, opening, source, source_id, tags, free_entry, score)
       VALUES (?,?,?,?,?,?,?,?,?, 'osm', ?, ?, ?, ?)
       ON DUPLICATE KEY UPDATE name = VALUES(name), lat = VALUES(lat), lon = VALUES(lon), city = COALESCE(VALUES(city), city), address = COALESCE(VALUES(address), address),
         website = COALESCE(VALUES(website), website), phone = COALESCE(VALUES(phone), phone), opening = COALESCE(VALUES(opening), opening), tags = VALUES(tags),
         free_entry = COALESCE(free_entry, VALUES(free_entry)), score = GREATEST(score, VALUES(score))",
        [$type, mb_substr($name, 0, 160), round((float) $lat, 6), round((float) $lon, 6),
         mb_substr((string) ($t['addr:city'] ?? $t['addr:place'] ?? ''), 0, 80) ?: null, mb_substr($addr, 0, 200) ?: null,
         mb_substr((string) ($t['website'] ?? $t['contact:website'] ?? ''), 0, 200) ?: null, mb_substr((string) ($t['phone'] ?? $t['contact:phone'] ?? ''), 0, 40) ?: null,
         mb_substr((string) ($t['opening_hours'] ?? ''), 0, 200) ?: null, $sid, json_encode($tags, JSON_UNESCAPED_UNICODE), $free, $score]);
    return true;
}


function place_public(array $p): array {
    return ['id' => (int) $p['id'], 'type' => $p['type'], 'type_label' => PLACE_TYPES[$p['type']] ?? $p['type'], 'name' => $p['name'],
        'lat' => (float) $p['lat'], 'lon' => (float) $p['lon'], 'city' => $p['city'], 'address' => $p['address'], 'website' => $p['website'], 'phone' => $p['phone'], 'opening' => $p['opening'],
        'free_entry' => $p['free_entry'] === null ? null : (bool) $p['free_entry'], 'price_single' => $p['price_single'] === null ? null : (int) $p['price_single'],
        'price_month' => $p['price_month'] === null ? null : (int) $p['price_month'], 'price_note' => $p['price_note'], 'prices_checked_on' => $p['prices_checked_on'],
        'water_quality' => $p['water_quality'], 'water_quality_label' => WATER_QUALITY[$p['water_quality'] ?? ''] ?? null, 'water_checked_on' => $p['water_checked_on'],
        'rating' => $p['rating_avg'] === null ? null : (float) $p['rating_avg'], 'rating_n' => (int) $p['rating_n'], 'score' => (float) $p['score'],
        'google_url' => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($p['name'] . ' ' . ($p['city'] ?? ''))];
}

function place_types_param(): array {
    $t = array_filter(explode(',', (string) ($_GET['type'] ?? '')), fn ($x) => isset(PLACE_TYPES[$x]));
    return array_values($t);
}

// Mapa: místa v obdélníku (bbox = jih,západ,sever,východ) nebo podle města / jména
$router->get('/places', function () {
    auth();
    places_tables();
    $where = ["status = 'active'"]; $par = [];
    if ($types = place_types_param()) { $where[] = 'type IN (' . implode(',', array_fill(0, count($types), '?')) . ')'; array_push($par, ...$types); }
    if (preg_match('/^(-?[\d.]+),(-?[\d.]+),(-?[\d.]+),(-?[\d.]+)$/', (string) ($_GET['bbox'] ?? ''), $m)) {
        $where[] = 'lat BETWEEN ? AND ? AND lon BETWEEN ? AND ?'; array_push($par, (float) $m[1], (float) $m[3], (float) $m[2], (float) $m[4]);
    }
    if (($qs = trim((string) ($_GET['q'] ?? ''))) !== '') { $where[] = '(name LIKE ? OR city LIKE ?)'; $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $qs) . '%'; array_push($par, $like, $like); }
    if (!empty($_GET['free'])) $where[] = 'free_entry = 1';
    $limit = max(1, min(500, (int) ($_GET['limit'] ?? 300)));
    return ['places' => array_map('place_public', all('SELECT * FROM places WHERE ' . implode(' AND ', $where) . " ORDER BY score DESC, rating_avg DESC LIMIT $limit", $par)), 'types' => PLACE_TYPES];
});

// „Nejlepší místa v okolí“: pořadí podle skóre (významnost + hodnocení uživatelů) a vzdálenosti
$router->get('/places/best', function () {
    auth();
    places_tables();
    $lat = (float) ($_GET['lat'] ?? 0); $lon = (float) ($_GET['lon'] ?? 0);
    if (!$lat || !$lon) fail(422, 'Chybí poloha');
    $what = ['run' => ['run_spot', 'athletics'], 'bike' => ['bike_spot'], 'swim' => ['pool_indoor', 'pool_outdoor', 'swim_natural'], 'gym' => ['gym', 'studio', 'yoga']][(string) ($_GET['for'] ?? 'run')] ?? fail(422, 'Neznámý druh');
    $radius = max(1, min(100, (float) ($_GET['km'] ?? 15)));
    $dist = '6371 * 2 * ASIN(SQRT(POW(SIN(RADIANS(lat - ?) / 2), 2) + COS(RADIANS(?)) * COS(RADIANS(lat)) * POW(SIN(RADIANS(lon - ?) / 2), 2)))';
    $rows = all("SELECT *, $dist AS km FROM places WHERE status = 'active' AND type IN (" . implode(',', array_fill(0, count($what), '?')) . ")
                  AND lat BETWEEN ? AND ? AND lon BETWEEN ? AND ? HAVING km <= ? ORDER BY (score + COALESCE(rating_avg, 3) - km / 5) DESC LIMIT 20",
        array_merge([$lat, $lat, $lon], $what, [$lat - $radius / 111, $lat + $radius / 111, $lon - $radius / (111 * max(0.2, cos(deg2rad($lat)))), $lon + $radius / (111 * max(0.2, cos(deg2rad($lat))))], [$radius]));
    return ['places' => array_map(fn ($r) => place_public($r) + ['km' => round((float) $r['km'], 1)], $rows)];
});

// Klíč k mapovým podkladům (Mapy.cz) pro stránku s mapou; klíč se v Mapy.cz omezuje na doménu aplikace
$router->get('/places/config', function () {
    $u = auth();
    places_tables();
    return ['mapy_key' => (string) (setting('mapy_api_key') ?: (CONFIG['mapy_api_key'] ?? '')), 'types' => PLACE_TYPES, 'water_quality' => WATER_QUALITY,
        'total' => (int) one("SELECT COUNT(*) n FROM places WHERE status = 'active'")['n'], 'is_admin' => is_admin($u)];
});

$router->get('/places/{id}', function ($p) {
    auth();
    places_tables();
    $r = one("SELECT * FROM places WHERE id = ? AND status = 'active'", [$p['id']]) ?? fail(404, 'Místo nenalezeno');
    return place_public($r);
});

// Uživatel doplní ceny / vstup zdarma / kvalitu vody. Změna se projeví po schválení správcem.
$router->post('/places/{id}/report', function ($p) {
    $u = auth();
    places_tables();
    rate_limit('place-report:' . $u['id'], 20, 86400);
    $pl = one("SELECT id, type FROM places WHERE id = ? AND status = 'active'", [$p['id']]) ?? fail(404, 'Místo nenalezeno');
    $num = function (string $k, int $max) { $v = input($k); if ($v === null || $v === '') return null; if (!is_numeric($v) || $v < 0 || $v > $max) fail(422, 'Neplatná cena', ['field' => $k]); return (int) round((float) $v); };
    $free = input('free_entry') === null || input('free_entry') === '' ? null : (input('free_entry') ? 1 : 0);
    $wq = input('water_quality');
    if ($wq !== null && $wq !== '' && !isset(WATER_QUALITY[$wq])) fail(422, 'Neplatná kvalita vody', ['field' => 'water_quality']);
    if (in_array($wq, ['excellent', 'good', 'bad'], true) && !in_array($pl['type'], ['swim_natural', 'pool_outdoor', 'pool_indoor'], true)) fail(422, 'Kvalitu vody jde zadat jen u bazénů a koupání');
    $d = ['free_entry' => $free, 'price_single' => $num('price_single', 5000), 'price_month' => $num('price_month', 20000), 'price_note' => mb_substr(trim((string) input('price_note', '')), 0, 200) ?: null, 'water_quality' => $wq ?: null];
    if (count(array_filter($d, fn ($v) => $v !== null)) === 0) fail(422, 'Vyplň aspoň jednu informaci');
    q('INSERT INTO place_reports (place_id, user_id, free_entry, price_single, price_month, price_note, water_quality, note) VALUES (?,?,?,?,?,?,?,?)',
        [$pl['id'], $u['id'], $d['free_entry'], $d['price_single'], $d['price_month'], $d['price_note'], $d['water_quality'], mb_substr(trim((string) input('note', '')), 0, 300) ?: null]);
    admin_notify('Nová informace k místu na mapě', 'Čeká na schválení: ' . (one('SELECT name FROM places WHERE id = ?', [$pl['id']])['name'] ?? '') . '. Najdeš ji v administraci (místa na mapě).');
    return ['ok' => true, 'message' => 'Díky! Po kontrole se údaj zobrazí všem.'];
});

$router->post('/places/{id}/rating', function ($p) {
    $u = auth();
    places_tables();
    $stars = (int) input('stars');
    if ($stars < 1 || $stars > 5) fail(422, 'Hodnocení je 1 až 5 hvězdiček');
    one("SELECT id FROM places WHERE id = ? AND status = 'active'", [$p['id']]) ?? fail(404, 'Místo nenalezeno');
    q('INSERT INTO place_ratings (place_id, user_id, stars) VALUES (?,?,?) ON DUPLICATE KEY UPDATE stars = VALUES(stars)', [$p['id'], $u['id'], $stars]);
    q('UPDATE places SET rating_avg = (SELECT AVG(stars) FROM place_ratings WHERE place_id = ?), rating_n = (SELECT COUNT(*) FROM place_ratings WHERE place_id = ?) WHERE id = ?', [$p['id'], $p['id'], $p['id']]);
    return place_public(one('SELECT * FROM places WHERE id = ?', [$p['id']]));
});

// Návrh nového místa (např. oblíbené místo na běhání) – zobrazí se po schválení
$router->post('/places', function () {
    $u = auth();
    places_tables();
    rate_limit('place-new:' . $u['id'], 10, 86400);
    $d = require_fields(['type', 'name', 'lat', 'lon']);
    if (!isset(PLACE_TYPES[$d['type']])) fail(422, 'Neznámý druh místa', ['field' => 'type']);
    $lat = (float) $d['lat']; $lon = (float) $d['lon'];
    if ($lat < 48.5 || $lat > 51.1 || $lon < 12.0 || $lon > 18.9) fail(422, 'Místo musí být v České republice', ['field' => 'lat']);
    q("INSERT INTO places (type, name, lat, lon, city, website, source, status, created_by) VALUES (?,?,?,?,?,?, 'user', 'pending', ?)",
        [$d['type'], mb_substr($d['name'], 0, 160), $lat, $lon, mb_substr(trim((string) input('city', '')), 0, 80) ?: null, mb_substr(trim((string) input('website', '')), 0, 200) ?: null, $u['id']]);
    admin_notify('Nové místo na mapě ke schválení', $d['name'] . ' (' . PLACE_TYPES[$d['type']] . ')');
    return ['ok' => true, 'message' => 'Díky! Místo se objeví po kontrole.'];
});

// ---------------------------------------------------------------- správce
$router->get('/admin/places/pending', function () {
    auth('admin');
    places_tables();
    return ['places' => all("SELECT * FROM places WHERE status = 'pending' ORDER BY id DESC LIMIT 100"),
        'reports' => all("SELECT r.*, p.name AS place_name, p.type, u.name AS user_name FROM place_reports r JOIN places p ON p.id = r.place_id JOIN users u ON u.id = r.user_id WHERE r.status = 'pending' ORDER BY r.id DESC LIMIT 100")];
});
$router->post('/admin/places/{id}/approve', function ($p) {
    auth('admin');
    places_tables();
    q("UPDATE places SET status = 'active' WHERE id = ? AND status = 'pending'", [$p['id']]);
    return ['ok' => true];
});
$router->post('/admin/places/reports/{id}/{action}', function ($p) {
    auth('admin');
    places_tables();
    $r = one("SELECT * FROM place_reports WHERE id = ? AND status = 'pending'", [$p['id']]) ?? fail(404, 'Hlášení nenalezeno');
    if ($p['action'] === 'approve') {
        $sets = []; $par = [];
        foreach (['free_entry', 'price_single', 'price_month', 'price_note'] as $f) if ($r[$f] !== null) { $sets[] = "$f = ?"; $par[] = $r[$f]; }
        if ($r['free_entry'] !== null || $r['price_single'] !== null || $r['price_month'] !== null) $sets[] = 'prices_checked_on = CURDATE()';
        if ($r['water_quality'] !== null) { $sets[] = 'water_quality = ?'; $par[] = $r['water_quality']; $sets[] = 'water_checked_on = CURDATE()'; }
        if ($sets) q('UPDATE places SET ' . implode(', ', $sets) . ' WHERE id = ?', array_merge($par, [$r['place_id']]));
        q("UPDATE place_reports SET status = 'approved' WHERE id = ?", [$r['id']]);
    } elseif ($p['action'] === 'reject') q("UPDATE place_reports SET status = 'rejected' WHERE id = ?", [$r['id']]);
    else fail(404, 'Nenalezeno');
    return ['ok' => true];
});
// Správce upraví místo přímo (ceny z webu provozovatele, oprava polohy, skrytí)
$router->patch('/admin/places/{id}', function ($p) {
    auth('admin');
    places_tables();
    $allowed = ['name' => 160, 'city' => 80, 'address' => 200, 'website' => 200, 'phone' => 40, 'opening' => 200, 'price_note' => 200];
    $sets = []; $par = [];
    foreach ($allowed as $k => $max) if (array_key_exists($k, body())) { $sets[] = "$k = ?"; $par[] = mb_substr(trim((string) input($k)), 0, $max) ?: null; }
    foreach (['price_single' => 5000, 'price_month' => 20000] as $k => $max) if (array_key_exists($k, body())) { $v = input($k); if ($v !== null && (!is_numeric($v) || $v < 0 || $v > $max)) fail(422, 'Neplatná cena'); $sets[] = "$k = ?"; $par[] = $v === null || $v === '' ? null : (int) $v; $sets[] = 'prices_checked_on = CURDATE()'; }
    if (array_key_exists('free_entry', body())) { $sets[] = 'free_entry = ?'; $par[] = input('free_entry') === null ? null : (input('free_entry') ? 1 : 0); }
    if (array_key_exists('water_quality', body())) { $wq = input('water_quality'); if ($wq !== null && !isset(WATER_QUALITY[$wq])) fail(422, 'Neplatná kvalita vody'); $sets[] = 'water_quality = ?'; $par[] = $wq; $sets[] = 'water_checked_on = CURDATE()'; }
    if (array_key_exists('status', body())) { if (!in_array(input('status'), ['active', 'hidden'], true)) fail(422, 'Neplatný stav'); $sets[] = 'status = ?'; $par[] = input('status'); }
    if (array_key_exists('score', body())) { $sets[] = 'score = ?'; $par[] = max(0, min(20, (float) input('score'))); }
    if (!$sets) fail(422, 'Není co měnit');
    q('UPDATE places SET ' . implode(', ', $sets) . ' WHERE id = ?', array_merge($par, [$p['id']]));
    return place_public(one('SELECT * FROM places WHERE id = ?', [$p['id']]) ?? fail(404, 'Místo nenalezeno'));
});

// Správce načte místa z OpenStreetMap přímo v aplikaci. Jeden krok = jedna kategorie (volá se postupně step 0, 1, 2 …).
$router->post('/admin/places/import', function () {
    auth('admin');
    places_tables();
    @set_time_limit(180);
    $step = (int) input('step', 0); $total = count(PLACE_OSM_CATS);
    if ($step < 0 || $step >= $total) fail(422, 'Neplatný krok');
    [$type, $filter, $score] = PLACE_OSM_CATS[$step];
    try { $els = osm_overpass($filter); } catch (Throwable $e) { fail(502, 'OpenStreetMap teď neodpovídá (' . $e->getMessage() . '). Zkus to za chvíli.'); }
    $n = 0; foreach ($els as $e) if (osm_save($type, $e, (int) $score)) $n++;
    return ['step' => $step, 'total' => $total, 'saved' => $n, 'label' => PLACE_TYPES[$type], 'done' => $step + 1 >= $total,
        'places' => (int) one("SELECT COUNT(*) n FROM places WHERE status = 'active'")['n']];
});
