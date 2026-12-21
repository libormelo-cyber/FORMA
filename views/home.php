<?php
// jednopísmenné předložky a spojky nenecháváme na konci řádku
$heroTitle = preg_replace('~(?<=\s|^)([aikosuvzAIKOSUVZ])\s+~u', "$1\u{00A0}", trim(setting('hero_title')));
?>
<section class="hero hero2"><div class="wrap hero-in has-wall">
  <div>
    <p class="hbadge"><i></i> Skladem · od roku 1994 · Ostrava</p>
    <h1><?php
      // jednotlivá slova pro postupné vyjetí, „hygienické zboží“ zvýrazněné
      foreach (preg_split('~[ \t\r\n]+~', $heroTitle, -1, PREG_SPLIT_NO_EMPTY) as $i => $w):
        $mark = (bool) preg_match('~^(hygienick|zbož)~iu', $w);
      ?><span class="hw<?= $mark ? ' mark' : '' ?>"><span style="--i:<?= $i ?>"><?= e($w) ?></span></span> <?php endforeach; ?></h1>
    <p class="lead"><?= e(setting('hero_text')) ?></p>
    <div class="hsearch">
      <form class="hero-search" action="<?= e(url('katalog')) ?>" method="get" role="search">
        <input type="search" name="q" placeholder="Co hledáte? Např. jumbo 280" aria-label="Hledat produkt" autocomplete="off" aria-controls="hsug">
        <button type="submit">Hledat</button>
      </form>
      <div class="hsug" id="hsug" hidden></div>
      <script type="application/json" id="hsug-data"><?= json_encode($suggest, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
    </div>
    <div class="hero-cta">
      <a class="btn" href="<?= e(url('katalog')) ?>">Prohlédnout <?= plural($total, 'produkt', 'produkty', 'produktů') ?></a>
      <a class="btn btn-ghost" href="tel:<?= e(preg_replace('~\s+~', '', setting('sales_phone'))) ?>">Zavolat <?= e(setting('sales_phone')) ?></a>
    </div>
    <ul class="hchecks"><li>Doprava zdarma</li><li>Poptávka bez registrace</li><li>Výroba na míru</li></ul>
  </div>
  <?php if (count($showcase) >= 6):
    $columns = [[], [], []];
    foreach ($showcase as $i => $p) { $columns[$i % 3][] = $p; } ?>
  <div class="wall" aria-label="Ukázka sortimentu">
    <?php foreach ($columns as $c => $items): ?>
    <div class="wall-col c<?= $c + 1 ?>"><div class="wall-track">
      <?php for ($copy = 0; $copy < 2; $copy++): foreach ($items as $p): ?>
        <a class="wcard<?= $copy ? ' dup' : '' ?>" href="<?= e(url('produkt/' . $p['slug'])) ?>"<?= $copy ? ' aria-hidden="true" tabindex="-1"' : '' ?>>
          <img src="<?= e(img_url($p['image'])) ?>" alt="<?= e($p['name']) ?>" width="900" height="900" decoding="async">
          <span><b><?= e($p['type_label']) ?></b><small><?= e($p['name']) ?></small></span>
        </a>
      <?php endforeach; endfor; ?>
    </div></div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
  <nav class="wrap hdock" aria-label="Sortiment">
    <?php $n = 0; foreach ($types as $k => [$label, $ico]): ?>
    <a href="<?= e(url('katalog') . '?typ=' . $k) ?>" style="--i:<?= $n++ ?>">
      <img src="<?= e(asset('img/brand/ico-' . $ico . '.png')) ?>" alt="" width="177" height="178">
      <b><?= e($label) ?></b><?php if (!empty($counts[$k])): ?><small><?= plural($counts[$k], 'produkt', 'produkty', 'produktů') ?></small><?php endif; ?>
    </a>
    <?php endforeach; ?>
  </nav>
  <svg class="wave" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true"><path class="w1" d="M0 46c240 46 480 46 720 8s480-44 720 2v34H0z"/><path class="w2" d="M0 62c240-34 480-34 720 2s480 34 720-6v32H0z"/></svg>
</section>

<section class="stats-strip"><div class="wrap">
  <div><strong data-to="1994" data-from="1960">1994</strong><span>od tohoto roku na trhu</span></div>
  <div><strong data-to="<?= (int) $total ?>"><?= (int) $total ?></strong><span>produktů v online katalogu</span></div>
  <div><strong data-to="<?= count($series) ?>"><?= count($series) ?></strong><span>značek v nabídce</span></div>
  <div><strong data-to="9">9</strong><span>druhů sortimentu</span></div>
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
  <div class="marquee">
    <div class="track">
    <?php for ($copy = 0; $copy < 2; $copy++): foreach ($series as $br): ?>
      <a href="<?= e(url('katalog/' . $br['slug'])) ?>" title="<?= e($br['tagline']) ?>"<?= $copy ? ' class="dup" aria-hidden="true" tabindex="-1"' : '' ?>><?= brand_logo($br) ?></a>
    <?php endforeach; endfor; ?>
    </div>
  </div>
</div></section>

<section class="section"><div class="wrap">
  <div class="sec-head"><h2>Jak u nás poptáte</h2></div>
  <ol class="how">
    <li><b>1</b><h3>Vyberte zboží</h3><p>V katalogu si naklikáte produkty a počet balení.</p></li>
    <li><b>2</b><h3>Odešlete poptávku</h3><p>Stačí jméno a e-mail. Bez registrace a nezávazně.</p></li>
    <li><b>3</b><h3>Dostanete nabídku</h3><p>Ozveme se s cenou a termínem a domluvíme dopravu.</p></li>
  </ol>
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
