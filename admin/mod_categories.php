<?php
$tree = q_all('SELECT * FROM series ORDER BY sort, id');
?>
<div class="head"><h1>Značky a kategorie</h1><a class="btn" href="<?= e(a('series_edit', ['id' => 0])) ?>">+ Nová značka</a></div>
<?php foreach ($tree as $s): $cats = q_all('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS cnt FROM categories c WHERE series_id = ? ORDER BY sort, id', [$s['id']]); ?>
<div class="panel">
  <div class="head"><h2><?= e($s['name']) ?> <?= $s['active'] ? '' : '<span class="tag s-spam">Skrytá</span>' ?></h2>
    <div><a class="btn ghost sm" href="<?= e(a('series_edit', ['id' => $s['id']])) ?>">Upravit značku</a>
    <a class="btn ghost sm" href="<?= e(a('cat_edit', ['id' => 0, 'series' => $s['id']])) ?>">+ Kategorie</a></div></div>
  <table class="tbl"><tbody>
  <?php foreach ($cats as $c): ?>
    <tr><td><a href="<?= e(a('cat_edit', ['id' => $c['id']])) ?>"><?= e($c['name']) ?></a> <?= $c['active'] ? '' : '<span class="tag s-spam">Skrytá</span>' ?></td>
    <td class="muted"><?= (int) $c['cnt'] ?> produktů</td>
    <td class="r"><a class="btn ghost sm" href="<?= e(a('products', ['cat' => $c['id']])) ?>">Produkty</a> <a class="btn ghost sm" href="<?= e(a('cat_edit', ['id' => $c['id']])) ?>">Upravit</a></td></tr>
  <?php endforeach; ?>
  <?php if (!$cats): ?><tr><td class="muted">Značka nemá kategorie.</td></tr><?php endif; ?>
  </tbody></table>
</div>
<?php endforeach; ?>
