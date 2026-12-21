<?php
// Výpis produktů: filtry + karty nebo tabulka pro hromadnou poptávku. Očekává $products.
$filters = ['vrstvy' => ['Vrstvy', 'Počet vrstev'], 'slozeni' => ['Složení', 'Složení'], 'barva' => ['Barva', 'Barva']];
$maps = array_map(fn($p) => param_map($p['params']), $products);
$size = function (array $m): string {
    return str_replace('x', '×', $m['Návin'] ?? $m['Rozměr'] ?? '');
};
?>
<div class="listing">
  <div class="toolbar">
    <div class="filter-groups">
    <?php foreach ($filters as $key => [$label, $param]):
        $values = array_values(array_unique(array_filter(array_map(fn($m) => $m[$param] ?? '', $maps))));
        sort($values);
        if (count($values) < 2 || count($values) > 8) { continue; } ?>
      <div class="filter" role="group" aria-label="<?= e($label) ?>"><span><?= e($label) ?></span>
        <?php foreach ($values as $v): ?><button type="button" class="chip" data-filter="<?= e($key) ?>" data-value="<?= e($v) ?>" aria-pressed="false"><?= e($v) ?></button><?php endforeach; ?>
      </div>
    <?php endforeach; ?>
    </div>
    <div class="view-switch" role="group" aria-label="Zobrazení">
      <button type="button" data-view="grid" aria-pressed="true">▦ Karty</button>
      <button type="button" data-view="table" aria-pressed="false">☰ Tabulka</button>
    </div>
  </div>
  <p class="muted count"><span class="count-n"><?= plural(count($products), 'produkt', 'produkty', 'produktů') ?></span></p>

  <div class="grid product-grid view-grid"><?php foreach ($products as $p) { echo product_card($p, $p['series_name'] ?? ''); } ?></div>

  <form class="view-table" method="post" action="<?= e(url('kosik/hromadne')) ?>" hidden>
    <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI'] ?? '/') ?>">
    <div class="table-scroll">
    <table class="bulk">
      <thead><tr><th>Produkt</th><th>Kód</th><th>Vrstvy</th><th>Návin / rozměr</th><th>Ks v balení</th><th>Bal. na paletě</th><th>Poptat (bal.)</th></tr></thead>
      <tbody>
      <?php foreach ($products as $i => $p): $m = $maps[$i]; ?>
        <tr data-vrstvy="<?= e($m['Počet vrstev'] ?? '') ?>" data-barva="<?= e($m['Barva'] ?? '') ?>" data-slozeni="<?= e($m['Složení'] ?? '') ?>">
          <td><a class="row-name" href="<?= e(url('produkt/' . $p['slug'])) ?>"><img src="<?= e(img_url($p['image'])) ?>" alt="" loading="lazy" width="56" height="56"><?= e($p['name']) ?></a></td>
          <td><?= e($p['code']) ?: '–' ?></td>
          <td><?= e($m['Počet vrstev'] ?? '–') ?></td>
          <td><?= e($size($m)) ?: '–' ?></td>
          <td><?= e($m['Kusů v balení'] ?? $m['Rolí v balení'] ?? '–') ?></td>
          <td><?= e($m['Balení na paletě'] ?? '–') ?></td>
          <td><input type="number" name="qty_all[<?= (int) $p['id'] ?>]" min="0" max="99999" inputmode="numeric" placeholder="0" aria-label="Množství: <?= e($p['name']) ?>"></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <div class="bulk-bar"><button class="btn" type="submit">Přidat vyplněné do poptávky</button></div>
  </form>
</div>
