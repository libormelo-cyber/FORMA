<?php
/** Jeden přehledný katalog. Čeká: $products, $types, $series, $pre (předvolené filtry), $heading, $intro, $downloads. */
$typeOfCat = [];
foreach ($types as $k => [$label, $ico, $slugs]) {
    foreach ($slugs as $s) {
        $typeOfCat[$s] = $k;
    }
}
$items = [];
foreach ($products as $p) {
    $m = param_map($p['params']);
    $mat = mb_strtolower($m['Složení'] ?? '');
    $p['f'] = [
        'typ' => $typeOfCat[$p['cat_slug']] ?? 'ostatni',
        'znacka' => $p['series_slug'],
        'kategorie' => $p['cat_slug'],
        'material' => str_starts_with($mat, 'celul') ? 'celuloza' : (str_starts_with($mat, 'recykl') ? 'recykl' : ''),
        'vrstvy' => (string) (int) ($m['Počet vrstev'] ?? 0),
    ];
    $p['visible'] = true;
    foreach (['typ', 'znacka', 'kategorie', 'material', 'vrstvy'] as $k) {
        if ($pre[$k] !== '' && $pre[$k] !== $p['f'][$k]) {
            $p['visible'] = false;
        }
    }
    if ($pre['q'] !== '' && !str_contains(slugify($p['name'] . ' ' . $p['code'] . ' ' . $p['series_name'] . ' ' . $p['cat_name']), slugify($pre['q']))) {
        $p['visible'] = false;
    }
    $items[] = $p;
}
$groups = [];
foreach ($types + ['ostatni' => ['Ostatní', '', []]] as $k => [$label]) {
    $in = array_values(array_filter($items, fn($p) => $p['f']['typ'] === $k));
    if ($in) {
        $groups[$k] = [$label, $in];
    }
}
$brands = [];
foreach ($series as $s) {
    $brands[$s['slug']] = $s['name'];
}
$facets = [
    'typ' => ['Druh výrobku', array_map(fn($g) => $g[0], $groups)],
    'znacka' => ['Značka', $brands],
    'material' => ['Materiál', ['celuloza' => 'Celulóza (bílý)', 'recykl' => 'Recykl (úsporný)']],
    'vrstvy' => ['Počet vrstev', ['1' => '1 vrstva', '2' => '2 vrstvy', '3' => '3 vrstvy', '4' => '4 vrstvy']],
];
$count = function (string $k, string $v) use ($items): int {
    return count(array_filter($items, fn($p) => $p['f'][$k] === $v));
};
$shown = count(array_filter($items, fn($p) => $p['visible']));
?>
<div class="explorer" data-kategorie="<?= e($pre['kategorie']) ?>">
  <section class="ex-hero"><div class="wrap">
    <h1><?= e($heading) ?></h1>
    <?php if ($intro !== ''): ?><p class="ex-intro"><?= e($intro) ?></p><?php endif; ?>
    <form class="ex-search" action="<?= e(url('katalog')) ?>" method="get" role="search">
      <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM20 20l-4-4"/></svg>
      <input type="search" name="q" value="<?= e($pre['q']) ?>" placeholder="Hledejte název nebo kód, např. jumbo 280" aria-label="Hledat v katalogu" autocomplete="off">
    </form>
  </div></section>

  <div class="wrap">
    <div class="ex-types" role="group" aria-label="Druh výrobku">
      <button type="button" class="ex-type" data-type="" aria-pressed="<?= $pre['typ'] === '' ? 'true' : 'false' ?>">
        <span class="ex-all" aria-hidden="true"><i></i><i></i><i></i><i></i></span><b>Vše</b><small><?= count($items) ?></small>
      </button>
      <?php foreach ($groups as $k => [$label, $in]): $ico = $types[$k][1] ?? ''; ?>
      <button type="button" class="ex-type" data-type="<?= e($k) ?>" aria-pressed="<?= $pre['typ'] === $k ? 'true' : 'false' ?>">
        <?php if ($ico): ?><img src="<?= e(asset('img/brand/ico-' . $ico . '.png')) ?>" alt="" width="177" height="178"><?php endif; ?><b><?= e($label) ?></b><small><?= count($in) ?></small>
      </button>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="ex-tools"><div class="wrap ex-bar">
    <button type="button" class="ex-filter-btn" aria-controls="filtry">Filtry</button>
    <div class="filters-panel" id="filtry" aria-label="Filtry">
      <div class="fp-head"><strong>Filtry</strong><button type="button" class="fp-close">Zavřít</button></div>
      <?php foreach ($facets as $key => [$title_, $options]): ?>
      <details class="facet facet-<?= e($key) ?>">
        <summary><?= e($title_) ?><i></i></summary>
        <div class="facet-pop">
        <?php foreach ($options as $v => $label): $v = (string) $v; $c = $count($key, $v); if (!$c) { continue; } ?>
          <label><input type="checkbox" data-facet="<?= e($key) ?>" value="<?= e($v) ?>"<?= $pre[$key] === $v ? ' checked' : '' ?>><span><?= e($label) ?></span><em><?= $c ?></em></label>
        <?php endforeach; ?>
        </div>
      </details>
      <?php endforeach; ?>
      <button type="button" class="btn fp-apply">Zobrazit <span class="n"><?= $shown ?></span></button>
    </div>
    <p class="ex-count" aria-live="polite"><strong class="n"><?= $shown ?></strong> <span class="w">produktů</span></p>
    <label class="ex-sort"><span class="sr">Řazení</span>
      <select>
        <option value="">Doporučené pořadí</option>
        <option value="name">Podle názvu</option>
        <option value="size">Největší návin</option>
        <option value="ply">Nejvíce vrstev</option>
      </select>
    </label>
    <div class="view-switch" role="group" aria-label="Zobrazení">
      <button type="button" data-view="grid" aria-pressed="true">Karty</button>
      <button type="button" data-view="list" aria-pressed="false">Řádky</button>
    </div>
  </div></div>

  <div class="wrap page">
    <div class="ex-main">
      <div class="active-filters"></div>

      <div class="ex-results">
      <?php foreach ($groups as $k => [$label, $in]): ?>
        <section class="group" data-group="<?= e($k) ?>"<?= array_filter($in, fn($p) => $p['visible']) ? '' : ' hidden' ?>>
          <h2><?= e($label) ?> <span></span></h2>
          <div class="pgrid"><?php foreach ($in as $p) { echo product_card($p, $p['series_name'], $p['f'], !$p['visible']); } ?></div>
        </section>
      <?php endforeach; ?>
      </div>
      <div class="ex-empty"<?= $shown ? ' hidden' : '' ?>>
        <p><strong>Tomu neodpovídá žádný produkt.</strong><br>Zkuste ubrat některý filtr nebo <a href="<?= e(url('kontakt')) ?>">nám napište</a>.</p>
        <button type="button" class="btn ex-reset">Zrušit všechny filtry</button>
      </div>

      <?php if ($downloads): ?>
        <h2 class="mt" id="ke-stazeni">Katalogy v PDF</h2>
        <?= download_cards($downloads) ?>
      <?php endif; ?>
    </div>
  </div>
  <a class="ex-cart" href="<?= e(url('poptavka')) ?>"<?= cart_count() ? '' : ' hidden' ?>>Otevřít poptávku <span class="n"><?= cart_count() ?></span></a>
</div>
