<?php
$status = (string) ($_GET['status'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$per = 30;
$where = '1=1';
$args = [];
if (in_array($status, ['new', 'processing', 'done', 'spam'], true)) {
    $where = 'status = ?';
    $args[] = $status;
}
$total = (int) q_val("SELECT COUNT(*) FROM inquiries WHERE $where", $args);
$rows = q_all("SELECT i.*, (SELECT COUNT(*) FROM inquiry_items x WHERE x.inquiry_id = i.id) AS items FROM inquiries i WHERE $where
               ORDER BY created DESC LIMIT $per OFFSET " . (($page - 1) * $per), $args);
?>
<div class="head"><h1>Poptávky</h1><a class="btn ghost" href="<?= e(a('export', ['what' => 'inquiries'])) ?>">Export CSV</a></div>
<div class="filters">
  <a class="<?= $status === '' ? 'on' : '' ?>" href="<?= e(a('inquiries')) ?>">Vše</a>
  <?php foreach (['new', 'processing', 'done', 'spam'] as $s): ?>
    <a class="<?= $status === $s ? 'on' : '' ?>" href="<?= e(a('inquiries', ['status' => $s])) ?>"><?= e(status_label($s)) ?></a>
  <?php endforeach; ?>
</div>
<table class="tbl"><thead><tr><th>#</th><th>Datum</th><th>Jméno / firma</th><th>Kontakt</th><th>Položek</th><th>Stav</th><th>E-mail</th></tr></thead><tbody>
<?php foreach ($rows as $i): ?>
  <tr class="<?= $i['status'] === 'new' ? 'strong' : '' ?>">
    <td><a href="<?= e(a('inquiry', ['id' => $i['id']])) ?>"><?= (int) $i['id'] ?></a></td>
    <td><?= e(fmt_date($i['created'], true)) ?></td>
    <td><a href="<?= e(a('inquiry', ['id' => $i['id']])) ?>"><?= e($i['name']) ?></a><?= $i['company'] ? '<br><span class="muted">' . e($i['company']) . '</span>' : '' ?></td>
    <td><?= e($i['email']) ?><br><span class="muted"><?= e($i['phone']) ?></span></td>
    <td><?= (int) $i['items'] ?></td>
    <td><span class="tag s-<?= e($i['status']) ?>"><?= e(status_label($i['status'])) ?></span></td>
    <td><?= $i['mail_sent'] ? 'odesláno' : '<span class="muted" title="E-mail se nepodařilo odeslat – poptávka je uložena zde">neodešlo</span>' ?></td>
  </tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7" class="muted">Žádné poptávky.</td></tr><?php endif; ?>
</tbody></table>
<?= pager($total, $per, $page, 'inquiries', ['status' => $status]) ?>
