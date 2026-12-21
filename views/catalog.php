<div class="wrap page">
  <?= breadcrumbs(['Katalog' => $term !== '' ? url('katalog') : '']) ?>
  <?php if ($term !== ''): ?>
    <h1>Výsledky hledání: „<?= e($term) ?>“</h1>
    <?php if (!$products): ?><p>Nic jsme nenašli. Zkuste jiný výraz nebo kód výrobku, případně <a href="<?= e(url('kontakt')) ?>">nám napište</a>.</p>
    <?php else: require ROOT . '/views/_listing.php'; endif; ?>
  <?php else: ?>
    <h1>Katalog</h1>
    <h2 class="h3">Podle typu výrobku</h2>
    <div class="type-grid">
    <?php foreach ($types as $k => [$label, $ico]): ?>
      <a class="type" href="<?= e(url('katalog') . '?typ=' . $k) ?>"><img src="<?= e(asset('img/brand/ico-' . $ico . '.png')) ?>" alt="" width="177" height="178" loading="lazy"><span><?= e($label) ?></span></a>
    <?php endforeach; ?>
    </div>
    <h2 class="h3 mt">Podle značky</h2>
    <div class="grid series-grid">
    <?php foreach ($tree as $s): ?>
      <div class="card series-block">
        <a class="brand-box" href="<?= e(url('katalog/' . $s['slug'])) ?>"><?= brand_logo($s) ?></a>
        <span class="muted small"><?= e($s['tagline']) ?></span>
        <ul class="plain"><?php foreach ($s['cats'] as $c): ?>
          <li><a href="<?= e(url('katalog/' . $s['slug'] . '/' . $c['slug'])) ?>"><?= e($c['name']) ?></a> <span class="muted small">(<?= (int) $c['cnt'] ?>)</span></li>
        <?php endforeach; ?></ul>
      </div>
    <?php endforeach; ?>
    </div>
    <?php if ($downloads): ?>
      <h2 class="mt" id="ke-stazeni">Katalogy ke stažení</h2>
      <?= download_cards($downloads) ?>
    <?php endif; ?>
  <?php endif; ?>
</div>
