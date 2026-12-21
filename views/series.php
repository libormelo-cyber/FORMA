<div class="wrap page">
  <?= breadcrumbs(['Katalog' => url('katalog'), $series['name'] => '']) ?>
  <div class="layout">
    <?= catalog_sidebar($tree, $series['slug']) ?>
    <div class="main-col">
      <div class="title-row"><h1><?= e($series['name']) ?></h1><?= brand_logo($series) ?></div>
      <?php if ($series['tagline']): ?><p class="lead-sm"><?= e($series['tagline']) ?></p><?php endif; ?>
      <?php if ($series['description']): ?><p><?= nl2br(e($series['description'])) ?></p><?php endif; ?>
      <div class="chips"><?php foreach ($cats as $c): ?>
        <a class="chip" href="<?= e(url('katalog/' . $series['slug'] . '/' . $c['slug'])) ?>"><?= e($c['name']) ?> <span><?= (int) $c['cnt'] ?></span></a>
      <?php endforeach; ?></div>
      <?php if ($products) { require ROOT . '/views/_listing.php'; } ?>
    </div>
  </div>
</div>
