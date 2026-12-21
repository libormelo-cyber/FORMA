<?php
$id = (int) ($_GET['id'] ?? 0);
$pr = $id ? q_one('SELECT * FROM products WHERE id = ?', [$id]) : null;
if ($id && !$pr) {
    back_with('Produkt neexistuje.', 'err', a('products'));
}
$self = a('product', ['id' => $id]);

// Parametry jako samostatná políčka: klíč => [popisek, nápověda, příklad]
$fields = [
    'Počet vrstev' => ['Počet vrstev', 'Kolik vrstev má papír.', '2'],
    'Složení' => ['Složení', 'Z čeho je vyroben.', 'celulóza'],
    'Barva' => ['Barva / bělost', 'Barva papíru.', '75% bělost'],
    'Návin' => ['Návin role', 'Délka papíru na roli, i s jednotkou.', '270 m'],
    'Rozměr' => ['Rozměr', 'U skládaných ručníků a ubrousků.', '25x23 cm'],
    'Kusů v balení' => ['Kusů v balení', 'Kolik rolí nebo kusů je v jednom balení.', '6'],
    'Rolí v balení' => ['Rolí v balení', 'Jen u výrobků pro domácnosti.', '8'],
    'Balení na paletě' => ['Balení na paletě', 'Kolik balení se vejde na paletu. Web z toho počítá palety.', '48'],
];

