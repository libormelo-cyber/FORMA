<div class="wrap page">
  <?= breadcrumbs(['Katalog' => url('katalog'), $types[$typ][0] => '']) ?>
  <div class="layout">
    <?= catalog_sidebar($tree) ?>
    <div class="main-col">
      <h1><?= e($types[$typ][0]) ?></h1>
      <div class="chips"><?php foreach ($types as $k => [$label]): ?>
        <a class="chip <?= $k === $typ ? 'on' : '' ?>" href="<?= e(url('katalog') . '?typ=' . $k) ?>"><?= e($label) ?></a>
      <?php endforeach; ?></div>
      <?php require ROOT . '/views/_listing.php'; ?>
    </div>
  </div>
</div>
