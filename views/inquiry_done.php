<div class="wrap page narrow">
  <div class="done">
    <svg class="check-anim" viewBox="0 0 72 72" width="96" height="96" aria-hidden="true"><circle cx="36" cy="36" r="33"/><path d="M21 37l10 10 21-22"/></svg>
    <h1>Děkujeme, máme to</h1>
    <?php if (!empty($done['number'])): ?><p class="ref"><?= $done['inquiry'] ? 'Číslo poptávky' : 'Číslo zprávy' ?> <strong><?= (int) $done['number'] ?></strong></p><?php endif; ?>
    <?php if (!empty($done['sent'])): ?><p>Potvrzení jsme poslali na <strong><?= e($done['email']) ?></strong>. Když ho nevidíte, podívejte se do spamu.</p><?php endif; ?>
    <p>Ozveme se vám co nejdříve. Pokud spěcháte, zavolejte na <a href="tel:<?= e(preg_replace('~\s+~', '', setting('sales_phone'))) ?>"><?= e(setting('sales_phone')) ?></a>.</p>
    <p class="done-cta"><a class="btn" href="<?= e(url('katalog')) ?>">Zpět do katalogu</a> <a class="btn btn-ghost" href="<?= e(url('/')) ?>">Na úvod</a></p>
  </div>
</div>