if ($method === 'POST') {
    csrf_check();
    if (($_POST['do'] ?? '') === 'delete' && $pr) {
        delete_upload($pr['image']);
        q('DELETE FROM products WHERE id = ?', [$id]);
        back_with('Produkt byl smazán.', 'ok', a('products'));
    }
    $lines = [];
    foreach (array_keys($fields) as $i => $key) {
        $v = trim(str_replace(["\r", "\n"], ' ', (string) ($_POST['spec'][$i] ?? '')));
        if ($v !== '') {
            $lines[] = "$key: " . mb_substr($v, 0, 120);
        }
    }
    $extra = trim((string) ($_POST['extra'] ?? ''));
    if ($extra !== '') {
        $lines = array_merge($lines, lines($extra));
    }
    $d = [
        'category_id' => (int) ($_POST['category_id'] ?? 0),
        'name' => mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 255),
        'code' => mb_substr(trim((string) ($_POST['code'] ?? '')), 0, 40),
        'manufacturer' => mb_substr(trim((string) ($_POST['manufacturer'] ?? '')), 0, 120),
        'perex' => mb_substr(trim((string) ($_POST['perex'] ?? '')), 0, 500),
        'description' => trim((string) ($_POST['description'] ?? '')),
        'params' => implode("\n", $lines),
        'unit' => mb_substr(trim((string) ($_POST['unit'] ?? '')) ?: 'balení', 0, 30),
        'sort' => (int) ($_POST['sort'] ?? 0),
        'featured' => empty($_POST['featured']) ? 0 : 1,
        'active' => empty($_POST['active']) ? 0 : 1,
    ];
    $err = '';
    if ($d['name'] === '') {
        $err = 'Chybí název produktu. Napište ho do prvního políčka.';
    } elseif (!q_val('SELECT id FROM categories WHERE id = ?', [$d['category_id']])) {
        $err = 'Není vybraná kategorie. Vyberte ji ze seznamu.';
    }
    $image = $pr['image'] ?? null;
    if (!$err) {
        try {
            $new = save_upload('image');
            if ($new) {
                delete_upload($image);
                $image = square_image($new);
            } elseif (!empty($_POST['remove_image'])) {
                delete_upload($image);
                $image = null;
            }
        } catch (RuntimeException $ex) {
            $err = $ex->getMessage();
        }
    }
    if ($err) {
        flash($err, 'err');
        $pr = array_merge($pr ?? ['image' => null, 'slug' => ''], $d);
    } else {
        $slugIn = trim((string) ($_POST['slug'] ?? ''));
        $slug = unique_slug('products', $slugIn !== '' ? $slugIn : $d['name'], $id ?: null);
        $vals = [$d['category_id'], $d['name'], $slug, $d['code'], $d['manufacturer'], $d['perex'], $d['description'], $d['params'], $d['unit'], $image, $d['sort'], $d['featured'], $d['active']];
        if ($id) {
            q('UPDATE products SET category_id=?, name=?, slug=?, code=?, manufacturer=?, perex=?, description=?, params=?, unit=?, image=?, sort=?, featured=?, active=? WHERE id=?', [...$vals, $id]);
        } else {
            q('INSERT INTO products (category_id, name, slug, code, manufacturer, perex, description, params, unit, image, sort, featured, active, created) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [...$vals, date('Y-m-d H:i:s')]);
            $id = (int) db()->lastInsertId();
        }
        back_with($d['active'] ? 'Uloženo. Produkt je vidět na webu.' : 'Uloženo. Produkt je ale skrytý, zákazníci ho nevidí.', 'ok', a('product', ['id' => $id]));
    }
}
$pr = $pr ?? ['category_id' => (int) ($_GET['cat'] ?? 0), 'code' => '', 'manufacturer' => '', 'name' => '', 'slug' => '', 'perex' => '', 'description' => '', 'params' => '', 'unit' => 'balení', 'image' => null, 'sort' => 0, 'featured' => 0, 'active' => 1];
$m = param_map($pr['params']);
$other = [];
foreach ($m as $k => $v) {
    if (!isset($fields[$k])) {
        $other[] = "$k: $v";
    }
}
$cats = q_all('SELECT c.id, c.name, s.name AS sname FROM categories c JOIN series s ON s.id = c.series_id ORDER BY s.sort, c.sort');
$title = $id ? 'Úprava produktu' : 'Nový produkt';
?>
<div class="head"><h1><?= e($title) ?></h1><a class="btn ghost" href="<?= e(a('products')) ?>">← Zpět na seznam</a></div>
<form method="post" enctype="multipart/form-data" class="form edit" action="<?= e($self) ?>" data-warn>
  <?= csrf_field() ?>
  <div>
    <div class="panel"><h2><span class="num">1</span>Základní údaje</h2>
      <label>Název produktu <em>povinné</em><input type="text" name="name" required maxlength="255" value="<?= e($pr['name']) ?>" placeholder="např. Cliro - Jumbo 280 2.vr." data-peek="name"></label>
      <label>Kategorie <em>povinné</em><select name="category_id" required><option value="">– vyberte, kam produkt patří –</option>
        <?php foreach ($cats as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) $pr['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['sname'] . ' › ' . $c['name']) ?></option><?php endforeach; ?></select></label>
      <label>Kód výrobku <?= hint('Číslo, podle kterého zákazník objednává.') ?><input type="text" name="code" maxlength="40" value="<?= e($pr['code']) ?>" data-peek="code"></label>
    </div>
    <div class="panel"><h2><span class="num">2</span>Parametry</h2>
      <p class="hint">Vyplňte jen to, co znáte. Prázdná políčka se na webu neukážou.</p>
      <div class="grid3">
      <?php $i = 0; foreach ($fields as $key => [$label, $help, $example]): ?>
        <label><?= e($label) ?><?= hint($help) ?><input type="text" name="spec[<?= $i++ ?>]" maxlength="120" value="<?= e($m[$key] ?? '') ?>" placeholder="např. <?= e($example) ?>" data-peek-spec="<?= e($label) ?>"></label>
      <?php endforeach; ?>
      </div>
    </div>
    <div class="panel"><h2><span class="num">3</span>Popis</h2>
      <label>Popis produktu <?= hint('Pár vět o tom, k čemu se výrobek hodí.') ?><textarea name="description" rows="5"><?= e($pr['description']) ?></textarea></label>
      <details class="more" <?= $other ? 'open' : '' ?>><summary>Pokročilé (běžně neměňte)</summary>
        <label>Další údaje <?= hint('Jeden na řádek ve tvaru „Název: hodnota“.') ?><textarea name="extra" rows="4"><?= e(implode("\n", $other)) ?></textarea></label>
        <label>Krátký úvodní text<input type="text" name="perex" maxlength="500" value="<?= e($pr['perex']) ?>"></label>
        <label>Výrobce<input type="text" name="manufacturer" maxlength="120" value="<?= e($pr['manufacturer']) ?>"></label>
        <label>Jednotka objednávky<input type="text" name="unit" maxlength="30" value="<?= e($pr['unit']) ?>"></label>
        <label>Pořadí v kategorii <?= hint('Menší číslo = výš v seznamu.') ?><input type="number" name="sort" value="<?= (int) $pr['sort'] ?>"></label>
        <label>Adresa stránky <?= hint('Vyplní se sama z názvu.') ?><input type="text" name="slug" maxlength="190" value="<?= e($pr['slug']) ?>"></label>
      </details>
    </div>
  </div>

  <aside class="edit-side">
    <div class="panel"><h2>Fotka a náhled</h2>
      <label class="drop" data-drop>
        <img data-preview src="<?= e(img_url($pr['image'])) ?>" alt="Náhled fotky">
        <span>Klikněte nebo sem přetáhněte fotku</span>
        <?= hint('JPG, PNG nebo WebP, nejvýše 5 MB') ?>
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-image>
      </label>
      <?php if (!empty($pr['image'])): ?><label class="check"><input type="checkbox" name="remove_image" value="1"> Odebrat stávající fotku</label><?php endif; ?>
      <div class="peek"><b data-peek-out="name"><?= e($pr['name']) ?></b><span class="muted small" data-peek-out="code"></span><div class="muted small" data-peek-out="specs"></div></div>
    </div>
    <div class="panel side-save">
      <label class="switch"><input type="checkbox" name="active" value="1" <?= $pr['active'] ? 'checked' : '' ?>> <span><b>Zobrazit na webu</b><?= hint('Vypnutý produkt zákazníci nevidí.') ?></span></label>
      <label class="switch"><input type="checkbox" name="featured" value="1" <?= $pr['featured'] ? 'checked' : '' ?>> <span><b>Na úvodní stránce</b><?= hint('Vyberte jich nejvýše osm.') ?></span></label>
      <button class="btn big" type="submit">Uložit produkt</button>
      <?php if ($id && $pr['active']): ?><a class="btn ghost" href="<?= e(url('produkt/' . $pr['slug'])) ?>" target="_blank" rel="noopener">Zobrazit na webu</a><?php endif; ?>
    </div>
  </aside>
</form>
<?php if ($id): ?><details class="more"><summary>Chci produkt úplně smazat</summary><p class="hint">Pokud výrobek jen dočasně nemáte, raději ho skryjte.</p><?= delete_form($self, $id, 'produkt ' . $pr['name']) ?></details><?php endif; ?>
