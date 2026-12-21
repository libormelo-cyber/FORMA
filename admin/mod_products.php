<?php
$qs = trim((string) ($_GET['q'] ?? ''));
$cat = (int) ($_GET['cat'] ?? 0);
$show = (string) ($_GET['show'] ?? '');

if ($method === 'POST') {
    csrf_check();
    $pr = q_one('SELECT * FROM products WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
    $back = a('products', array_filter(['q' => $qs, 'cat' => $cat, 'show' => $show]));
    if (!$pr) {
        back_with('Produkt neexistuje.', 'err', $back);
    }
    if (($_POST['do'] ?? '') === 'toggle') {
        q('UPDATE products SET active = ? WHERE id = ?', [$pr['active'] ? 0 : 1, $pr['id']]);
        if (!empty($_POST['ajax'])) {
            while (ob_get_level()) {
                ob_end_clean();
            }
            header('Content-Type: application/json');
            exit(json_encode(['ok' => true, 'active' => $pr['active'] ? 0 : 1]));
        }
        back_with($pr['name'] . ($pr['active'] ? ' je teď skrytý, zákazníci ho nevidí.' : ' je teď zobrazený na webu.'), 'ok', $back);
    }
    if (($_POST['do'] ?? '') === 'copy') {
        $name = mb_substr($pr['name'], 0, 240) . ' (kopie)';
        q('INSERT INTO products (category_id, name, slug, code, manufacturer, perex, description, params, unit, image, sort, featured, active, created)
           VALUES (?,?,?,?,?,?,?,?,?,?,?,0,0,?)', [$pr['category_id'], $name, unique_slug('products', $name), '', $pr['manufacturer'], $pr['perex'],
            $pr['description'], $pr['params'], $pr['unit'], $pr['image'], $pr['sort'], date('Y-m-d H:i:s')]);
        back_with('Kopie je vytvořená a zatím skrytá. Upravte název a kód, zaškrtněte „Zobrazit na webu“ a uložte.', 'ok', a('product', ['id' => db()->lastInsertId()]));
    }
    redirect($back);
}

$where = ['1=1'];
$args = [];
if ($cat) {
    $where[] = 'p.category_id = ?';
    $args[] = $cat;
}
if ($show === 'hidden') {
    $where[] = 'p.active = 0';
} elseif ($show === 'noimg') {
    $where[] = "(p.image IS NULL OR p.image = '')";
}
$w = implode(' AND ', $where);
$rows = q_all("SELECT p.*, c.name AS cat_name, s.name AS series_name FROM products p JOIN categories c ON c.id = p.category_id
               JOIN series s ON s.id = c.series_id WHERE $w ORDER BY s.sort, c.sort, p.sort, p.name", $args);
$tree = [];
foreach (q_all('SELECT c.id, c.name, s.name AS sname, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS cnt
                FROM categories c JOIN series s ON s.id = c.series_id ORDER BY s.sort, c.sort') as $c) {
    $tree[$c['sname']][] = $c;
}
$keep = array_filter(['q' => $qs, 'cat' => $cat, 'show' => $show]);
?>
<div class="head"><h1>Produkty</h1></div>
<div class="catalog-admin">
  <nav class="tree" aria-label="Značky a kategorie">
    <a class="<?= !$cat ? 'on' : '' ?>" href="<?= e(a('products')) ?>"><strong>Všechny produkty</strong><em><?= (int) q_val('SELECT COUNT(*) FROM products') ?></em></a>
    <?php foreach ($tree as $brand => $cats): $open = in_array($cat, array_map(fn($c) => (int) $c['id'], $cats), true); ?>
    <details <?= $open ? 'open' : '' ?>><summary><?= e($brand) ?></summary>
      <?php foreach ($cats as $c): ?><a class="<?= $cat === (int) $c['id'] ? 'on' : '' ?>" href="<?= e(a('products', ['cat' => $c['id']])) ?>"><?= e($c['name']) ?><em><?= (int) $c['cnt'] ?></em></a><?php endforeach; ?>
    </details>
    <?php endforeach; ?>
  </nav>
  <div>
    <div class="tools">
      <input type="search" data-live="#produkty" value="<?= e($qs) ?>" placeholder="Pište a seznam se hned zúží" aria-label="Filtrovat seznam">
      <div class="seg">
        <?php foreach (['' => 'Vše', 'hidden' => 'Skryté', 'noimg' => 'Bez fotky'] as $k => $label): ?>
        <a class="<?= $show === $k ? 'on' : '' ?>" href="<?= e(a('products', array_filter(['cat' => $cat, 'show' => $k]))) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
      </div>
      <span class="muted small" data-count><?= plural(count($rows), 'produkt', 'produkty', 'produktů') ?></span>
    </div>
    <table class="tbl cards-sm" id="produkty"><tbody>
    <?php foreach ($rows as $r): ?>
      <tr class="<?= $r['active'] ? '' : 'off' ?>" data-text="<?= e($r['name'] . ' ' . $r['code'] . ' ' . $r['series_name'] . ' ' . $r['cat_name']) ?>">
        <td class="thumb"><img src="<?= e(img_url($r['image'])) ?>" alt="" loading="lazy"></td>
        <td><a class="name" href="<?= e(a('product', ['id' => $r['id']])) ?>"><?= e($r['name']) ?></a>
          <div class="muted small"><?= $r['code'] ? 'kód ' . e($r['code']) . ' · ' : '' ?><?= e($r['series_name'] . ' › ' . $r['cat_name']) ?></div>
          <?php if ($r['featured']): ?><span class="tag">na úvodní stránce</span><?php endif; ?></td>
        <td>
          <form method="post" action="<?= e(a('products', $keep)) ?>" class="vis" data-toggle><?= csrf_field() ?><input type="hidden" name="do" value="toggle"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
            <input type="checkbox" class="tg" <?= $r['active'] ? 'checked' : '' ?> aria-label="Zobrazit na webu: <?= e($r['name']) ?>"><span><?= $r['active'] ? 'Na webu' : 'Skrytý' ?></span></form>
        </td>
        <td class="r actions">
          <a class="btn ghost sm" href="<?= e(a('product', ['id' => $r['id']])) ?>">Upravit</a>
          <form method="post" action="<?= e(a('products', $keep)) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="do" value="copy"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn ghost sm" type="submit">Kopie</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td class="muted">Nic tu není. Vyberte vlevo „Všechny produkty“.</td></tr><?php endif; ?>
    </tbody></table>
    <details class="more"><summary>Hromadné úpravy v Excelu</summary>
      <a class="btn ghost" href="<?= e(a('export', ['what' => 'products'])) ?>">Stáhnout seznam produktů (CSV)</a>
      <a class="btn ghost" href="<?= e(a('import')) ?>">Nahrát upravený seznam</a>
    </details>
  </div>
</div>
