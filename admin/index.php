<?php
declare(strict_types=1);
require dirname(__DIR__) . '/inc/bootstrap.php';
require ROOT . '/inc/roles.php';
require __DIR__ . '/help.php';

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; script-src 'self'; frame-ancestors 'self'; form-action 'self'");
ensure_role_column();

function a(string $p = 'dashboard', array $params = []): string
{
    return url('admin/?' . http_build_query(['p' => $p] + $params));
}
function back_with(string $msg, string $type, string $to): never
{
    flash($msg, $type);
    redirect($to);
}
function status_label(string $s): string
{
    return ['new' => 'Nová', 'processing' => 'Vyřizuje se', 'done' => 'Vyřízená', 'spam' => 'Spam'][$s] ?? $s;
}
function pager(int $total, int $per, int $page, string $p, array $params): string
{
    $pages = (int) ceil($total / $per);
    if ($pages <= 1) {
        return '';
    }
    $h = '<div class="pager"><span class="muted">Stránka:</span>';
    for ($i = 1; $i <= $pages; $i++) {
        $h .= $i === $page ? '<strong>' . $i . '</strong>' : '<a href="' . e(a($p, $params + ['page' => $i])) . '">' . $i . '</a>';
    }
    return $h . '</div>';
}
function delete_form(string $action, int $id, string $what): string
{
    return '<form method="post" action="' . e($action) . '" class="inline" data-confirm="Opravdu smazat ' . e($what) . '? Smazané už nejde vrátit.">'
        . csrf_field() . '<input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="' . $id . '">'
        . '<button class="btn danger sm" type="submit">Smazat</button></form>';
}
function hint(string $text): string
{
    return '<span class="hint">' . e($text) . '</span>';
}

$p = (string) ($_GET['p'] ?? 'dashboard');
$method = $_SERVER['REQUEST_METHOD'];

// ---------- Přihlášení ----------
if ($p === 'logout' && $method === 'POST') {
    csrf_check();
    $_SESSION = [];
    session_destroy();
    redirect(url('admin/'));
}

// Uživatele načítáme při každém požadavku – smazání nebo změna role platí okamžitě.
$me = empty($_SESSION['uid']) ? null : q_one('SELECT * FROM users WHERE id = ?', [(int) $_SESSION['uid']]);
if ($me && !hash_equals((string) ($_SESSION['pw'] ?? ''), substr(hash('sha256', $me['pass_hash']), 0, 24))) {
    $me = null; // heslo se mezitím změnilo
}

if (!$me) {
    unset($_SESSION['uid'], $_SESSION['pw']);
    $error = '';
    if ($method === 'POST') {
        csrf_check();
        $ip = client_ip();
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        if (rate_hit('login:' . $ip, 6, 900)) {
            $error = 'Příliš mnoho pokusů. Počkejte 15 minut a zkuste to znovu.';
        } else {
            $u = q_one('SELECT * FROM users WHERE email = ?', [$email]);
            if ($u && password_verify((string) ($_POST['password'] ?? ''), $u['pass_hash'])) {
                session_regenerate_id(true);
                $_SESSION['uid'] = (int) $u['id'];
                $_SESSION['pw'] = substr(hash('sha256', $u['pass_hash']), 0, 24);
                redirect(a());
            }
            rate_add('login:' . $ip);
            $error = 'E-mail nebo heslo nesouhlasí. Zkontrolujte, jestli nemáte zapnutý Caps Lock.';
        }
    }
    ?><!DOCTYPE html><html lang="cs"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Přihlášení | Administrace</title><link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>"></head>
<body class="login"><form method="post" class="login-box" action="<?= e(a('login')) ?>">
<div class="brand">Qualitop <small>správa webu</small></div>
<?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
<?= csrf_field() ?>
<label>Váš e-mail<input type="email" name="email" required autofocus autocomplete="username"></label>
<label>Heslo<input type="password" name="password" required autocomplete="current-password"></label>
<label class="check"><input type="checkbox" data-show-password> Zobrazit heslo</label>
<button class="btn big" type="submit">Přihlásit se</button>
<p class="hint">Zapomněli jste heslo? Správce webu vám ho nastaví nové v sekci Uživatelé.</p>
</form><script src="<?= e(asset('js/admin.js')) ?>" defer></script></body></html><?php
    exit;
}

