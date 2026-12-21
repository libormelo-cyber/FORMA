<?php
$title = 'Import produktů';
$report = null;
if ($method === 'POST') {
    csrf_check();
    $f = $_FILES['csv'] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 2 * 1024 * 1024) {
        flash('Soubor se nepodařilo nahrát (max. 2 MB).', 'err');
    } else {
        $raw = (string) file_get_contents($f['tmp_name']);
        $raw = preg_replace('~^\xEF\xBB\xBF~', '', $raw);
        if (!mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1250');
        }
        $lines = preg_split('~\R~', trim($raw));
        $delim = substr_count($lines[0] ?? '', ';') >= substr_count($lines[0] ?? '', ',') ? ';' : ',';
        $head = array_map(fn($h) => slugify((string) $h), str_getcsv(array_shift($lines) ?? '', $delim));
        $need = ['serie', 'kategorie', 'nazev'];
        if (array_diff($need, $head)) {
            flash('CSV musí mít hlavičku se sloupci: serie, kategorie, nazev (volitelně perex, jednotka, parametry, zobrazit).', 'err');
        } else {
            $added = $updated = $skipped = 0;
            db()->beginTransaction();
            foreach ($lines as $ln) {
                if (trim($ln) === '') {
                    continue;
                }
                $c = str_getcsv($ln, $delim);
                $row = [];
                foreach ($head as $i => $h) {
                    $row[$h] = trim((string) ($c[$i] ?? ''));
                }
                if ($row['serie'] === '' || $row['kategorie'] === '' || $row['nazev'] === '') {
                    $skipped++;
                    continue;
                }
                $s = q_one('SELECT id FROM series WHERE name = ?', [$row['serie']]);
                if (!$s) {
                    q('INSERT INTO series (slug, name, sort) VALUES (?,?,?)', [unique_slug('series', $row['serie']), $row['serie'], 99]);
                    $s = ['id' => db()->lastInsertId()];
                }
                $ct = q_one('SELECT id FROM categories WHERE series_id = ? AND name = ?', [$s['id'], $row['kategorie']]);
                if (!$ct) {
                    $slug = slugify($row['kategorie']);
                    $n = 2;
                    while (q_val('SELECT id FROM categories WHERE series_id = ? AND slug = ?', [$s['id'], $slug])) {
                        $slug = slugify($row['kategorie']) . '-' . $n++;
                    }
                    q('INSERT INTO categories (series_id, slug, name, sort) VALUES (?,?,?,?)', [$s['id'], $slug, $row['kategorie'], 99]);
                    $ct = ['id' => db()->lastInsertId()];
                }
                $params = str_replace(' | ', "\n", $row['parametry'] ?? '');
                $act = ($row['zobrazit'] ?? '1') === '0' ? 0 : 1;
                $ex = q_one('SELECT id FROM products WHERE category_id = ? AND name = ?', [$ct['id'], $row['nazev']]);
                if ($ex) {
                    q('UPDATE products SET perex = ?, unit = ?, params = ?, active = ? WHERE id = ?',
                        [mb_substr($row['perex'] ?? '', 0, 500), ($row['jednotka'] ?? '') ?: 'balení', $params, $act, $ex['id']]);
                    $updated++;
                    $pid = $ex['id'];
                } else {
                    q('INSERT INTO products (category_id, name, slug, perex, unit, params, active, created) VALUES (?,?,?,?,?,?,?,?)',
                        [$ct['id'], $row['nazev'], unique_slug('products', $row['nazev']), mb_substr($row['perex'] ?? '', 0, 500), ($row['jednotka'] ?? '') ?: 'balení', $params, $act, date('Y-m-d H:i:s')]);
                    $added++;
                    $pid = db()->lastInsertId();
                }
                foreach (['kod' => 'code', 'vyrobce' => 'manufacturer'] as $col => $field) {
                    if (isset($row[$col])) {
                        q("UPDATE products SET $field = ? WHERE id = ?", [mb_substr($row[$col], 0, $field === 'code' ? 40 : 120), $pid]);
                    }
                }
            }
            db()->commit();
            $report = "Přidáno $added, aktualizováno $updated, přeskočeno $skipped.";
        }
    }
}
?>
<div class="head"><h1>Import produktů z CSV</h1><a class="btn ghost" href="<?= e(a('products')) ?>">← Zpět</a></div>
<?php if ($report): ?><div class="flash ok"><?= e($report) ?></div><?php endif; ?>
<div class="panel">
  <p>Nahrajte CSV (oddělovač středník nebo čárka, kódování UTF-8 nebo Windows-1250). Nejjednodušší je nejprve <a href="<?= e(a('export', ['what' => 'products'])) ?>">exportovat stávající produkty</a>, upravit je v Excelu a nahrát zpět.</p>
  <p class="muted small">Povinné sloupce: <code>serie</code>, <code>kategorie</code>, <code>nazev</code>. Volitelné: <code>perex</code>, <code>jednotka</code>, <code>parametry</code> (řádky oddělené „ | “), <code>zobrazit</code> (1/0). Produkt se spáruje podle kategorie + názvu; chybějící řady a kategorie se vytvoří. Obrázky se nahrávají u produktu.</p>
  <form method="post" enctype="multipart/form-data" class="form"><?= csrf_field() ?>
    <label>Soubor CSV<input type="file" name="csv" accept=".csv,text/csv" required></label>
    <button class="btn" type="submit">Importovat</button>
  </form>
</div>
