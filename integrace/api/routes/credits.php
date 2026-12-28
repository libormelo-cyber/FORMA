<?php
/** @var Router $router */
// Kredity: 1 kredit = 1 Kč, platnost 12 měsíců od připsání (čerpá se nejdřív to, co dřív vyprší),
// po smazání účtu nevyužité kredity propadají. Použití: klient objedná službu (jídelníček, konzultace…),
// trenér ji splní a dostane podíl. Dobíjení zatím ručně správcem po zaplacení (platební brána přibude později).

const CREDIT_VALID_MONTHS = 12;
const CREDIT_PACKS = [300, 600, 1200, 2500];       // nabídka nákupu (v kreditech = Kč); upravitelné v config.php: 'credit_packs'

function credits_tables(): void {
    static $ok = false;
    if ($ok) return;
    db()->exec('CREATE TABLE IF NOT EXISTS credit_grants (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, amount INT UNSIGNED NOT NULL, remaining INT UNSIGNED NOT NULL,
        kind VARCHAR(10) NOT NULL DEFAULT \'purchase\', note VARCHAR(200) NULL, expires_at DATETIME NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY ix_cg_user (user_id, expires_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    db()->exec('CREATE TABLE IF NOT EXISTS credit_ledger (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, delta INT NOT NULL, kind VARCHAR(10) NOT NULL, note VARCHAR(200) NULL,
        order_id INT UNSIGNED NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY ix_cl_user (user_id, id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    db()->exec('CREATE TABLE IF NOT EXISTS credit_services (
        code VARCHAR(24) PRIMARY KEY, name VARCHAR(80) NOT NULL, description VARCHAR(300) NULL, cost INT UNSIGNED NOT NULL, audience VARCHAR(8) NOT NULL DEFAULT \'client\',
        trainer_share_pct TINYINT UNSIGNED NOT NULL DEFAULT 70, active TINYINT NOT NULL DEFAULT 1, sort INT NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    db()->exec('CREATE TABLE IF NOT EXISTS credit_orders (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, buyer_id INT UNSIGNED NOT NULL, trainer_id INT UNSIGNED NULL, service_code VARCHAR(24) NOT NULL, service_name VARCHAR(80) NOT NULL,
        cost INT UNSIGNED NOT NULL, trainer_share_pct TINYINT UNSIGNED NOT NULL DEFAULT 0, status VARCHAR(10) NOT NULL DEFAULT \'open\', note VARCHAR(300) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, done_at DATETIME NULL, KEY ix_co_buyer (buyer_id), KEY ix_co_trainer (trainer_id, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    db()->exec('CREATE TABLE IF NOT EXISTS trainer_earnings (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, trainer_id INT UNSIGNED NOT NULL, order_id INT UNSIGNED NOT NULL, amount_czk INT UNSIGNED NOT NULL,
        status VARCHAR(8) NOT NULL DEFAULT \'pending\', paid_at DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY ux_te_order (order_id), KEY ix_te_trainer (trainer_id, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    if ((int) one('SELECT COUNT(*) n FROM credit_services')['n'] === 0) {
        // výchozí nabídka – ceny a podíl trenéra uprav v administraci (PUT /api/admin/credits/services)
        foreach ([['jidelnicek', 'Jídelníček na míru', 'Trenér ti sestaví jídelníček podle cíle a omezení.', 400, 'client', 70, 1],
                  ['konzultace', 'Konzultace s trenérem (30 min)', 'Online hovor nebo chat o plánu, technice nebo jídle.', 300, 'client', 70, 2],
                  ['video', 'Rozbor techniky z videa', 'Pošli video cviku, trenér ho zkontroluje a napíše doporučení.', 250, 'client', 70, 3],
                  ['uprava_planu', 'Úprava plánu', 'Trenér upraví tvůj týdenní plán podle situace.', 150, 'client', 70, 4]] as [$c, $n, $d, $k, $a, $s, $o])
            q('INSERT IGNORE INTO credit_services (code, name, description, cost, audience, trainer_share_pct, sort) VALUES (?,?,?,?,?,?,?)', [$c, $n, $d, $k, $a, $s, $o]);
    }
    $ok = true;
}

// Prošlé kredity propadnou (zapíše se do historie)
function credits_expire(int $uid): void {
    foreach (all('SELECT id, remaining FROM credit_grants WHERE user_id = ? AND remaining > 0 AND expires_at <= UTC_TIMESTAMP()', [$uid]) as $g) {
        if (q('UPDATE credit_grants SET remaining = 0 WHERE id = ? AND remaining > 0', [$g['id']])->rowCount())
            q("INSERT INTO credit_ledger (user_id, delta, kind, note) VALUES (?,?, 'expire', 'Platnost kreditů vypršela')", [$uid, -(int) $g['remaining']]);
    }
}
function credits_balance(int $uid): int {
    credits_tables(); credits_expire($uid);
    return (int) one('SELECT COALESCE(SUM(remaining),0) n FROM credit_grants WHERE user_id = ? AND expires_at > UTC_TIMESTAMP()', [$uid])['n'];
}
function credits_grant(int $uid, int $amount, string $kind, ?string $note, ?int $orderId = null): void {
    credits_tables();
    q('INSERT INTO credit_grants (user_id, amount, remaining, kind, note, expires_at) VALUES (?,?,?,?,?,?)', [$uid, $amount, $amount, $kind, $note, now_utc('+' . CREDIT_VALID_MONTHS . ' months')]);
    q('INSERT INTO credit_ledger (user_id, delta, kind, note, order_id) VALUES (?,?,?,?,?)', [$uid, $amount, $kind, $note, $orderId]);
}
// Čerpání: nejdřív to, co dřív vyprší. Vrací false, když zůstatek nestačí.
function credits_spend(int $uid, int $amount, string $note, ?int $orderId = null): bool {
    credits_tables(); credits_expire($uid);
    $pdo = db(); $pdo->beginTransaction();
    try {
        $need = $amount;
        foreach (all('SELECT id, remaining FROM credit_grants WHERE user_id = ? AND remaining > 0 AND expires_at > UTC_TIMESTAMP() ORDER BY expires_at, id FOR UPDATE', [$uid]) as $g) {
            if ($need <= 0) break;
            $take = min($need, (int) $g['remaining']);
            q('UPDATE credit_grants SET remaining = remaining - ? WHERE id = ?', [$take, $g['id']]);
            $need -= $take;
        }
        if ($need > 0) { $pdo->rollBack(); return false; }
        q("INSERT INTO credit_ledger (user_id, delta, kind, note, order_id) VALUES (?,?, 'spend', ?, ?)", [$uid, -$amount, $note, $orderId]);
        $pdo->commit();
        return true;
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
}

function credits_state(array $u): array {
    $uid = (int) $u['id'];
    $bal = credits_balance($uid);
    $next = one('SELECT MIN(expires_at) e FROM credit_grants WHERE user_id = ? AND remaining > 0 AND expires_at > UTC_TIMESTAMP()', [$uid])['e'] ?? null;
    $isTrainer = $u['role'] === 'trainer' || is_admin($u);
    $out = [
        'role' => $u['role'], 'balance' => $bal, 'next_expiry' => $next,
        'history' => all('SELECT delta, kind, note, created_at FROM credit_ledger WHERE user_id = ? ORDER BY id DESC LIMIT 40', [$uid]),
        'packs' => CONFIG['credit_packs'] ?? CREDIT_PACKS,
        'topup_text' => CONFIG['credit_topup_text'] ?? 'Dobití zatím provádíme ručně: zaplať převodem nebo fakturou a napiš nám, kredity ti hned připíšeme. Online platba kartou přibude.',
        'services' => array_map(fn ($s) => ['code' => $s['code'], 'name' => $s['name'], 'description' => $s['description'], 'cost' => (int) $s['cost']],
            all("SELECT * FROM credit_services WHERE active = 1 AND audience IN ('client', ?) ORDER BY sort, code", [$u['role'] === 'client' ? 'client' : 'trainer'])),
        'orders' => all('SELECT id, service_name, cost, status, note, created_at, done_at FROM credit_orders WHERE buyer_id = ? ORDER BY id DESC LIMIT 30', [$uid]),
        'valid_months' => CREDIT_VALID_MONTHS,
    ];
    if ($isTrainer) {
        $out['trainer_orders'] = all("SELECT o.id, o.service_name, o.cost, o.status, o.note, o.created_at, o.done_at, u.name AS client_name, o.trainer_share_pct
                                        FROM credit_orders o JOIN users u ON u.id = o.buyer_id WHERE o.trainer_id = ? ORDER BY (o.status = 'open') DESC, o.id DESC LIMIT 50", [$uid]);
        $out['earnings'] = ['pending' => (int) one("SELECT COALESCE(SUM(amount_czk),0) n FROM trainer_earnings WHERE trainer_id = ? AND status = 'pending'", [$uid])['n'],
                            'paid' => (int) one("SELECT COALESCE(SUM(amount_czk),0) n FROM trainer_earnings WHERE trainer_id = ? AND status = 'paid'", [$uid])['n']];
    }
    return $out;
}

$router->get('/credits', function () { $u = auth(); credits_tables(); return credits_state($u); });

// Objednávka služby za kredity. Trenér klienta ji uvidí v seznamu a splní ji.
$router->post('/credits/order', function () {
    $u = auth();
    credits_tables();
    rate_limit('credit-order:' . $u['id'], 20, 3600);
    $s = one('SELECT * FROM credit_services WHERE code = ? AND active = 1', [(string) input('service')]) ?? fail(404, 'Služba nenalezena');
    if ($s['audience'] === 'trainer' && $u['role'] === 'client') fail(403, 'Služba je jen pro trenéry');
    if (health_revoked((int) $u['id']) && $u['role'] === 'client') fail(403, 'Nejdřív potvrď souhlas se zdravotními údaji (Nastavení → Soukromí)');
    $trainer = $u['role'] === 'client' && !empty($u['trainer_id']) && $s['audience'] === 'client' ? (int) $u['trainer_id'] : null;
    $note = mb_substr(trim((string) input('note', '')), 0, 300) ?: null;
    $cost = (int) $s['cost'];
    if (credits_balance((int) $u['id']) < $cost) fail(402, 'Nemáš dost kreditů. Chybí ti ' . ($cost - credits_balance((int) $u['id'])) . ' kreditů.', ['missing' => $cost - credits_balance((int) $u['id'])]);
    q('INSERT INTO credit_orders (buyer_id, trainer_id, service_code, service_name, cost, trainer_share_pct, note) VALUES (?,?,?,?,?,?,?)',
        [$u['id'], $trainer, $s['code'], $s['name'], $cost, $trainer ? (int) $s['trainer_share_pct'] : 0, $note]);
    $oid = insert_id();
    if (!credits_spend((int) $u['id'], $cost, 'Objednávka: ' . $s['name'], $oid)) { q('DELETE FROM credit_orders WHERE id = ?', [$oid]); fail(402, 'Nemáš dost kreditů'); }
    if ($trainer) send_push($trainer, 'Nová objednávka za kredity', client_label($u) . ': ' . $s['name'], '/kredity.html', 'order-' . $oid);
    else admin_notify('Nová objednávka za kredity', ($u['name'] ?? $u['email']) . ': ' . $s['name'] . ' (klient nemá přiřazeného trenéra)');
    return ['order_id' => $oid, 'balance' => credits_balance((int) $u['id'])];
});

// Zrušení otevřené objednávky: kredity se vrátí (s novou platností)
$router->post('/credits/orders/{id}/cancel', function ($p) {
    $u = auth();
    credits_tables();
    $o = one("SELECT * FROM credit_orders WHERE id = ? AND status = 'open' AND (buyer_id = ? OR trainer_id = ?)", [$p['id'], $u['id'], $u['id']]) ?? fail(404, 'Objednávka nenalezena nebo už je vyřízená');
    if (!q("UPDATE credit_orders SET status = 'cancelled' WHERE id = ? AND status = 'open'", [$o['id']])->rowCount()) fail(409, 'Objednávka už je vyřízená');
    credits_grant((int) $o['buyer_id'], (int) $o['cost'], 'refund', 'Vrácení: ' . $o['service_name'], (int) $o['id']);
    return ['ok' => true];
});

// Trenér označí službu jako splněnou → podíl se zapíše k vyplacení
$router->post('/credits/orders/{id}/done', function ($p) {
    $u = auth('trainer', 'admin');
    credits_tables();
    $o = one("SELECT * FROM credit_orders WHERE id = ? AND status = 'open'", [$p['id']]) ?? fail(404, 'Objednávka nenalezena nebo už je vyřízená');
    if ((int) $o['trainer_id'] !== (int) $u['id'] && !is_admin($u)) fail(403, 'Tohle není tvoje objednávka');
    if (!q("UPDATE credit_orders SET status = 'done', done_at = UTC_TIMESTAMP() WHERE id = ? AND status = 'open'", [$o['id']])->rowCount()) fail(409, 'Objednávka už je vyřízená');
    if ($o['trainer_id'] && (int) $o['trainer_share_pct'] > 0)
        q('INSERT IGNORE INTO trainer_earnings (trainer_id, order_id, amount_czk) VALUES (?,?,?)', [$o['trainer_id'], $o['id'], (int) floor($o['cost'] * $o['trainer_share_pct'] / 100)]);
    send_push((int) $o['buyer_id'], 'Služba je hotová', $o['service_name'], '/kredity.html', 'order-' . $o['id']);
    return ['ok' => true];
});

// ---------------------------------------------------------------- správce
$router->post('/admin/credits/grant', function () {
    $a = auth('admin');
    credits_tables();
    $d = require_fields(['amount']);
    $amount = (int) $d['amount'];
    if ($amount < 1 || $amount > 100000) fail(422, 'Neplatný počet kreditů', ['field' => 'amount']);
    $t = (int) input('user_id') ? one('SELECT id, name FROM users WHERE id = ? AND deleted_at IS NULL', [input('user_id')]) : one('SELECT id, name FROM users WHERE email = ? AND deleted_at IS NULL', [mb_strtolower(trim((string) input('email')))]);
    $t ?? fail(404, 'Uživatel nenalezen');
    credits_grant((int) $t['id'], $amount, 'purchase', mb_substr(trim((string) input('note', 'Dobití správcem')), 0, 200));
    return ['user' => $t['name'], 'balance' => credits_balance((int) $t['id'])];
});
$router->get('/admin/credits/overview', function () {
    auth('admin');
    credits_tables();
    return [
        'issued' => (int) one("SELECT COALESCE(SUM(amount),0) n FROM credit_grants WHERE kind = 'purchase'")['n'],
        'outstanding' => (int) one('SELECT COALESCE(SUM(remaining),0) n FROM credit_grants WHERE expires_at > UTC_TIMESTAMP()')['n'],
        'open_orders' => all("SELECT o.id, o.service_name, o.cost, o.created_at, b.name AS buyer, t.name AS trainer FROM credit_orders o JOIN users b ON b.id = o.buyer_id LEFT JOIN users t ON t.id = o.trainer_id WHERE o.status = 'open' ORDER BY o.id DESC LIMIT 100"),
        'earnings' => all("SELECT e.id, e.amount_czk, e.status, e.created_at, u.name AS trainer FROM trainer_earnings e JOIN users u ON u.id = e.trainer_id ORDER BY (e.status = 'pending') DESC, e.id DESC LIMIT 200"),
        'services' => all('SELECT * FROM credit_services ORDER BY sort, code'),
    ];
});
$router->post('/admin/credits/earnings/{id}/paid', function ($p) {
    auth('admin');
    credits_tables();
    q("UPDATE trainer_earnings SET status = 'paid', paid_at = UTC_TIMESTAMP() WHERE id = ? AND status = 'pending'", [$p['id']]);
    return ['ok' => true];
});
$router->put('/admin/credits/services', function () {
    auth('admin');
    credits_tables();
    $d = require_fields(['code', 'name', 'cost']);
    if (!preg_match('/^[a-z0-9_]{2,24}$/', $d['code'])) fail(422, 'Kód: malá písmena, čísla a podtržítko', ['field' => 'code']);
    if ((int) $d['cost'] < 1 || (int) $d['cost'] > 100000) fail(422, 'Neplatná cena', ['field' => 'cost']);
    $share = max(0, min(100, (int) input('trainer_share_pct', 70)));
    $aud = input('audience') === 'trainer' ? 'trainer' : 'client';
    q('INSERT INTO credit_services (code, name, description, cost, audience, trainer_share_pct, active, sort) VALUES (?,?,?,?,?,?,?,?)
       ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), cost = VALUES(cost), audience = VALUES(audience), trainer_share_pct = VALUES(trainer_share_pct), active = VALUES(active), sort = VALUES(sort)',
        [$d['code'], mb_substr($d['name'], 0, 80), mb_substr((string) input('description', ''), 0, 300) ?: null, (int) $d['cost'], $aud, $share, input('active', 1) ? 1 : 0, (int) input('sort', 0)]);
    return ['ok' => true];
});
