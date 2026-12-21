<?php $rows = q_all('SELECT * FROM news ORDER BY published_at DESC'); ?>
<div class="head"><h1>Aktuality</h1><a class="btn" href="<?= e(a('news_edit', ['id' => 0])) ?>">+ Nová aktualita</a></div>
<table class="tbl"><thead><tr><th>Datum</th><th>Titulek</th><th>Stav</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $n): ?>
  <tr><td><?= e(fmt_date($n['published_at'])) ?></td><td><a href="<?= e(a('news_edit', ['id' => $n['id']])) ?>"><?= e($n['title']) ?></a></td>
  <td><?= !$n['active'] ? '<span class="tag s-spam">Skrytá</span>' : (strtotime($n['published_at']) > time() ? '<span class="tag s-processing">Naplánovaná</span>' : '<span class="tag s-done">Zveřejněná</span>') ?></td>
  <td class="r"><a class="btn ghost sm" href="<?= e(a('news_edit', ['id' => $n['id']])) ?>">Upravit</a></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="4" class="muted">Zatím žádné aktuality.</td></tr><?php endif; ?>
</tbody></table>
