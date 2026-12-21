<!DOCTYPE html>
<html lang="cs">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? setting('company_name')) ?><?= empty($home) ? ' | ' . e(setting('company_name')) : '' ?></title>
<meta name="description" content="<?= e($desc ?? setting('meta_description')) ?>">
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
</head>
<body>
<a class="skip" href="#obsah">Přeskočit na obsah</a>
<div class="topbar"><div class="wrap">
  <span><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></span>
  <span><a href="tel:<?= e(preg_replace('~\s+~', '', setting('phone'))) ?>"><?= e(setting('phone')) ?></a></span>
</div></div>
<header class="header"><div class="wrap head-in">
  <a class="logo" href="<?= e(url('/')) ?>"><img src="<?= e(asset('img/brand/logo.png')) ?>" alt="<?= e(setting('company_name') . ' – ' . setting('company_tagline')) ?>" width="448" height="83"></a>
  <button class="burger" type="button" aria-label="Menu" aria-expanded="false" aria-controls="nav"><span></span><span></span><span></span></button>
  <nav id="nav" class="nav" aria-label="Hlavní navigace">
    <a href="<?= e(url('/')) ?>">Úvod</a>
    <a href="<?= e(url('katalog')) ?>">Katalog</a>
    <a href="<?= e(url('aktuality')) ?>">Aktuality</a>
    <a href="<?= e(url('kontakt')) ?>">Kontakt</a>
    <form class="search" action="<?= e(url('katalog')) ?>" method="get" role="search">
      <input type="search" name="q" placeholder="Hledat produkt…" aria-label="Hledat produkt" value="<?= e($_GET['q'] ?? '') ?>">
      <button type="submit" aria-label="Hledat">⌕</button>
    </form>
    <a class="cart-link" href="<?= e(url('poptavka')) ?>">Poptávka <span class="badge" id="cart-badge"><?= cart_count() ?></span></a>
  </nav>
</div></header>

<?php foreach ($flash as [$ft, $fm]): ?>
  <div class="flash <?= e($ft) ?>" role="status"><div class="wrap"><?= e($fm) ?></div></div>
<?php endforeach; ?>

<main id="obsah"><?= $content ?></main>

<footer class="footer"><div class="wrap foot-grid">
  <div>
    <img class="foot-logo" src="<?= e(asset('img/brand/logo.png')) ?>" alt="Qualitop" width="224" height="42">
    <p><?= e(setting('company_name')) ?><br><?= nl2br(e(setting('address'))) ?></p>
    <p class="small">IČ: <?= e(setting('ico')) ?> · DIČ: <?= e(setting('dic')) ?></p>
  </div>
  <div>
    <h4>Kontakt</h4>
    <p><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a><br><a href="tel:<?= e(preg_replace('~\s+~', '', setting('phone'))) ?>"><?= e(setting('phone')) ?></a></p>
    <h4>Odbyt</h4>
    <p><?= e(setting('sales_name')) ?><br><a href="mailto:<?= e(setting('sales_email')) ?>"><?= e(setting('sales_email')) ?></a><br><?= e(setting('sales_phone')) ?></p>
  </div>
  <div>
    <h4>Web</h4>
    <p><a href="<?= e(url('katalog')) ?>">Katalog</a><br><a href="<?= e(url('poptavka')) ?>">Poptávka</a><br><a href="<?= e(url('aktuality')) ?>">Aktuality</a><br><a href="<?= e(url('kontakt')) ?>">Kontakt</a></p>
  </div>
</div>
<div class="wrap foot-bottom small"><?= e(setting('register')) ?><br>© <?= date('Y') ?> <?= e(setting('company_name')) ?> · <a class="admin-link" href="<?= e(url('admin/')) ?>" rel="nofollow">Správa</a></div>
</footer>
<script src="<?= e(asset('js/ui.js')) ?>" defer></script>
<script src="<?= e(asset('js/motion.js')) ?>" defer></script>
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
<?php if (!empty($explorer)): ?><script src="<?= e(asset('js/catalog.js')) ?>" defer></script><?php endif; ?>
</body>
</html>
