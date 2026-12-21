<?php
$tiles = [
    ['inquiries', a('inquiries', ['status' => 'new']), 'Nové poptávky', 'Podívat se, kdo co poptává'],
    ['product', a('product', ['id' => 0]), 'Přidat produkt', 'Nový výrobek do katalogu'],
    ['products', a('products'), 'Upravit produkt', 'Změnit, skrýt nebo smazat'],
    ['news_edit', a('news_edit', ['id' => 0]), 'Napsat aktualitu', 'Zpráva na úvodní stránku'],
    ['downloads', a('downloads'), 'Katalogy PDF', 'Vyměnit soubory ke stažení'],
    ['settings', a('settings'), 'Kontakty a texty', 'Telefon, e-mail, úvodní text'],
    ['users', a('users'), 'Uživatelé', 'Přidat kolegu, změnit roli'],
    ['help', a('help'), 'Nápověda', 'Návody krok za krokem'],
];
$stats = [];
if (can('inquiries', $role)) {
    $new = (int) q_val("SELECT COUNT(*) FROM inquiries WHERE status = 'new'");
    $stats[] = [a('inquiries', ['status' => 'new']), $new, 'nových poptávek', $new > 0];
    $stats[] = [a('inquiries', ['status' => 'processing']), (int) q_val("SELECT COUNT(*) FROM inquiries WHERE status = 'processing'"), 'se právě vyřizuje', false];
}
if (can('products', $role)) {
    $stats[] = [a('products'), (int) q_val('SELECT COUNT(*) FROM products WHERE active = 1'), 'produktů na webu', false];
    $stats[] = [a('products', ['show' => 'hidden']), (int) q_val('SELECT COUNT(*) FROM products WHERE active = 0'), 'skrytých produktů', false];
}
?>
<h1>Přehled</h1>
<?php if ($stats): ?><div class="stats"><?php foreach ($stats as [$href, $n, $label, $hot]): ?><a class="stat <?= $hot ? 'hot' : '' ?>" href="<?= e($href) ?>"><b><?= $n ?></b><span><?= e($label) ?></span></a><?php endforeach; ?></div><?php endif; ?>
<h2>Co chcete udělat?</h2>
<div class="tiles">
<?php foreach ($tiles as [$need, $href, $name, $desc]): if (!can($need, $role)) { continue; } ?>
  <a class="tile" href="<?= e($href) ?>"><strong><?= e($name) ?></strong><span><?= e($desc) ?></span></a>
<?php endforeach; ?>
</div>
<?php if (can('inquiries', $role)):
    $last = q_all('SELECT * FROM inquiries ORDER BY created DESC LIMIT 5'); ?>
<div class="panel"><h2>Poslední poptávky</h2>
  <?php if (!$last): ?><p class="muted">Zatím žádné poptávky.</p><?php else: ?>
  <table class="tbl"><tbody>
  <?php foreach ($last as $i): ?>
    <tr><td><?= e(fmt_date($i['created'], true)) ?></td><td><a href="<?= e(a('inquiry', ['id' => $i['id']])) ?>"><?= e($i['name']) ?></a><?= $i['company'] ? ' <span class="muted">· ' . e($i['company']) . '</span>' : '' ?></td>
    <td class="r"><span class="tag s-<?= e($i['status']) ?>"><?= e(status_label($i['status'])) ?></span></td></tr>
  <?php endforeach; ?>
  </tbody></table>
  <?php endif; ?>
</div>
<?php endif; ?>
