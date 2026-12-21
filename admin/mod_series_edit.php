<?php
$id = (int) ($_GET['id'] ?? 0);
$s = $id ? q_one('SELECT * FROM series WHERE id = ?', [$id]) : null;
if ($id && !$s) {
    back_with('Značka neexistuje.', 'err', a('categories'));
}
$self = a('series_edit', ['id' => $id]);
if ($method === 'POST') {
    csrf_check();
    if (($_POST['do'] ?? '') === 'delete' && $s) {
        if (q_val('SELECT COUNT(*) FROM categories WHERE series_id = ?', [$id])) {
            back_with('Značku nelze smazat, obsahuje kategorie. Nejdřív je smažte nebo přesuňte.', 'err', $self);
        }
        q('DELETE FROM series WHERE id = ?', [$id]);
        back_with('Značka byla smazána.', 'ok', a('categories'));
    }
    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '') {
        back_with('Vyplňte název.', 'err', $self);
    }
    $slug = unique_slug('series', trim((string) ($_POST['slug'] ?? '')) ?: $name, $id ?: null);
    $vals = [$slug, $name, mb_substr(trim((string) ($_POST['tagline'] ?? '')), 0, 255), trim((string) ($_POST['description'] ?? '')), (int) ($_POST['sort'] ?? 0), empty($_POST['active']) ? 0 : 1];
    if ($id) {
        q('UPDATE series SET slug=?, name=?, tagline=?, description=?, sort=?, active=? WHERE id=?', [...$vals, $id]);
    } else {
        q('INSERT INTO series (slug, name, tagline, description, sort, active) VALUES (?,?,?,?,?,?)', $vals);
        $id = (int) db()->lastInsertId();
    }
    back_with('Značka byla uložena.', 'ok', a('categories'));
}
$s = $s ?? ['name' => '', 'slug' => '', 'tagline' => '', 'description' => '', 'sort' => 99, 'active' => 1];
$title = $id ? 'Úprava značky' : 'Nová značka';
?>
<div class="head"><h1><?= e($title) ?></h1><a class="btn ghost" href="<?= e(a('categories')) ?>">← Zpět</a></div>
<form method="post" class="panel form" action="<?= e($self) ?>"><?= csrf_field() ?>
  <label>Název *<input type="text" name="name" required maxlength="160" value="<?= e($s['name']) ?>"></label>
  <label>Podtitulek<input type="text" name="tagline" maxlength="255" value="<?= e($s['tagline']) ?>"></label>
  <label>Popis<textarea name="description" rows="4"><?= e($s['description']) ?></textarea></label>
  <label>Adresa (slug) <small>(prázdné = z názvu; změna rozbije staré odkazy)</small><input type="text" name="slug" value="<?= e($s['slug']) ?>"></label>
  <label>Pořadí<input type="number" name="sort" value="<?= (int) $s['sort'] ?>"></label>
  <label class="check"><input type="checkbox" name="active" value="1" <?= $s['active'] ? 'checked' : '' ?>> Zobrazit na webu</label>
  <button class="btn" type="submit">Uložit</button>
</form>
<?php if ($id): ?><div class="panel"><h2>Smazání</h2><?= delete_form($self, $id, 'značku ' . $s['name']) ?></div><?php endif; ?>