$role = (string) $me['role'];

// ---------- Stránky a oprávnění ----------
$menu = [
    'dashboard' => 'Přehled', 'inquiries' => 'Poptávky', 'products' => 'Produkty',
    'categories' => 'Značky a kategorie', 'news' => 'Aktuality', 'downloads' => 'Katalogy PDF',
    'settings' => 'Nastavení webu', 'users' => 'Uživatelé', 'account' => 'Můj účet', 'help' => 'Nápověda',
];
if (!isset(PAGE_ROLES[$p])) {
    $p = 'dashboard';
}
if (!can($p, $role)) {
    http_response_code(403);
    flash('Na tuto část nemáte oprávnění. Pokud ji potřebujete, požádejte správce webu.', 'err');
    $p = 'dashboard';
    $method = 'GET';
    $_POST = [];
}

ob_start();
$title = $menu[$p] ?? 'Administrace';
require __DIR__ . '/mod_' . $p . '.php';
$content = ob_get_clean();
$newCount = can('inquiries', $role) ? (int) q_val("SELECT COUNT(*) FROM inquiries WHERE status = 'new'") : 0;
$flash = flash_pull();
$activeNav = ['inquiry' => 'inquiries', 'product' => 'products', 'import' => 'products', 'series_edit' => 'categories', 'cat_edit' => 'categories', 'news_edit' => 'news'][$p] ?? $p;
$groups = [
    '' => ['dashboard'], 'Prodej' => ['inquiries'], 'Katalog' => ['products', 'categories', 'downloads'],
    'Web' => ['news', 'settings'], 'Správa' => ['users', 'account', 'help'],
];
?><!DOCTYPE html>
<html lang="cs"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?> | Správa webu</title>
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>"></head>
<body>
<aside class="side">
  <div class="brand">Qualitop <small>správa webu</small></div>
  <nav>
  <?php foreach ($groups as $heading => $keys): $keys = array_filter($keys, fn($k) => can($k, $role)); if (!$keys) { continue; } ?>
    <?php if ($heading !== ''): ?><h6><?= e($heading) ?></h6><?php endif; ?>
    <?php foreach ($keys as $k): ?>
    <a href="<?= e(a($k)) ?>" class="<?= $activeNav === $k ? 'on' : '' ?>"><?= e($menu[$k]) ?><?= $k === 'inquiries' && $newCount ? ' <span class="pill">' . $newCount . '</span>' : '' ?></a>
    <?php endforeach; ?>
  <?php endforeach; ?>
  </nav>
</aside>
<div class="content">
  <header class="topbar">
    <?php if (can('products', $role)): ?>
    <form class="find" method="get" action="<?= e(url('admin/')) ?>" role="search"><input type="hidden" name="p" value="products"><input type="search" name="q" placeholder="Najít produkt podle názvu nebo kódu" aria-label="Najít produkt"></form>
    <a class="btn" href="<?= e(a('product', ['id' => 0])) ?>">Přidat produkt</a>
    <?php endif; ?>
    <div class="top-right">
      <a href="<?= e(url('/')) ?>" target="_blank" rel="noopener">Zobrazit web</a>
      <div class="who"><?= e($me['name'] ?: $me['email']) ?><small><?= e(ROLES[$role][0] ?? '') ?></small></div>
      <form method="post" action="<?= e(a('logout')) ?>"><?= csrf_field() ?><button type="submit" class="linkbtn">Odhlásit</button></form>
    </div>
  </header>
  <main class="main">
    <?php foreach ($flash as [$ft, $fm]): ?><div class="flash <?= e($ft) ?>" role="status"><?= e($fm) ?></div><?php endforeach; ?>
    <?= help_box($p) ?>
    <?= $content ?>
  </main>
</div>
<script src="<?= e(asset('js/admin.js')) ?>" defer></script>
</body></html>
