<?php
$tel = fn(string $t): string => preg_replace('~\s+~', '', $t);
$address = implode(', ', lines(setting('address')));
$q = rawurlencode(setting('company_name') . ', ' . str_replace(' – Heřmanice', '', $address));
?>
<section class="page-hero"><div class="wrap">
  <?= breadcrumbs(['Kontakt' => '']) ?>
  <h1>Ozvěte se nám</h1>
  <p class="lead">Poradíme s výběrem, pošleme cenu a domluvíme dopravu.</p>
</div></section>

<div class="wrap page">
  <div class="ccards">
    <div class="ccard main">
      <span class="clabel">Odbyt a objednávky</span>
      <strong><?= e(setting('sales_name')) ?></strong>
      <a class="big" href="tel:<?= e($tel(setting('sales_phone'))) ?>"><?= e(setting('sales_phone')) ?></a>
      <a href="mailto:<?= e(setting('sales_email')) ?>"><?= e(setting('sales_email')) ?></a>
    </div>
    <div class="ccard">
      <span class="clabel">Obecné dotazy</span>
      <strong><?= e(setting('company_name')) ?></strong>
      <a class="big" href="tel:<?= e($tel(setting('phone'))) ?>"><?= e(setting('phone')) ?></a>
      <a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a>
    </div>
    <div class="ccard">
      <span class="clabel">Kde nás najdete</span>
      <strong><?= nl2br(e(setting('address'))) ?></strong>
      <a href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= $q ?>" target="_blank" rel="noopener">Navigovat →</a>
    </div>
  </div>

  <div class="contact-grid">
    <div class="box">
      <h2>Napište nám</h2>
      <form method="post" action="<?= e(url('kontakt')) ?>" class="form smart" novalidate>
        <?= csrf_field() ?>
        <?php $msgLabel = 'S čím vám pomůžeme? *'; $isInquiry = false; require ROOT . '/views/_form_fields.php'; ?>
        <button class="btn btn-wide" type="submit">Odeslat zprávu</button>
      </form>
    </div>
    <div class="side-col">
      <div class="map" data-map="https://maps.google.com/maps?q=<?= $q ?>&amp;z=14&amp;hl=cs&amp;output=embed">
        <div class="map-cover">
          <svg viewBox="0 0 24 24" width="44" height="44" aria-hidden="true"><path fill="currentColor" d="M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/></svg>
          <strong><?= e($address) ?></strong>
          <button type="button" class="btn" data-map-load>Zobrazit mapu</button>
          <small>Po kliknutí se načte mapa od Googlu.</small>
        </div>
      </div>
      <div class="box facts">
        <h3>Firemní údaje</h3>
        <dl><dt>IČ</dt><dd><?= e(setting('ico')) ?></dd><dt>DIČ</dt><dd><?= e(setting('dic')) ?></dd></dl>
        <p class="small muted"><?= e(setting('register')) ?></p>
      </div>
    </div>
  </div>
</div>
