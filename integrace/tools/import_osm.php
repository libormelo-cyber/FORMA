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

$data = [];
if (isset($opt['file'])) {
    $data = json_decode((string) file_get_contents($opt['file']), true) ?: fail(500, 'Soubor nejde přečíst');
} else {
    foreach (PLACE_OSM_CATS as $i => [$type, $filter, $score]) {
        echo "Stahuji $type $filter … ";
        try { $data[$i] = osm_overpass($filter); echo count($data[$i]) . "\n"; } catch (Throwable $e) { echo 'CHYBA ' . $e->getMessage() . "\n"; $data[$i] = []; }
        sleep(5);     // Overpass je sdílená služba, nezatěžovat
    }
    if (isset($opt['dump'])) { file_put_contents($opt['dump'], json_encode($data, JSON_UNESCAPED_UNICODE)); echo "Uloženo do {$opt['dump']}\n"; exit; }
}
$n = 0;
foreach (PLACE_OSM_CATS as $i => [$type, , $score]) foreach ($data[$i] ?? [] as $e) if (osm_save($type, $e, (int) $score)) $n++;
echo "Hotovo, zpracováno míst: $n\n";
