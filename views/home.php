<section class="hero"><div class="wrap hero-in">
  <div>
    <p class="eyebrow">Velkoobchod s papírovým zbožím · Ostrava · od roku 1994</p>
    <h1><?= e(setting('hero_title')) ?></h1>
    <p class="lead"><?= e(setting('hero_text')) ?></p>
    <div class="hero-cta">
      <a class="btn" href="<?= e(url('katalog')) ?>">Prohlédnout <?= plural($total, 'produkt', 'produkty', 'produktů') ?></a>
      <a class="btn btn-ghost" href="<?= e(url('kontakt')) ?>">Kontaktovat odbyt</a>
    </div>
    <form class="hero-search" action="<?= e(url('katalog')) ?>" method="get" role="search">
      <input type="search" name="q" placeholder="Název nebo kód výrobku…" aria-label="Hledat produkt">
      <button type="submit">Hledat</button>
    </form>
  </div>
  <?php if (count($featured) >= 3): ?>
  <div class="hero-shots">
    <?php foreach (array_slice($featured, 0, 3) as $i => $p): ?>
      <a class="shot s<?= $i + 1 ?>" href="<?= e(url('produkt/' . $p['slug'])) ?>"><img src="<?= e(img_url($p['image'])) ?>" alt="<?= e($p['name']) ?>" width="900" height="900"></a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div></section>

<section class="section tight"><div class="wrap">
  <div class="type-grid">
  <?php foreach ($types as $k => [$label, $ico]): ?>
    <a class="type" href="<?= e(url('katalog') . '?typ=' . $k) ?>"><img src="<?= e(asset('img/brand/ico-' . $ico . '.png')) ?>" alt="" width="177" height="178"><span><?= e($label) ?></span></a>
  <?php endforeach; ?>
  </div>
</div></section>

<?php if ($featured): ?>
<section class="section alt"><div class="wrap">
  <div class="sec-head"><h2>Vybrané produkty</h2><a href="<?= e(url('katalog')) ?>">Celý katalog →</a></div>
  <div class="pgrid">
    <?php foreach ($featured as $p) { echo product_card($p, $p['cat_name']); } ?>
  </div>
</div></section>
<?php endif; ?>

<section class="section"><div class="wrap">
  <div class="sec-head"><h2>Značky, které dodáváme</h2></div>
  <div class="brands">
  <?php foreach ($series as $s): ?><a href="<?= e(url('katalog/' . $s['slug'])) ?>" title="<?= e($s['tagline']) ?>"><?= brand_logo($s) ?></a><?php endforeach; ?>
  </div>
</div></section>

<section class="section alt"><div class="wrap about">
  <div>
    <h2>Rodinná firma z Ostravy</h2>
    <p class="lead-sm">Od roku 1994 zásobujeme provozovny, prodejny i firmy papírovým hygienickým zbožím.</p>
    <ul class="checks">
    <?php foreach (lines(setting('usp')) as $l): [$t, $d] = array_pad(explode('|', $l, 2), 2, ''); ?>
      <li><strong><?= e($t) ?></strong> <?= e($d) ?></li>
    <?php endforeach; ?>
    </ul>
  </div>
  <div class="photos">
    <?php foreach (['firma' => 'Areál firmy Qualitop', 'auto' => 'Rozvozový vůz Qualitop', 'sklad-1' => 'Sklad', 'sklad-2' => 'Výrobní linka'] as $f => $alt): ?>
      <button type="button" class="zoom" data-zoom="<?= e(asset('img/brand/' . $f . '.jpg')) ?>"><img src="<?= e(asset('img/brand/' . $f . '.jpg')) ?>" alt="<?= e($alt) ?>" loading="lazy" width="1000" height="750"></button>
    <?php endforeach; ?>
  </div>
</div></section>

<?php if ($downloads): ?>
<section class="section"><div class="wrap">
  <div class="sec-head"><h2>Katalogy ke stažení</h2></div>
  <?= download_cards($downloads) ?>
</div></section>
<?php endif; ?>

<section class="cta"><div class="wrap cta-in">
  <div><h2>Potřebujete cenovou nabídku?</h2><p>Vyberte produkty do poptávky a odešlete ji. Ozveme se s cenou a termínem dodání.</p></div>
  <a class="btn btn-light" href="<?= e(url('poptavka')) ?>">Otevřít poptávku</a>
</div></section>

<?php if ($news): ?>
<section class="section"><div class="wrap">
  <div class="sec-head"><h2>Aktuality</h2><a href="<?= e(url('aktuality')) ?>">Všechny aktuality →</a></div>
  <div class="grid news-grid">
  <?php foreach ($news as $n): ?>
    <a class="card news" href="<?= e(url('aktuality/' . $n['slug'])) ?>">
      <?php if ($n['image']): ?><img src="<?= e(img_url($n['image'])) ?>" alt="" loading="lazy"><?php endif; ?>
      <div class="card-body"><div class="muted small"><?= e(fmt_date($n['published_at'])) ?></div><h3><?= e($n['title']) ?></h3><p><?= e($n['perex']) ?></p></div>
    </a>
  <?php endforeach; ?>
  </div>
</div></section>
<?php endif; ?>
