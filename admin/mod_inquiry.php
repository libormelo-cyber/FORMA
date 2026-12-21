<?php
$id = (int) ($_GET['id'] ?? 0);
$i = q_one('SELECT * FROM inquiries WHERE id = ?', [$id]);
if (!$i) {
    back_with('Poptávka neexistuje.', 'err', a('inquiries'));
}
$self = a('inquiry', ['id' => $id]);
if ($method === 'POST') {
    csrf_check();
    if (($_POST['do'] ?? '') === 'delete') {
        q('DELETE FROM inquiry_items WHERE inquiry_id = ?', [$id]);
        q('DELETE FROM inquiries WHERE id = ?', [$id]);
        back_with('Poptávka byla smazána.', 'ok', a('inquiries'));
    }
    $st = in_array($_POST['status'] ?? '', ['new', 'processing', 'done', 'spam'], true) ? $_POST['status'] : $i['status'];
    q('UPDATE inquiries SET status = ?, note = ? WHERE id = ?', [$st, mb_substr((string) ($_POST['note'] ?? $i['note']), 0, 5000), $id]);
    back_with('Uloženo. Stav poptávky: ' . status_label($st) . '.', 'ok', $self);
}
$items = q_all('SELECT * FROM inquiry_items WHERE inquiry_id = ? ORDER BY id', [$id]);
$body = "Dobrý den,\n\nděkujeme za Vaši poptávku č. $id.\n";
foreach ($items as $it) {
    $body .= "- {$it['name']}: {$it['qty']} {$it['unit']}\n";
}
$body .= "\nS pozdravem\nQualitop s.r.o.";
$mailto = 'mailto:' . rawurlencode($i['email']) . '?subject=' . rawurlencode("Vaše poptávka č. $id – Qualitop") . '&body=' . rawurlencode($body);
$title = 'Poptávka č. ' . $id;
?>
<div class="head"><h1>Poptávka č. <?= $id ?> <span class="tag s-<?= e($i['status']) ?>"><?= e(status_label($i['status'])) ?></span></h1><a class="btn ghost" href="<?= e(a('inquiries')) ?>">← Zpět na poptávky</a></div>
<div class="savebar top">
  <a class="btn big" href="<?= e($mailto) ?>">Napsat e-mail</a>
  <?php if ($i['phone']): ?><a class="btn ghost" href="tel:<?= e(preg_replace('~[^0-9+]~', '', $i['phone'])) ?>"><?= e($i['phone']) ?></a><?php endif; ?>
  <?php foreach (['processing' => 'Začít vyřizovat', 'done' => 'Vyřízeno', 'spam' => 'Je to spam'] as $s => $label): if ($i['status'] === $s) { continue; } ?>
    <form method="post" class="inline" action="<?= e($self) ?>"><?= csrf_field() ?><input type="hidden" name="status" value="<?= $s ?>"><button class="btn ghost" type="submit"><?= e($label) ?></button></form>
  <?php endforeach; ?>
</div>
<div class="two">
  <div class="panel"><h2>Zákazník</h2>
    <dl class="dl">
      <dt>Jméno</dt><dd><?= e($i['name']) ?></dd>
      <dt>Firma</dt><dd><?= e($i['company']) ?: '–' ?></dd>
      <dt>IČO</dt><dd><?= e($i['ico']) ?: '–' ?></dd>
      <dt>E-mail</dt><dd><?= e($i['email']) ?></dd>
      <dt>Telefon</dt><dd><?= e($i['phone']) ?: '–' ?></dd>
      <dt>Přišlo</dt><dd><?= e(fmt_date($i['created'], true)) ?></dd>
    </dl>
    <?php if ($i['message']): ?><h2>Co nám píše</h2><p class="msg"><?= nl2br(e($i['message'])) ?></p><?php endif; ?>
  </div>
  <form method="post" class="panel form" action="<?= e($self) ?>" data-warn><?= csrf_field() ?>
    <h2>Naše poznámka</h2>
    <label><?= hint('Vidí ji jen kolegové v administraci, zákazník ne.') ?><textarea name="note" rows="8" placeholder="např. Volal jsem 3. 1., pošleme nabídku ve čtvrtek."><?= e($i['note']) ?></textarea></label>
    <button class="btn" type="submit">Uložit poznámku</button>
  </form>
</div>
<div class="panel"><h2>Co poptává</h2>
<?php if (!$items): ?><p class="muted">Žádné produkty, jen zpráva.</p><?php else: ?>
<table class="tbl"><thead><tr><th>Produkt</th><th>Množství</th></tr></thead><tbody>
<?php foreach ($items as $it): ?><tr><td><?= e($it['name']) ?></td><td><?= (int) $it['qty'] ?> <?= e($it['unit']) ?></td></tr><?php endforeach; ?>
</tbody></table><?php endif; ?>
</div>
<details class="more"><summary>Chci poptávku smazat</summary><?= delete_form($self, $id, 'tuto poptávku') ?></details>
