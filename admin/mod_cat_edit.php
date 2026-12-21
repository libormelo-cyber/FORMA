<?php
$id = (int) ($_GET['id'] ?? 0);
$c = $id ? q_one('SELECT * FROM categories WHERE id = ?', [$id]) : null;
if ($id && !$c) {
    back_with('Kategorie neexistuje.', 'err', a('categories'));
}
$self = a('cat_edit', ['id' => $id] + ($id ? [] : ['series' => (int) ($_GET['series'] ?? 0)]));
if ($method === 'POST') {
    csrf_check();
    if (($_POST['do'] ?? '') === 'delete' && $c) {
        if (q_val('SELECT COUNT(*) FROM products WHERE category_id = ?', [$id])) {
            back_with('Kategorii nelze smazat, obsahuje produkty. Nejdřív je přesuňte nebo smažte.', 'err', $self);
        }
        q('DELETE FROM categories WHERE id = ?', [$id]);
        back_with('Kategorie byla smazána.', 'ok', a('categories'));
    }
    $sid = (int) ($_POST['series_id'] ?? 0);
    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '' || !q_val('SELECT id FROM series WHERE id = ?', [$sid])) {
        back_with('Vyplňte název a vyberte značku.', 'err', $self);
    }
    $slug = slugify(trim((string) ($_POST['slug'] ?? '')) ?: $name);
    $dupe = q_val('SELECT id FROM categories WHERE series_id = ? AND slug = ?' . ($id ? ' AND id <> ' . $id : ''), [$sid, $slug]);
    if ($dupe) {
        back_with('V této značce už existuje kategorie se stejnou adresou.', 'err', $self);
    }
    $vals = [$sid, $slug, $name, trim((string) ($_POST['description'] ?? '')), (int) ($_POST['sort'] ?? 0), empty($_POST['active']) ? 0 : 1];
    if ($id) {
        q('UPDATE categories SET series_id=?, slug=?, name=?, description=?, sort=?, active=? WHERE id=?', [...$vals, $id]);
    } else {
        q('INSERT INTO categories (series_id, slug, name, description, sort, active) VALUES (?,?,?,?,?,?)', $vals);
    }
    back_with('Kategorie byla uložena.', 'ok', a('categories'));
}
$c = $c ?? ['series_id' => (int) ($_GET['series'] ?? 0), 'name' => '', 'slug' => '', 'description' => '', 'sort' => 99, 'active' => 1];
$series = q_all('SELECT id, name FROM series ORDER BY sort');
$title = $id ? 'Úprava kategorie' : 'Nová kategorie';
?>
<div class="head"><h1><?= e($title) ?></h1><a class="btn ghost" href="<?= e(a('categories')) ?>">← Zpět</a></div>
<form method="post" class="panel form" action="<?= e($self) ?>"><?= csrf_field() ?>
  <label>Značka *<select name="series_id" required><?php foreach ($series as $s): ?><option value="<?= (int) $s['id'] ?>" <?= (int) $c['series_id'] === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></label>
  <label>Název *<input type="text" name="name" required maxlength="160" value="<?= e($c['name']) ?>"></label>
  <label>Popis kategorie<textarea name="description" rows="5"><?= e($c['description']) ?></textarea></label>
  <label>Adresa (slug) <small>(prázdné = z názvu)</small><input type="text" name="slug" value="<?= e($c['slug']) ?>"></label>
  <label>Pořadí<input type="number" name="sort" value="<?= (int) $c['sort'] ?>"></label>
  <label class="check"><input type="checkbox" name="active" value="1" <?= $c['active'] ? 'checked' : '' ?>> Zobrazit na webu</label>
  <button class="btn" type="submit">Uložit</button>
</form>
<?php if ($id): ?><div class="panel"><h2>Smazání</h2><?= delete_form($self, $id, 'kategorii ' . $c['name']) ?></div><?php endif; ?>
