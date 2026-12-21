<?php
// Export CSV (středník, UTF-8 s BOM pro Excel). Hodnoty začínající = + - @ se neutralizují proti CSV injection.
$what = (string) ($_GET['what'] ?? '');
function csv_cell($v): string
{
    $v = (string) $v;
    if ($v !== '' && strpbrk($v[0], "=+-@\t\r") !== false) {
        $v = "'" . $v;
    }
    return $v;
}
if (!can($what === 'inquiries' ? 'inquiries' : 'products', $role)) {
    http_response_code(403);
    while (ob_get_level()) {
        ob_end_clean();
    }
    exit('Na tento export nemáte oprávnění.');
}
if ($what === 'products') {
    $rows = q_all('SELECT s.name AS serie, c.name AS kategorie, p.name, p.code, p.manufacturer, p.perex, p.unit, p.params, p.active FROM products p
                   JOIN categories c ON c.id = p.category_id JOIN series s ON s.id = c.series_id ORDER BY s.sort, c.sort, p.sort, p.name');
    $head = ['serie', 'kategorie', 'nazev', 'kod', 'vyrobce', 'perex', 'jednotka', 'parametry', 'zobrazit'];
    $fn = 'produkty-' . date('Y-m-d') . '.csv';
    $data = array_map(fn($r) => [$r['serie'], $r['kategorie'], $r['name'], $r['code'], $r['manufacturer'], $r['perex'], $r['unit'], str_replace(["\r\n", "\n"], ' | ', (string) $r['params']), $r['active']], $rows);
} elseif ($what === 'inquiries') {
    $rows = q_all('SELECT * FROM inquiries ORDER BY created DESC');
    $head = ['cislo', 'datum', 'jmeno', 'firma', 'ico', 'email', 'telefon', 'stav', 'produkty', 'zprava'];
    $fn = 'poptavky-' . date('Y-m-d') . '.csv';
    $data = [];
    foreach ($rows as $r) {
        $items = q_all('SELECT name, qty, unit FROM inquiry_items WHERE inquiry_id = ?', [$r['id']]);
        $data[] = [$r['id'], $r['created'], $r['name'], $r['company'], $r['ico'], $r['email'], $r['phone'], status_label($r['status']),
            implode('; ', array_map(fn($i) => $i['name'] . ' × ' . $i['qty'] . ' ' . $i['unit'], $items)), str_replace(["\r\n", "\n"], ' ', (string) $r['message'])];
    }
} else {
    redirect(a());
}
while (ob_get_level()) {
    ob_end_clean();
}
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $fn . '"');
echo "\xEF\xBB\xBF";
$out = fopen('php://output', 'w');
fputcsv($out, $head, ';');
foreach ($data as $row) {
    fputcsv($out, array_map('csv_cell', $row), ';');
}
exit;
