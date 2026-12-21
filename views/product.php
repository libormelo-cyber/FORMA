<?php
$m = param_map($p['params']);
$perPack = int_param($m, 'Kusů v balení') ?: int_param($m, 'Rolí v balení');
$perPallet = int_param($m, 'Balení na paletě');
$tiles = [];
foreach (['Počet vrstev' => 'vrstvy', 'Návin' => 'návin', 'Rozměr' => 'rozměr', 'Kusů v balení' => 'kusů v balení', 'Rolí v balení' => 'rolí v balení', 'Balení v pytli' => 'balení v pytli', 'Balení na paletě' => 'balení na paletě'] as $k => $label) {
    if (isset($m[$k])) {
        $tiles[$label] = str_replace('x', '×', $m[$k]);
    }
}
?>
<div class="wrap page">
  <?= breadcrumbs(['Katalog' => url('katalog'), $p['series_name'] => url('katalog/' . $p['series_slug']),
      $p['cat_name'] => url('katalog/' . $p['series_slug'] . '/' . $p['cat_slug']), $p['name'] => '']) ?>
  <div class="detail">
    <div class="detail-img">
      <button type="button" class="zoom" data-zoom="<?= e(img_url($p['image'])) ?>" aria-label="Zvětšit obrázek">
        <img src="<?= e(img_url($p['image'])) ?>" alt="<?= e($p['name']) ?>" width="900" height="900">
      </button>
    </div>
    <div>
      <?= brand_logo(['slug' => $p['series_slug'], 'name' => $p['series_name']]) ?>
      <h1><?= e($p['name']) ?></h1>
      <p class="muted small"><?php if ($p['code']): ?>Kód výrobku <strong><?= e($p['code']) ?></strong> · <?php endif; ?><?= e($p['cat_name']) ?><?php if ($p['manufacturer']): ?> · Výrobce <?= e($p['manufacturer']) ?><?php endif; ?></p>
      <?php if ($p['description']): ?><p class="lead-sm"><?= nl2br(e($p['description'])) ?></p><?php endif; ?>

      <?php if ($tiles): ?><div class="tiles"><?php foreach ($tiles as $label => $v): ?><div><b><?= e($v) ?></b><span><?= e($label) ?></span></div><?php endforeach; ?></div><?php endif; ?>

      <form method="post" action="<?= e(url('kosik/pridat')) ?>" class="order add-form" data-pack="<?= $perPack ?>" data-pallet="<?= $perPallet ?>">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
        <div class="order-row">
          <div class="stepper">
            <button type="button" data-step="-1" aria-label="Ubrat">−</button>
            <input type="number" name="qty" value="1" min="1" max="99999" inputmode="numeric" aria-label="Počet balení">
            <button type="button" data-step="1" aria-label="Přidat">+</button>
          </div>
          <button class="btn" type="submit">Přidat do poptávky</button>
        </div>
        <?php if ($perPallet): ?><button type="button" class="link" data-pallet-add>+ celá paleta (<?= $perPallet ?> bal.)</button><?php endif; ?>
        <div class="calc" aria-live="polite"></div>
      </form>
      <ul class="usp-mini"><li>Skladem k odběru</li><li>Doprava zdarma až k vám</li><li>Cenovou nabídku pošleme na míru</li></ul>
    </div>
  </div>

  <?php if ($m): ?>
    <h2>Technické parametry</h2>
    <table class="params"><?php foreach ($m as $k => $v): ?><tr><th><?= e($k) ?></th><td><?= e($v) ?></td></tr><?php endforeach; ?></table>
  <?php endif; ?>
  <?php if ($related): ?>
    <h2>Další produkty z kategorie</h2>
    <div class="pgrid"><?php foreach ($related as $r) { echo product_card($r); } ?></div>
  <?php endif; ?>
</div>
