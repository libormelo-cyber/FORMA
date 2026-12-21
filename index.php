<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

function render(string $view, array $vars = [], int $status = 200): never
{
    http_response_code($status);
    require_once ROOT . '/views/_helpers.php';
    extract($vars);
    $flash = flash_pull();
    ob_start();
    require ROOT . '/views/' . $view . '.php';
    $content = ob_get_clean();
    require ROOT . '/views/layout.php';
    exit;
}

function not_found(): never
{
    render('404', ['title' => 'Stránka nenalezena'], 404);
}

/** Pomocné dotazy */
function all_series(): array
{
    return q_all('SELECT * FROM series WHERE active = 1 ORDER BY sort, id');
}
function categories_of(int $seriesId): array
{
    return q_all('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.active = 1) AS cnt
                  FROM categories c WHERE c.series_id = ? AND c.active = 1 ORDER BY c.sort, c.id', [$seriesId]);
}
function menu_tree(): array
{
    $tree = [];
    foreach (all_series() as $s) {
        $s['cats'] = categories_of((int) $s['id']);
        $tree[] = $s;
    }
    return $tree;
}
function product_by_slug(string $slug): ?array
{
    return q_one('SELECT p.*, c.slug AS cat_slug, c.name AS cat_name, s.slug AS series_slug, s.name AS series_name
                  FROM products p JOIN categories c ON c.id = p.category_id JOIN series s ON s.id = c.series_id
                  WHERE p.slug = ? AND p.active = 1', [$slug]);
}
function product_types(): array
{
    return [
        'jumbo' => ['Toaletní papír do zásobníku', 'zasobnik', ['toaletni-papir-do-zasobniku']],
        'toaletni' => ['Toaletní papír', 'toaletni', ['toaletni-papir-malo-spotrebitelsky']],
        'na-roli' => ['Ručníky na roli', 'naroli', ['rucniky-na-roli-midi-max']],
        'zz' => ['Skládané ručníky ZZ', 'zz', ['rucniky-zz-25x23', 'rucniky-zz-22x23', 'rucniky-zz-21x23']],
        'prumyslove' => ['Průmyslové role', 'prumyslove', ['prumyslove-role']],
        'kuchynske' => ['Kuchyňské role', 'kuchynske', ['kuchynske-role']],
        'kapesniky' => ['Kapesníky', 'kapesniky', ['papirove-kapesniky', 'papirove-kapesniky-v-krabicce']],
        'ubrousky' => ['Ubrousky', 'ubrousky', ['ubrousky']],
        'domacnosti' => ['Pro domácnosti', 'domacnosti', ['karen-pro-domacnosti']],
    ];
}
function products_of_type(array $slugs): array
{
    $in = implode(',', array_fill(0, count($slugs), '?'));
    return q_all("SELECT p.*, c.name AS cat_name, s.name AS series_name FROM products p JOIN categories c ON c.id = p.category_id
                  JOIN series s ON s.id = c.series_id WHERE c.slug IN ($in) AND p.active = 1 AND c.active = 1 AND s.active = 1 ORDER BY s.sort, c.sort, p.sort", $slugs);
}
function product_url(array $p): string
{
    return url('produkt/' . $p['slug']);
}

$path = trim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$b = trim(base(), '/');
if ($b !== '' && str_starts_with($path, $b)) {
    $path = trim(substr($path, strlen($b)), '/');
}
$parts = $path === '' ? [] : explode('/', $path);
$method = $_SERVER['REQUEST_METHOD'];
$seg0 = $parts[0] ?? '';

// ---------------- Úvod ----------------
if ($path === '') {
    $counts = [];
    $byType = [];
    foreach (product_types() as $key => [$label, , $slugs]) {
        $list = products_of_type($slugs);
        $counts[$key] = count($list);
        // do výlohy dva různé kousky z každého druhu (první a prostřední)
        $withImg = array_values(array_filter($list, fn($p) => !empty($p['image'])));
        foreach (array_unique([0, intdiv(count($withImg), 2)]) as $i) {
            if (isset($withImg[$i])) {
                $byType[$key][] = $withImg[$i] + ['type_label' => $label];
            }
        }
    }
    $showcase = [];
    foreach ([0, 1] as $round) {
        foreach ($byType as $picked) {
            if (isset($picked[$round])) {
                $showcase[] = $picked[$round];
            }
        }
    }
    $suggest = [];
    foreach (product_types() as [, , $slugs]) {
        foreach (products_of_type($slugs) as $p) {
            $suggest[] = ['n' => $p['name'], 'c' => (string) $p['code'], 'u' => url('produkt/' . $p['slug']), 'i' => img_url($p['image'])];
        }
    }
    render('home', [
        'suggest' => $suggest,
        'showcase' => $showcase,
        'counts' => $counts,
        'title' => setting('company_name') . ' – ' . setting('company_tagline'),
        'series' => all_series(),
        'types' => product_types(),
        'downloads' => q_all('SELECT * FROM downloads ORDER BY sort, id'),
        'total' => (int) q_val('SELECT COUNT(*) FROM products WHERE active = 1'),
        'featured' => q_all('SELECT p.*, c.name AS cat_name FROM products p JOIN categories c ON c.id = p.category_id
                             WHERE p.active = 1 AND p.featured = 1 ORDER BY p.sort LIMIT 8'),
        'news' => q_all('SELECT * FROM news WHERE active = 1 AND published_at <= ? ORDER BY published_at DESC LIMIT 3', [date('Y-m-d H:i:s')]),
        'home' => true,
    ]);
}

// ---------------- Katalog ----------------
if ($seg0 === 'katalog') {
    // starý formát /katalog/<produkt>-detail -> 301
    if (count($parts) === 2 && str_ends_with($parts[1], '-detail')) {
        $p = product_by_slug(substr($parts[1], 0, -7));
        $p ? redirect(product_url($p), 301) : not_found();
    }
    $types = product_types();
    $pre = ['typ' => '', 'znacka' => '', 'kategorie' => '', 'material' => '', 'vrstvy' => '', 'q' => ''];
    foreach (['typ', 'znacka', 'material', 'vrstvy', 'q'] as $k) {
        $v = is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';
        $pre[$k] = str_contains($v, ',') && $k !== 'q' ? '' : mb_substr($v, 0, 80); // více hodnot dořeší skript
    }
    $heading = 'Katalog';
    $intro = 'Vyberte druh, značku nebo napište název. Kliknutím na „Poptat“ si sestavíte poptávku.';
    if (count($parts) > 1) {
        $series = q_one('SELECT * FROM series WHERE slug = ? AND active = 1', [$parts[1]]) ?: not_found();
        $pre['znacka'] = $series['slug'];
        $heading = $series['name'];
        $intro = (string) $series['tagline'];
        if (count($parts) === 3) {
            $cat = q_one('SELECT * FROM categories WHERE series_id = ? AND slug = ? AND active = 1', [$series['id'], $parts[2]]) ?: not_found();
            $pre['kategorie'] = $cat['slug'];
            $heading = $cat['name'];
            $intro = (string) $cat['description'];
        } elseif (count($parts) > 3) {
            not_found();
        }
    } elseif (isset($types[$pre['typ']])) {
        $heading = $types[$pre['typ']][0];
    }
    render('explorer', ['title' => $pre['q'] !== '' ? 'Hledání: ' . $pre['q'] : $heading, 'explorer' => true, 'heading' => $heading, 'intro' => $intro, 'pre' => $pre,
        'types' => $types, 'series' => all_series(), 'downloads' => q_all('SELECT * FROM downloads ORDER BY sort, id'),
        'products' => q_all('SELECT p.*, c.name AS cat_name, c.slug AS cat_slug, s.name AS series_name, s.slug AS series_slug FROM products p
            JOIN categories c ON c.id = p.category_id JOIN series s ON s.id = c.series_id
            WHERE p.active = 1 AND c.active = 1 AND s.active = 1 ORDER BY s.sort, c.sort, p.sort, p.name')]);
}

// ---------------- Produkt ----------------
if ($seg0 === 'produkt' && count($parts) === 2) {
    $p = product_by_slug($parts[1]) ?: not_found();
    $related = q_all('SELECT * FROM products WHERE category_id = ? AND id <> ? AND active = 1 ORDER BY sort LIMIT 4', [$p['category_id'], $p['id']]);
    render('product', ['title' => $p['name'], 'p' => $p, 'related' => $related, 'desc' => $p['perex'] ?: ($p['cat_name'] . ' – ' . $p['series_name'])]);
}

// ---------------- Košík / poptávka ----------------
if ($seg0 === 'kosik' && $method === 'POST') {
    csrf_check();
    $action = $parts[1] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $qty = max(1, min(99999, (int) ($_POST['qty'] ?? 1)));
    $back = (string) ($_POST['back'] ?? '');
    $back = (str_starts_with($back, '/') && !str_starts_with($back, '//')) ? $back : url('poptavka');
    if ($action === 'hromadne') {
        $added = 0;
        foreach ((array) ($_POST['qty_all'] ?? []) as $pid => $n) {
            $n = min(99999, (int) $n);
            if ($n > 0 && q_val('SELECT id FROM products WHERE id = ? AND active = 1', [(int) $pid])) {
                $_SESSION['cart'][(int) $pid] = min(99999, ($_SESSION['cart'][(int) $pid] ?? 0) + $n);
                $added++;
            }
        }
        flash($added ? 'Do poptávky přidáno: ' . plural($added, 'produkt', 'produkty', 'produktů') . '.' : 'Nezadali jste žádné množství.', $added ? 'ok' : 'err');
    } elseif ($action === 'pridat' && q_val('SELECT id FROM products WHERE id = ? AND active = 1', [$id])) {
        $_SESSION['cart'][$id] = ($_SESSION['cart'][$id] ?? 0) + $qty;
        if (($_POST['ajax'] ?? '') === '1') {
            header('Content-Type: application/json');
            exit(json_encode(['ok' => true, 'count' => cart_count()]));
        }
        flash('Produkt byl přidán do poptávky.');
    } elseif ($action === 'upravit') {
        foreach ((array) ($_POST['qty_all'] ?? []) as $pid => $n) {
            $n = (int) $n;
            if ($n < 1) {
                unset($_SESSION['cart'][(int) $pid]);
            } elseif (isset($_SESSION['cart'][(int) $pid])) {
                $_SESSION['cart'][(int) $pid] = min(99999, $n);
            }
        }
        $back = url('poptavka');
    } elseif ($action === 'odebrat') {
        unset($_SESSION['cart'][$id]);
        $back = url('poptavka');
    }
    redirect($back);
}

function inquiry_form_token(): string
{
    $ts = time();
    return $ts . '.' . hash_hmac('sha256', (string) $ts, (string) cfg('secret'));
}
function inquiry_token_age(string $t): ?int
{
    [$ts, $sig] = array_pad(explode('.', $t, 2), 2, '');
    if (!ctype_digit($ts) || !hash_equals(hash_hmac('sha256', $ts, (string) cfg('secret')), $sig)) {
        return null;
    }
    return time() - (int) $ts;
}

/** Zpracuje poptávku/zprávu. Vrací pole chyb (prázdné = uloženo a přesměrováno). */
function handle_inquiry(bool $withCart): array
{
    csrf_check();
    $err = [];
    $f = [];
    foreach (['name', 'company', 'ico', 'email', 'phone', 'message', 'reply_by', 'delivery', 'term'] as $k) {
        $f[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    $f['name'] = mb_substr($f['name'], 0, 160);
    $f['company'] = mb_substr($f['company'], 0, 190);
    $f['ico'] = mb_substr(preg_replace('~[^0-9]~', '', $f['ico']), 0, 12);
    $f['phone'] = mb_substr($f['phone'], 0, 50);
    $f['message'] = mb_substr($f['message'], 0, 4000);
    $_SESSION['old'] = $f;

    // antispam: honeypot + minimální čas vyplnění + limit
    $age = inquiry_token_age((string) ($_POST['_t'] ?? ''));
    if (($_POST['website'] ?? '') !== '' || $age === null || $age < 3 || $age > 86400 * 2) {
        // tichý úspěch pro roboty, uživatel s rychlým vyplněním dostane chybu
        if (($_POST['website'] ?? '') !== '') {
            redirect(url('poptavka/odeslano'));
        }
        $err[] = 'Formulář byl odeslán příliš rychle nebo vypršel. Zkuste to prosím znovu.';
    }
    if ($f['name'] === '') {
        $err['name'] = 'Vyplňte jméno.';
    }
    if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) {
        $err['email'] = 'Zadejte platný e-mail.';
    }
    if ($f['phone'] !== '' && !preg_match('~^[0-9+()\s./-]{5,}$~', $f['phone'])) {
        $err['phone'] = 'Telefon obsahuje neplatné znaky.';
    }
    if (empty($_POST['gdpr'])) {
        $err['gdpr'] = 'Pro odeslání je nutný souhlas se zpracováním údajů.';
    }
    $items = $withCart ? cart_items() : [];
    if ($withCart && !$items && $f['message'] === '') {
        $err[] = 'Poptávka je prázdná – přidejte produkty nebo napište zprávu.';
    }
    if (!$withCart && $f['message'] === '') {
        $err['message'] = 'Napište nám zprávu.';
    }
    $ip = client_ip();
    if (!$err && rate_hit('inq:' . $ip, 5, 3600)) {
        $err[] = 'Z vaší adresy bylo odesláno příliš mnoho poptávek. Zkuste to později nebo nám zavolejte.';
    }
    if ($err) {
        return $err;
    }

    // doplňující volby uložíme do zprávy (jen povolené hodnoty)
    $choices = [
        'reply_by' => ['Jak se ozvat', ['email' => 'e-mailem', 'phone' => 'telefonicky']],
        'delivery' => ['Dodání', ['doprava' => 'doprava k zákazníkovi', 'odber' => 'osobní odběr']],
        'term' => ['Termín', ['brzy' => 'co nejdříve', 'mesic' => 'do měsíce', 'info' => 'jen zjišťuje cenu']],
    ];
    $extra = [];
    foreach ($choices as $k => [$label, $values]) {
        if (($withCart || $k === 'reply_by') && isset($values[$f[$k]])) {
            $extra[] = "$label: " . $values[$f[$k]];
        }
    }
    $message = trim($f['message'] . "\n\n" . implode("\n", $extra));

    $pdo = db();
    $pdo->beginTransaction();
    q('INSERT INTO inquiries (created, name, company, ico, email, phone, message, ip) VALUES (?,?,?,?,?,?,?,?)',
        [date('Y-m-d H:i:s'), $f['name'], $f['company'], $f['ico'], $f['email'], $f['phone'], $message, $ip]);
    $iid = (int) $pdo->lastInsertId();
    foreach ($items as $it) {
        q('INSERT INTO inquiry_items (inquiry_id, product_id, name, qty, unit) VALUES (?,?,?,?,?)', [$iid, $it['id'], $it['name'], $it['qty'], $it['unit']]);
    }
    $pdo->commit();
    rate_add('inq:' . $ip);

    $body = "Nová " . ($withCart ? 'poptávka' : 'zpráva') . " č. $iid z webu\n\nJméno: {$f['name']}\nFirma: {$f['company']}\nIČO: {$f['ico']}\nE-mail: {$f['email']}\nTelefon: {$f['phone']}\n";
    if ($items) {
        $body .= "\nPoptávané produkty:\n";
        foreach ($items as $it) {
            $body .= " - {$it['name']}" . ($it['code'] ? " (kód {$it['code']})" : '') . " × {$it['qty']} {$it['unit']}\n";
        }
    }
    $body .= "\n$message\n";
    $body .= "\nDetail v administraci: " . (($_SERVER['HTTPS'] ?? '') ? 'https' : 'http') . '://' . mail_host() . url('admin/?p=inquiry&id=' . $iid) . "\n";
    $sent = mail_enabled('mail_company')
        && mail_send(setting('inquiry_email', setting('email')), ($withCart ? 'Poptávka' : 'Zpráva') . " z webu č. $iid – {$f['name']}", $body, null, $f['email']);
    q('UPDATE inquiries SET mail_sent = ? WHERE id = ?', [$sent ? 1 : 0, $iid]);
    $confirmed = mail_confirmation($f['email'], $iid, $items, $withCart);
    $_SESSION['done'] = ['number' => $iid, 'email' => $f['email'], 'sent' => $confirmed, 'inquiry' => $withCart];

    unset($_SESSION['old']);
    if ($withCart) {
        unset($_SESSION['cart']);
    }
    redirect(url('poptavka/odeslano'));
}

if ($seg0 === 'poptavka') {
    if (($parts[1] ?? '') === 'odeslano') {
        render('inquiry_done', ['title' => 'Odesláno', 'done' => $_SESSION['done'] ?? []]);
    }
    $errors = [];
    if ($method === 'POST') {
        $errors = handle_inquiry(true);
    }
    render('inquiry', ['title' => 'Poptávka', 'items' => cart_items(), 'errors' => $errors, 'old' => $_SESSION['old'] ?? [], 'token' => inquiry_form_token()]);
}

// ---------------- Doplnění názvu firmy z veřejného rejstříku ARES ----------------
if ($path === 'ares' && $method === 'POST') {
    csrf_check();
    header('Content-Type: application/json; charset=utf-8');
    $ico = preg_replace('~\D~', '', (string) ($_POST['ico'] ?? ''));
    $ip = client_ip();
    if (strlen($ico) !== 8 || rate_hit('ares:' . $ip, 20, 3600)) {
        exit(json_encode(['error' => 'Firmu teď nejde dohledat, vyplňte ji ručně.']));
    }
    rate_add('ares:' . $ip);
    $api = 'https://ares.gov.cz/ekonomicke-subjekty-v-be/rest/ekonomicke-subjekty/' . $ico;
    $raw = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($api);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6, CURLOPT_HTTPHEADER => ['Accept: application/json']]);
        $raw = curl_exec($ch);
    } elseif (ini_get('allow_url_fopen')) {
        $raw = @file_get_contents($api, false, stream_context_create(['http' => ['timeout' => 6, 'header' => 'Accept: application/json']]));
    }
    $data = is_string($raw) ? json_decode($raw, true) : null;
    $name = is_array($data) ? (string) ($data['obchodniJmeno'] ?? '') : '';
    exit(json_encode($name !== '' ? ['name' => $name] : ['error' => 'Firmu jsme nenašli, vyplňte ji ručně.'], JSON_UNESCAPED_UNICODE));
}

// ---------------- Aktuality ----------------
if ($seg0 === 'aktuality') {
    if (count($parts) === 1) {
        render('news_list', ['title' => 'Aktuality', 'news' => q_all('SELECT * FROM news WHERE active = 1 AND published_at <= ? ORDER BY published_at DESC', [date('Y-m-d H:i:s')])]);
    }
    $n = q_one('SELECT * FROM news WHERE slug = ? AND active = 1 AND published_at <= ?', [$parts[1], date('Y-m-d H:i:s')]) ?: not_found();
    render('news_detail', ['title' => $n['title'], 'n' => $n, 'desc' => $n['perex']]);
}

// ---------------- Kontakt ----------------
if ($seg0 === 'kontakt' && count($parts) === 1) {
    $errors = [];
    if ($method === 'POST') {
        $errors = handle_inquiry(false);
    }
    render('contact', ['title' => 'Kontakt', 'errors' => $errors, 'old' => $_SESSION['old'] ?? [], 'token' => inquiry_form_token()]);
}

// ---------------- Technické ----------------
if ($path === 'robots.txt') {
    header('Content-Type: text/plain');
    if (cfg('demo')) {
        exit("User-agent: *\nDisallow: /\n");
    }
    exit("User-agent: *\nDisallow: /admin/\nDisallow: /poptavka\nDisallow: /kosik\n");
}
if ($path === 'sitemap.xml') {
    $host = (($_SERVER['HTTPS'] ?? '') ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '');
    header('Content-Type: application/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    $u = [url('/'), url('katalog'), url('kontakt'), url('aktuality')];
    foreach (q_all('SELECT s.slug a, c.slug b FROM categories c JOIN series s ON s.id = c.series_id WHERE c.active = 1 AND s.active = 1') as $r) {
        $u[] = url("katalog/{$r['a']}/{$r['b']}");
    }
    foreach (q_all('SELECT slug FROM products WHERE active = 1') as $r) {
        $u[] = url('produkt/' . $r['slug']);
    }
    foreach ($u as $l) {
        echo '<url><loc>' . e($host . $l) . '</loc></url>';
    }
    exit('</urlset>');
}

not_found();
