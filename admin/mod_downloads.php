<?php
if ($method === 'POST') {
    csrf_check();
    $do = (string) ($_POST['do'] ?? '');
    if ($do === 'dl_add') {
        $f = $_FILES['file'] ?? null;
        $t = trim((string) ($_POST['dl_title'] ?? ''));
        if (!$f || $f['error'] !== UPLOAD_ERR_OK || $t === '' || $f['size'] > 25 * 1024 * 1024) {
            back_with('Zadejte název a vyberte PDF (max. 25 MB).', 'err', a('downloads'));
        }
        $head = (string) file_get_contents($f['tmp_name'], false, null, 0, 5);
        if ($head !== '%PDF-') {
            back_with('Soubor není PDF.', 'err', a('downloads'));
        }
        $name = bin2hex(random_bytes(8)) . '-' . slugify(pathinfo($f['name'], PATHINFO_FILENAME)) . '.pdf';
        move_uploaded_file($f['tmp_name'], ROOT . '/uploads/' . $name);
        q('INSERT INTO downloads (title, file, sort) VALUES (?,?,?)', [mb_substr($t, 0, 190), $name, 0]);
        back_with('Katalog ke stažení byl přidán.', 'ok', a('downloads'));
    }
    if ($do === 'dl_del') {
        $d = q_one('SELECT * FROM downloads WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
        if ($d) {
            if (preg_match('~^[a-f0-9]{16}-[a-z0-9-]+\.pdf$~', $d['file'])) {
                @unlink(ROOT . '/uploads/' . $d['file']);
            }
            q('DELETE FROM downloads WHERE id = ?', [$d['id']]);
        }
        back_with('Soubor byl odstraněn.', 'ok', a('downloads'));
    }
}
$downloads = q_all('SELECT * FROM downloads ORDER BY sort, id');
?>
<h1>Katalogy PDF</h1>

<div class="panel"><h2>Soubory na webu</h2>
  <table class="tbl"><tbody>
  <?php foreach ($downloads as $d): ?>
    <tr><td><a href="<?= e(url('uploads/' . rawurlencode($d['file']))) ?>" target="_blank" rel="noopener"><?= e($d['title']) ?></a></td>
    <td class="r"><form method="post" class="inline" data-confirm="Odebrat soubor?"><?= csrf_field() ?><input type="hidden" name="do" value="dl_del"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><button class="btn danger sm" type="submit">Odebrat</button></form></td></tr>
  <?php endforeach; ?>
  <?php if (!$downloads): ?><tr><td class="muted">Žádné soubory.</td></tr><?php endif; ?>
  </tbody></table>
  <form method="post" enctype="multipart/form-data" class="form row"><?= csrf_field() ?><input type="hidden" name="do" value="dl_add">
    <input type="text" name="dl_title" placeholder="Název (např. Katalog Cliro & Karen)" required>
    <input type="file" name="file" accept="application/pdf,.pdf" required>
    <button class="btn" type="submit">Nahrát</button>
  </form>
</div>
