<?php
declare(strict_types=1);
// Import míst z OpenStreetMap (Overpass API) do tabulky places.
// Spuštění (z kořene webu, příkazový řádek):
//   php tools/import_osm.php                  – stáhne data pro celou ČR a uloží je
//   php tools/import_osm.php --file=data.json – načte dříve stažený výstup Overpass (kdy hosting nemá přístup ven)
//   php tools/import_osm.php --dump=data.json – jen stáhne a uloží do souboru (např. na vlastním počítači)
// Data jsou © přispěvatelé OpenStreetMap (licence ODbL) – v mapě je uvedený zdroj. Spouštět nanejvýš jednou za pár týdnů.
// Ceny, vstup zdarma a kvalitu vody OSM nemá spolehlivě: ty doplňují uživatelé a správce (viz places.php).

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$opt = getopt('', ['file::', 'dump::', 'config::']);
$cfgFile = $opt['config'] ?? __DIR__ . '/../api/config.php';
define('CONFIG', require $cfgFile);
require __DIR__ . '/../api/lib/core.php';
$router = new Router();
require __DIR__ . '/../api/routes/places.php';
places_tables();

// Jedna kategorie = jeden dotaz; "typ" jde do places.type, "skóre" určuje pořadí v „Nejlepší místa“
$CATS = [
    ['gym',         '[leisure=fitness_centre][name]', 0],
    ['studio',      '[leisure=sports_hall][name]', 0],
    ['yoga',        '[sport=yoga][name]', 0],
    ['athletics',   '[leisure=track][sport~"athletics|running"]', 3],
    ['athletics',   '[leisure=stadium][sport=athletics][name]', 3],
    ['pool_indoor', '[leisure=swimming_pool][indoor=yes][name]', 0],
    ['pool_indoor', '[leisure=sports_centre][sport=swimming][name]', 0],
    ['pool_outdoor','[leisure=swimming_pool][indoor!=yes][access!~"private|no"][name]', 0],
    ['swim_natural','[leisure=swimming_area][name]', 1],
    ['swim_natural','[leisure=bathing_place][name]', 1],
    ['swim_natural','[natural=beach][name]', 0],
    ['run_spot',    '[leisure=park][name][wikidata]', 4],
    ['bike_spot',   '[route=bicycle][network~"ncn|rcn"][name]', 3],
];

function overpass(string $filter): array {
    $q = '[out:json][timeout:120];area["ISO3166-1"="CZ"]->.cz;(nwr' . $filter . '(area.cz););out center tags 20000;';
    $ch = curl_init('https://overpass-api.de/api/interpreter');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => ['data' => $q], CURLOPT_TIMEOUT => 150, CURLOPT_USERAGENT => 'FORMA-import/1.0']);
    $raw = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    $j = is_string($raw) ? json_decode($raw, true) : null;
    if ($code !== 200 || !is_array($j)) throw new RuntimeException("Overpass HTTP $code");
    return $j['elements'] ?? [];
}

function osm_save(string $type, array $e, int $score): bool {
    $t = $e['tags'] ?? [];
    $lat = $e['lat'] ?? $e['center']['lat'] ?? null; $lon = $e['lon'] ?? $e['center']['lon'] ?? null;
    $name = trim((string) ($t['name'] ?? ''));
    if ($lat === null || $lon === null || $name === '') return false;
    $addr = trim(($t['addr:street'] ?? '') . ' ' . ($t['addr:housenumber'] ?? $t['addr:conscriptionnumber'] ?? ''));
    $free = null;
    if (isset($t['fee'])) $free = $t['fee'] === 'no' ? 1 : ($t['fee'] === 'yes' ? 0 : null);
    $tags = array_intersect_key($t, array_flip(['sport', 'leisure', 'opening_hours', 'access', 'fee', 'network', 'ref', 'operator', 'wikidata', 'surface', 'lit']));
    $sid = ($e['type'] ?? 'n')[0] . ($e['id'] ?? 0);
    q("INSERT INTO places (type, name, lat, lon, city, address, website, phone, opening, source, source_id, tags, free_entry, score)
       VALUES (?,?,?,?,?,?,?,?,?, 'osm', ?, ?, ?, ?)
       ON DUPLICATE KEY UPDATE type = VALUES(type), name = VALUES(name), lat = VALUES(lat), lon = VALUES(lon), city = COALESCE(VALUES(city), city), address = COALESCE(VALUES(address), address),
         website = COALESCE(VALUES(website), website), phone = COALESCE(VALUES(phone), phone), opening = COALESCE(VALUES(opening), opening), tags = VALUES(tags),
         free_entry = COALESCE(free_entry, VALUES(free_entry)), score = GREATEST(score, VALUES(score))",
        [$type, mb_substr($name, 0, 160), round((float) $lat, 6), round((float) $lon, 6),
         mb_substr((string) ($t['addr:city'] ?? $t['addr:place'] ?? ''), 0, 80) ?: null, mb_substr($addr, 0, 200) ?: null,
         mb_substr((string) ($t['website'] ?? $t['contact:website'] ?? ''), 0, 200) ?: null, mb_substr((string) ($t['phone'] ?? $t['contact:phone'] ?? ''), 0, 40) ?: null,
         mb_substr((string) ($t['opening_hours'] ?? ''), 0, 200) ?: null, $sid, json_encode($tags, JSON_UNESCAPED_UNICODE), $free, $score]);
    return true;
}

$data = [];
if (isset($opt['file'])) {
    $data = json_decode((string) file_get_contents($opt['file']), true) ?: fail(500, 'Soubor nejde přečíst');
} else {
    foreach ($CATS as $i => [$type, $filter, $score]) {
        echo "Stahuji $type $filter … ";
        try { $data[$i] = overpass($filter); echo count($data[$i]) . "\n"; } catch (Throwable $e) { echo 'CHYBA ' . $e->getMessage() . "\n"; $data[$i] = []; }
        sleep(5);     // Overpass je sdílená služba, nezatěžovat
    }
    if (isset($opt['dump'])) { file_put_contents($opt['dump'], json_encode($data, JSON_UNESCAPED_UNICODE)); echo "Uloženo do {$opt['dump']}\n"; exit; }
}
$n = 0;
foreach ($CATS as $i => [$type, , $score]) foreach ($data[$i] ?? [] as $e) if (osm_save($type, $e, (int) $score)) $n++;
echo "Hotovo, zpracováno míst: $n\n";
