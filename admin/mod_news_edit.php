<?php
$id = (int) ($_GET['id'] ?? 0);
$n = $id ? q_one('SELECT * FROM news WHERE id = ?', [$id]) : null;
if ($id && !$n) {
    back_with('Aktualita neexistuje.', 'err', a('news'));
}
$self = a('news_edit', ['id' => $id]);
if ($method === 'POST') {
    csrf_check();
    if (($_POST['do'] ?? '') === 'delete' && $n) {
        delete_upload($n['image']);
        q('DELETE FROM news WHERE id = ?', [$id]);
        back_with('Aktualita byla smazána.', 'ok', a('news'));
    }
    $t = trim((string) ($_POST['title'] ?? ''));
    if ($t === '') {
        back_with('Vyplňte titulek.', 'err', $self);
    }
    $ts = strtotime((string) ($_POST['published_at'] ?? '')) ?: time();
    $image = $n['image'] ?? null;
    try {
        $new = save_upload('image');
        if ($new) {
            delete_upload($image);
            $image = $new;
        } elseif (!empty($_POST['remove_image'])) {
            delete_upload($image);
            $image = null;
        }
    } catch (RuntimeException $ex) {
        back_with($ex->getMessage(), 'err', $self);
    }
    $slug = unique_slug('news', $t, $id ?: null);
    $v = [$t, $slug, mb_substr(trim((string) ($_POST['perex'] ?? '')), 0, 500), trim((string) ($_POST['body'] ?? '')), $image, date('Y-m-d H:i:s', $ts), empty($_POST['active']) ? 0 : 1];
    if ($id) {
        q('UPDATE news SET title=?, slug=?, perex=?, body=?, image=?, published_at=?, active=? WHERE id=?', [...$v, $id]);
    } else {
        q('INSERT INTO news (title, slug, perex, body, image, published_at, active) VALUES (?,?,?,?,?,?,?)', $v);
        $id = (int) db()->lastInsertId();
    }
    back_with('Aktualita byla uložena.', 'ok', a('news_edit', ['id' => $id]));
}
$n = $n ?? ['title' => '', 'perex' => '', 'body' => '', 'image' => null, 'published_at' => date('Y-m-d H:i:s'), 'active' => 1];
$title = $id ? 'Úprava aktuality' : 'Nová aktualita';
?>
<div class="head"><h1><?= e($title) ?></h1><a class="btn ghost" href="<?= e(a('news')) ?>">← Zpět</a></div>
<form method="post" enctype="multipart/form-data" class="panel form" action="<?= e($self) ?>"><?= csrf_field() ?>
  <label>Titulek *<input type="text" name="title" required maxlength="255" value="<?= e($n['title']) ?>"></label>
  <label>Perex (krátký úvod do 500 znaků)<textarea name="perex" rows="2" maxlength="500"><?= e($n['perex']) ?></textarea></label>
  <label>Text <small>(odstavce oddělte prázdným řádkem)</small><textarea name="body" rows="10"><?= e($n['body']) ?></textarea></label>
  <label>Datum zveřejnění <small>(budoucí datum = naplánováno)</small><input type="datetime-local" name="published_at" value="<?= e(date('Y-m-d\TH:i', strtotime($n['published_at']))) ?>"></label>
  <label>Obrázek <small>(volitelné)</small>
    <?php if ($n['image']): ?><img class="preview" src="<?= e(img_url($n['image'])) ?>" alt=""><?php endif; ?>
    <input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
  <?php if ($n['image']): ?><label class="check"><input type="checkbox" name="remove_image" value="1"> Odebrat obrázek</label><?php endif; ?>
  <label class="check"><input type="checkbox" name="active" value="1" <?= $n['active'] ? 'checked' : '' ?>> Zobrazit na webu</label>
  <button class="btn" type="submit">Uložit</button>
</form>
<?php if ($id): ?><div class="panel"><h2>Smazání</h2><?= delete_form($self, $id, 'aktualitu') ?></div><?php endif; ?>
