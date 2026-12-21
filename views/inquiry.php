<div class="wrap page">
  <?= breadcrumbs(['Poptávka' => '']) ?>
  <div class="form-head">
    <h1>Poptávka</h1>
    <ol class="steps"><li class="on"><b>1</b>Produkty</li><li class="on"><b>2</b>Vaše údaje</li><li><b>3</b>Hotovo</li></ol>
  </div>
  <div class="inq">
    <div>
      <section class="box">
        <h2>Vybrané produkty</h2>
        <?php if ($items): ?>
        <form method="post" action="<?= e(url('kosik/upravit')) ?>" class="cart-form">
          <?= csrf_field() ?>
          <ul class="citems">
          <?php $pallets = 0.0; $packs = 0; foreach ($items as $it): $packs += $it['qty']; $pp = int_param(param_map($it['params']), 'Balení na paletě'); if ($pp) { $pallets += $it['qty'] / $pp; } ?>
            <li data-pallet="<?= $pp ?>">
              <a class="ci-img" href="<?= e(url('produkt/' . $it['slug'])) ?>"><img src="<?= e(img_url($it['image'])) ?>" alt="" width="72" height="72"></a>
              <div class="ci-name"><a href="<?= e(url('produkt/' . $it['slug'])) ?>"><?= e($it['name']) ?></a><?php if ($it['code']): ?><small class="muted">kód <?= e($it['code']) ?></small><?php endif; ?></div>
              <div class="stepper sm">
                <button type="button" data-qty="-1" aria-label="Ubrat">−</button>
                <input type="number" name="qty_all[<?= (int) $it['id'] ?>]" value="<?= (int) $it['qty'] ?>" min="1" max="99999" inputmode="numeric" aria-label="Množství: <?= e($it['name']) ?>">
                <button type="button" data-qty="1" aria-label="Přidat">+</button>
              </div>
              <span class="ci-unit muted"><?= e($it['unit'] ?: 'ks') ?></span>
              <button class="ci-del" type="submit" formaction="<?= e(url('kosik/odebrat')) ?>" name="id" value="<?= (int) $it['id'] ?>" aria-label="Odebrat <?= e($it['name']) ?>">×</button>
            </li>
          <?php endforeach; ?>
          </ul>
          <div class="cart-foot">
            <a href="<?= e(url('katalog')) ?>">+ Přidat další produkty</a>
            <noscript><button class="btn btn-ghost btn-sm" type="submit">Přepočítat</button></noscript>
          </div>
        </form>
        <?php else: ?>
          <div class="empty"><p>Zatím jste nevybrali žádný produkt.</p><a class="btn btn-ghost" href="<?= e(url('katalog')) ?>">Vybrat v katalogu</a><p class="muted small">Nebo nám níže rovnou napište, co potřebujete.</p></div>
        <?php endif; ?>
      </section>

      <form method="post" action="<?= e(url('poptavka')) ?>" class="form box smart" novalidate>
        <?= csrf_field() ?>
        <?php $msgLabel = 'Poznámka (místo dodání, zvláštní požadavky)'; $isInquiry = true; require ROOT . '/views/_form_fields.php'; ?>
        <button class="btn btn-wide" type="submit">Odeslat nezávaznou poptávku</button>
      </form>
    </div>

    <aside class="inq-side">
      <?php if ($items): ?>
      <div class="box sum"><h3>Souhrn</h3>
        <dl><dt>Produktů</dt><dd><?= count($items) ?></dd><dt>Balení celkem</dt><dd data-sum="packs"><?= (int) $packs ?></dd><dt>Přibližně palet</dt><dd data-sum="pallets"><?= $pallets >= 0.1 ? number_format($pallets, 1, ',', ' ') : '–' ?></dd></dl>
      </div>
      <?php endif; ?>
      <div class="box"><h3>Co bude dál</h3>
        <ol class="next"><li>Poptávku dostane náš odbyt.</li><li>Připravíme cenu a termín dodání.</li><li>Ozveme se vám a domluvíme zbytek.</li></ol>
      </div>
      <div class="box person"><h3>Raději zavoláte?</h3>
        <p><strong><?= e(setting('sales_name')) ?></strong><br><span class="muted">odbyt</span></p>
        <a class="btn btn-wide btn-ghost" href="tel:<?= e(preg_replace('~\s+~', '', setting('sales_phone'))) ?>"><?= e(setting('sales_phone')) ?></a>
      </div>
    </aside>
  </div>
</div>
