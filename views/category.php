<div class="wrap page">
  <?= breadcrumbs(['Katalog' => url('katalog'), $series['name'] => url('katalog/' . $series['slug']), $cat['name'] => '']) ?>
  <div class="layout">
    <?= catalog_sidebar($tree, $series['slug'], $cat['slug']) ?>
    <div class="main-col">
      <div class="title-row"><h1><?= e($cat['name']) ?></h1><?= brand_logo($series) ?></div>
      <?php if ($cat['description']): ?><p class="cat-desc"><?= nl2br(e($cat['description'])) ?></p><?php endif; ?>
      <?php if ($products) { require ROOT . '/views/_listing.php'; } else { ?><p>V této kategorii zatím nejsou žádné produkty.</p><?php } ?>
    </div>
  </div>
</div>
