<?php
/** @var Router $router */
// Propojení se Stravou: klient jednou povolí přístup, další aktivity (z Garminu, Apple Watch, Polaru, Corosu…,
// co se do Stravy nahrají samy) se hned po dokončení objeví v tréninkách FORMY a spárují se s plánem.
//
// Soubor stačí nahrát do api/routes/ (načte se sám). Nastavení: nejjednodušeji správcem v aplikaci (Profil → Propojit hodinky a Stravu → Nastavení pro správce),
// nebo ručně v api/config.php:
//   'strava' => ['client_id' => '…', 'client_secret' => '…', 'verify_token' => '<libovolný dlouhý text>'],
// Aplikaci založ na https://www.strava.com/settings/api, „Authorization Callback Domain“ = app.melovi.cz.
// Webhook se zapne jednou: přihlášený správce zavolá POST /api/admin/integrations/strava/subscribe.

const STRAVA_SCOPE = 'read,activity:read_all';

// Nastavení Stravy: buď v api/config.php (má přednost), nebo uložené správcem v administraci (tabulka app_settings,
// client_secret je šifrovaný klíčem ze souboru api/integ_key.php, který se vytvoří sám).
function integ_local_key(): string {
    $f = dirname(__DIR__) . '/integ_key.php';
    if (!is_file($f)) { @file_put_contents($f, "<?php return '" . bin2hex(random_bytes(32)) . "';\n"); @chmod($f, 0600); }
    $k = is_file($f) ? (require $f) : '';
    return is_string($k) && strlen($k) >= 32 ? $k : hash('sha256', json_encode(CONFIG) . 'forma');
}
function app_settings_table(): void {
    static $ok = false;
    if ($ok) return;
    q('CREATE TABLE IF NOT EXISTS app_settings (k VARCHAR(60) PRIMARY KEY, v TEXT NOT NULL) DEFAULT CHARSET=utf8mb4');
    $ok = true;
}
function strava_cfg(): ?array {
    $c = CONFIG['strava'] ?? null;
    if (is_array($c) && !empty($c['client_id']) && !empty($c['client_secret']) && !empty($c['verify_token'])) return $c;
    static $db = false;
    if ($db === false) {
        $db = null;
        try {
            app_settings_table();
            $row = one("SELECT v FROM app_settings WHERE k = 'strava'");
            $j = $row ? json_decode($row['v'], true) : null;
            if (is_array($j) && !empty($j['client_id']) && !empty($j['secret_enc']) && !empty($j['verify_token'])) {
                $raw = base64_decode($j['secret_enc'], true) ?: '';
                $key = hash('sha256', integ_local_key() . '|strava-settings', true);
                $sec = strlen($raw) > 28 ? openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16)) : false;
                if ($sec) $db = ['client_id' => $j['client_id'], 'client_secret' => $sec, 'verify_token' => $j['verify_token'], 'token_key' => integ_local_key()];
            }
        } catch (Throwable $e) { $db = null; }
    }
    return $db;
}
function strava_save_settings(string $id, string $secret, string $verify): void {
    app_settings_table();
    $iv = random_bytes(12); $tag = '';
    $key = hash('sha256', integ_local_key() . '|strava-settings', true);
    $enc = openssl_encrypt($secret, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    q("INSERT INTO app_settings (k, v) VALUES ('strava', ?) ON DUPLICATE KEY UPDATE v = VALUES(v)",
        [json_encode(['client_id' => $id, 'secret_enc' => base64_encode($iv . $tag . $enc), 'verify_token' => $verify])]);
}

function integ_tables(): void {
    static $ok = false;
    if ($ok) return;
    db()->exec('CREATE TABLE IF NOT EXISTS integration_accounts (
        user_id INT UNSIGNED NOT NULL, provider VARCHAR(20) NOT NULL, ext_id VARCHAR(40) NOT NULL,
        access_token TEXT NOT NULL, refresh_token TEXT NOT NULL, expires_at DATETIME NOT NULL, scope VARCHAR(120) NULL,
        status VARCHAR(12) NOT NULL DEFAULT \'ok\', last_sync_at DATETIME NULL, last_error VARCHAR(200) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (user_id, provider), UNIQUE KEY ux_ia_ext (provider, ext_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    db()->exec('CREATE TABLE IF NOT EXISTS external_activities (
        provider VARCHAR(20) NOT NULL, ext_id VARCHAR(40) NOT NULL, user_id INT UNSIGNED NOT NULL, workout_log_id INT UNSIGNED NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (provider, ext_id), KEY ix_ea_user (user_id), KEY ix_ea_log (workout_log_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $ok = true;
}

// Tokeny se do databáze ukládají šifrované (AES-256-GCM); klíč = 'token_key' z configu, jinak odvozený z client_secret
function integ_key(): string {
    $c = strava_cfg() ?? fail(503, 'Propojení není nastavené');
    return hash('sha256', ($c['token_key'] ?? $c['client_secret']) . '|forma-integrations-v1', true);
}
function integ_encrypt(string $plain): string {
    $iv = random_bytes(12);
    $ct = openssl_encrypt($plain, 'aes-256-gcm', integ_key(), OPENSSL_RAW_DATA, $iv, $tag);
    if ($ct === false) throw new RuntimeException('Šifrování selhalo');
    return base64_encode($iv . $tag . $ct);
}
function integ_decrypt(string $blob): ?string {
    $raw = base64_decode($blob, true);
    if ($raw === false || strlen($raw) < 29) return null;
    $p = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', integ_key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $p === false ? null : $p;
}

// HTTP volání Stravy. Vrací [kód, pole|null]
function strava_http(string $method, string $url, array $form = [], ?string $bearer = null): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => array_filter(['Accept: application/json', $bearer ? "Authorization: Bearer $bearer" : null])]);
    if ($form) curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($form));
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($raw === false) error_log('FORMA strava: ' . curl_error($ch));
    curl_close($ch);
    return [$code, is_string($raw) ? json_decode($raw, true) : null];
}

function strava_account(int $uid): ?array {
    integ_tables();
    return one("SELECT * FROM integration_accounts WHERE user_id = ? AND provider = 'strava'", [$uid]);
}

// Platný přístupový token (podle potřeby obnoví); null = propojení vypršelo / bylo zrušeno u Stravy
function strava_token(array $acc): ?string {
    if (strtotime($acc['expires_at'] . ' UTC') > time() + 120) return integ_decrypt($acc['access_token']);
    $c = strava_cfg();
    $refresh = integ_decrypt($acc['refresh_token']);
    if (!$c || !$refresh) return null;
    [$code, $r] = strava_http('POST', 'https://www.strava.com/oauth/token', ['client_id' => $c['client_id'], 'client_secret' => $c['client_secret'], 'grant_type' => 'refresh_token', 'refresh_token' => $refresh]);
    if ($code !== 200 || empty($r['access_token'])) {
        q("UPDATE integration_accounts SET status = 'error', last_error = ? WHERE user_id = ? AND provider = 'strava'", ['Obnovení přístupu selhalo (HTTP ' . $code . ')', $acc['user_id']]);
        return null;
    }
    q("UPDATE integration_accounts SET access_token = ?, refresh_token = ?, expires_at = ?, status = 'ok', last_error = NULL WHERE user_id = ? AND provider = 'strava'",
        [integ_encrypt($r['access_token']), integ_encrypt($r['refresh_token'] ?? $refresh), gmdate('Y-m-d H:i:s', (int) $r['expires_at']), $acc['user_id']]);
    return $r['access_token'];
}

// Druh aktivity ze Stravy → sport ve FORMĚ (slug); neznámé druhy se přeskočí
function strava_sport(string $type): ?string {
    static $map = [
        'Run' => 'beh', 'TrailRun' => 'beh', 'VirtualRun' => 'beh',
        'Ride' => 'cyklistika', 'MountainBikeRide' => 'cyklistika', 'GravelRide' => 'cyklistika', 'EBikeRide' => 'cyklistika', 'EMountainBikeRide' => 'cyklistika', 'VirtualRide' => 'cyklistika', 'Handcycle' => 'cyklistika',
        'Swim' => 'plavani',
        'Hike' => 'turistika', 'Walk' => 'chuze',
        'Yoga' => 'yoga',
        'WeightTraining' => 'fitness', 'Workout' => 'fitness', 'Crossfit' => 'fitness', 'HighIntensityIntervalTraining' => 'fitness',
    ];
    $slug = $map[$type] ?? null;
    return $slug && one('SELECT id FROM sports WHERE slug = ?', [$slug]) ? $slug : null;
}

// Jedna aktivita ze Stravy (detail z API) → záznam tréninku. Vrací 'new' | 'updated' | 'linked' | 'skipped'
function strava_import_activity(int $uid, array $a): string {
    integ_tables();
    workout_columns();
    $extId = (string) ($a['id'] ?? '');
    $sport = strava_sport((string) ($a['sport_type'] ?? $a['type'] ?? ''));
    $secs = (int) ($a['moving_time'] ?? 0);
    if ($extId === '' || !$sport || $secs < 60 || $secs > 86400 || empty($a['start_date'])) return 'skipped';
    $start = gmdate('Y-m-d H:i:s', strtotime((string) $a['start_date']));
    if ($start > now_utc('+1 day')) return 'skipped';
    $minutes = max(1, (int) round($secs / 60));
    $km = ($a['distance'] ?? 0) >= 50 && $a['distance'] < 1000000 ? round($a['distance'] / 1000, 2) : null;
    $hr = !empty($a['average_heartrate']) ? (int) round($a['average_heartrate']) : null;
    $kcal = !empty($a['calories']) ? (int) round($a['calories']) : null;
    $name = mb_substr(trim((string) ($a['name'] ?? '')), 0, 80);
    $notes = 'Ze Stravy' . ($name !== '' ? ': ' . $name : '');
    $sportId = (int) one('SELECT id FROM sports WHERE slug = ?', [$sport])['id'];

    // známá aktivita → jen aktualizovat
    $map = one("SELECT workout_log_id FROM external_activities WHERE provider = 'strava' AND ext_id = ?", [$extId]);
    if ($map && $map['workout_log_id']) {
        $log = (int) $map['workout_log_id'];
        q('UPDATE workout_logs SET sport_id = ?, performed_at = ?, duration_min = ?, distance_km = ?, avg_hr = ?, active_kcal = ? WHERE id = ? AND user_id = ?', [$sportId, $start, $minutes, $km, $hr, $kcal, $log, $uid]);
        if (function_exists('plan_unmatch_log') && function_exists('plan_match_log')) { plan_unmatch_log($uid, $log); plan_match_log($uid, $log, $sport, $start, $minutes); }
        return 'updated';
    }
    // rezervovat si ext_id (dvě souběžné události nesmí vytvořit dvojitý záznam)
    $claim = q("INSERT IGNORE INTO external_activities (provider, ext_id, user_id) VALUES ('strava', ?, ?)", [$extId, $uid]);
    if ($claim->rowCount() === 0 && !$map) return 'skipped';
    // stejná aktivita už je zapsaná ručně / ze souboru GPX (začátek do 3 minut) → jen propojit, nezdvojovat
    $t = new DateTimeImmutable($start, new DateTimeZone('UTC'));
    $dup = one('SELECT id FROM workout_logs WHERE user_id = ? AND sport_id = ? AND performed_at BETWEEN ? AND ? LIMIT 1',
        [$uid, $sportId, $t->modify('-3 minutes')->format('Y-m-d H:i:s'), $t->modify('+3 minutes')->format('Y-m-d H:i:s')]);
    if ($dup) { q("UPDATE external_activities SET workout_log_id = ? WHERE provider = 'strava' AND ext_id = ?", [$dup['id'], $extId]); return 'linked'; }

    q('INSERT INTO workout_logs (user_id, sport_id, performed_at, duration_min, distance_km, avg_hr, notes, source) VALUES (?,?,?,?,?,?,?,?)', [$uid, $sportId, $start, $minutes, $km, $hr, $notes, 'manual']);
    $log = insert_id();
    if ($kcal !== null) q('UPDATE workout_logs SET active_kcal = ? WHERE id = ?', [$kcal, $log]);
    q("UPDATE external_activities SET workout_log_id = ? WHERE provider = 'strava' AND ext_id = ?", [$log, $extId]);
    if (function_exists('plan_match_log')) plan_match_log($uid, $log, $sport, $start, $minutes);
    return 'new';
}

// Může se o klientovi vůbec cokoli ukládat? (souhlas se zdravotními údaji)
function strava_allowed(int $uid): bool { return health_state($uid) === 'granted'; }

// Stáhnout detail aktivity a uložit ji
function strava_fetch_and_import(array $acc, string $activityId): string {
    $tok = strava_token($acc);
    if (!$tok) return 'skipped';
    [$code, $a] = strava_http('GET', 'https://www.strava.com/api/v3/activities/' . rawurlencode($activityId) . '?include_all_efforts=false', [], $tok);
    if ($code === 401) { q("UPDATE integration_accounts SET status = 'error', last_error = 'Přístup byl u Stravy zrušen' WHERE user_id = ? AND provider = 'strava'", [$acc['user_id']]); return 'skipped'; }
    if ($code !== 200 || !is_array($a)) return 'skipped';
    $r = strava_import_activity((int) $acc['user_id'], $a);
    q("UPDATE integration_accounts SET last_sync_at = UTC_TIMESTAMP(), status = 'ok', last_error = NULL WHERE user_id = ? AND provider = 'strava'", [$acc['user_id']]);
    return $r;
}

// Poslední aktivity (ručně „Synchronizovat teď“ a po prvním propojení): posledních 30 dní, nejvýš 30 aktivit
function strava_backfill(array $acc, int $days = 30): array {
    $tok = strava_token($acc) ?? fail(409, 'Propojení se Stravou vypršelo – připoj ji znovu');
    [$code, $list] = strava_http('GET', 'https://www.strava.com/api/v3/athlete/activities?per_page=30&after=' . (time() - $days * 86400), [], $tok);
    if ($code !== 200 || !is_array($list)) fail(502, 'Strava teď neodpovídá, zkus to za chvíli');
    $n = ['new' => 0, 'updated' => 0, 'linked' => 0, 'skipped' => 0];
    foreach ($list as $s) { $n[strava_fetch_and_import($acc, (string) $s['id'])]++; }
    q("UPDATE integration_accounts SET last_sync_at = UTC_TIMESTAMP() WHERE user_id = ? AND provider = 'strava'", [$acc['user_id']]);
    return $n;
}

function strava_disconnect(int $uid, bool $notifyStrava = true): void {
    $acc = strava_account($uid);
    if (!$acc) return;
    if ($notifyStrava && strava_cfg() && ($tok = strava_token($acc))) strava_http('POST', 'https://www.strava.com/oauth/deauthorize', ['access_token' => $tok]);
    q("DELETE FROM integration_accounts WHERE user_id = ? AND provider = 'strava'", [$uid]);
}

// ---------------------------------------------------------------- klient
$router->get('/integrations', function () {
    $u = auth('client');
    integ_tables();
    $acc = strava_account((int) $u['id']);
    $count = $acc ? (int) one("SELECT COUNT(*) n FROM external_activities WHERE provider = 'strava' AND user_id = ? AND workout_log_id IS NOT NULL", [$u['id']])['n'] : 0;
    return ['health_consent' => health_state((int) $u['id']), 'providers' => [
        'strava' => ['available' => strava_cfg() !== null, 'connected' => (bool) $acc, 'status' => $acc['status'] ?? null, 'last_sync_at' => $acc['last_sync_at'] ?? null,
            'last_error' => $acc['last_error'] ?? null, 'activities' => $count],
    ]];
});

$router->post('/integrations/strava/connect', function () {
    $u = auth('client');
    $c = strava_cfg() ?? fail(503, 'Propojení se Stravou zatím není zapnuté');
    if (!strava_allowed((int) $u['id'])) fail(403, 'Nejdřív potvrď souhlas se zdravotními údaji (Nastavení → Soukromí)');
    rate_limit('strava-connect:' . $u['id'], 20, 3600);
    $nonce = bin2hex(random_bytes(16));
    pref_set((int) $u['id'], 'strava_state', $nonce . '.' . (time() + 900));
    $payload = $u['id'] . '.' . $nonce;
    $state = $payload . '.' . hash_hmac('sha256', $payload, integ_key());
    return ['url' => 'https://www.strava.com/oauth/authorize?' . http_build_query([
        'client_id' => $c['client_id'], 'redirect_uri' => app_url('/api/integrations/strava/callback'), 'response_type' => 'code',
        'approval_prompt' => 'auto', 'scope' => STRAVA_SCOPE, 'state' => $state])];
});

// Návrat ze Stravy (bez přihlašovací hlavičky – uživatele poznáme podle podepsaného stavu)
$router->get('/integrations/strava/callback', function () {
    $back = fn (string $r) => (function () use ($r) { while (ob_get_level() > 0) ob_end_clean(); header('Location: ' . app_url('/propojeni.html?strava=' . $r), true, 302); exit; })();
    $c = strava_cfg();
    if (!$c || isset($_GET['error'])) $back('zruseno');
    [$uid, $nonce, $sig] = array_pad(explode('.', (string) ($_GET['state'] ?? ''), 3), 3, '');
    $uid = (int) $uid;
    if (!$uid || !hash_equals(hash_hmac('sha256', $uid . '.' . $nonce, integ_key()), $sig)) $back('chyba');
    rate_limit('strava-cb:' . client_ip(), 30, 3600);
    $saved = explode('.', (string) pref_get($uid, 'strava_state', ''), 2);
    q("DELETE FROM user_prefs WHERE user_id = ? AND k = 'strava_state'", [$uid]);      // stav jde použít jen jednou
    if (count($saved) !== 2 || !hash_equals($saved[0], $nonce) || (int) $saved[1] < time()) $back('chyba');
    if (!strava_allowed($uid)) $back('souhlas');
    $scope = (string) ($_GET['scope'] ?? '');
    if (!str_contains($scope, 'activity:read')) $back('opravneni');                    // klient odškrtl přístup k aktivitám
    [$code, $r] = strava_http('POST', 'https://www.strava.com/oauth/token', ['client_id' => $c['client_id'], 'client_secret' => $c['client_secret'], 'code' => (string) ($_GET['code'] ?? ''), 'grant_type' => 'authorization_code']);
    if ($code !== 200 || empty($r['access_token']) || empty($r['athlete']['id'])) $back('chyba');
    integ_tables();
    $other = one("SELECT user_id FROM integration_accounts WHERE provider = 'strava' AND ext_id = ? AND user_id <> ?", [(string) $r['athlete']['id'], $uid]);
    if ($other) $back('obsazeno');                                                      // jeden účet Stravy = jeden účet FORMY
    q("INSERT INTO integration_accounts (user_id, provider, ext_id, access_token, refresh_token, expires_at, scope, status) VALUES (?, 'strava', ?, ?, ?, ?, ?, 'ok')
       ON DUPLICATE KEY UPDATE ext_id = VALUES(ext_id), access_token = VALUES(access_token), refresh_token = VALUES(refresh_token), expires_at = VALUES(expires_at), scope = VALUES(scope), status = 'ok', last_error = NULL",
        [$uid, (string) $r['athlete']['id'], integ_encrypt($r['access_token']), integ_encrypt($r['refresh_token']), gmdate('Y-m-d H:i:s', (int) $r['expires_at']), mb_substr($scope, 0, 120)]);
    try { strava_backfill(strava_account($uid), 30); } catch (Throwable $e) { error_log('FORMA strava backfill: ' . $e->getMessage()); }
    $back('ok');
});

$router->post('/integrations/strava/sync', function () {
    $u = auth('client');
    rate_limit('strava-sync:' . $u['id'], 6, 3600);
    if (!strava_allowed((int) $u['id'])) fail(403, 'Souhlas se zdravotními údaji je odvolaný');
    $acc = strava_account((int) $u['id']) ?? fail(404, 'Strava není propojená');
    return ['result' => strava_backfill($acc, 30)];
});

$router->delete('/integrations/strava', function () {
    $u = auth('client');
    strava_disconnect((int) $u['id']);
    // dosud načtené tréninky zůstávají (patří klientovi); smazat je jde v Soukromí / smazáním účtu
    return ['connected' => false];
});

// ---------------------------------------------------------------- webhook Stravy
// Ověření odběru (Strava zavolá GET jednou při zapnutí)
$router->get('/webhooks/strava', function () {
    $c = strava_cfg() ?? fail(404, 'Nenalezeno');
    if (($_GET['hub_mode'] ?? '') !== 'subscribe' || !hash_equals($c['verify_token'], (string) ($_GET['hub_verify_token'] ?? ''))) fail(403, 'Zakázáno');
    return ['hub.challenge' => (string) ($_GET['hub_challenge'] ?? '')];
});

// Nová / změněná / smazaná aktivita. Strava chce odpověď do 2 s, proto se odpoví hned a zpracuje se potom.
$router->post('/webhooks/strava', function () {
    if (!strava_cfg()) fail(404, 'Nenalezeno');
    $e = body();
    $reply = function () {
        while (ob_get_level() > 0) ob_end_clean();
        ignore_user_abort(true);
        $out = '{"ok":true}';
        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8'); header('Connection: close'); header('Content-Length: ' . strlen($out));
        echo $out;
        if (function_exists('fastcgi_finish_request')) fastcgi_finish_request(); else { @flush(); }
    };
    $owner = (string) ($e['owner_id'] ?? '');
    $type = (string) ($e['object_type'] ?? ''); $aspect = (string) ($e['aspect_type'] ?? ''); $obj = (string) ($e['object_id'] ?? '');
    if ($owner === '' || $obj === '' || !preg_match('/^\d+$/', $owner . $obj) || rate_limit('strava-hook:' . $owner, 120, 3600, true)) { $reply(); exit; }
    $reply();
    try {
        integ_tables();
        $acc = one("SELECT * FROM integration_accounts WHERE provider = 'strava' AND ext_id = ?", [$owner]);
        if (!$acc) exit;
        $uid = (int) $acc['user_id'];
        if ($type === 'athlete') {                                               // klient zrušil přístup přímo ve Stravě
            if (($e['updates']['authorized'] ?? '') === 'false') strava_disconnect($uid, false);
            exit;
        }
        if ($type !== 'activity' || !strava_allowed($uid)) exit;
        if ($aspect === 'delete') {
            $m = one("SELECT workout_log_id FROM external_activities WHERE provider = 'strava' AND ext_id = ? AND user_id = ?", [$obj, $uid]);
            if ($m && $m['workout_log_id']) { if (function_exists('plan_unmatch_log')) plan_unmatch_log($uid, (int) $m['workout_log_id']); q('DELETE FROM workout_logs WHERE id = ? AND user_id = ?', [$m['workout_log_id'], $uid]); }
            q("DELETE FROM external_activities WHERE provider = 'strava' AND ext_id = ? AND user_id = ?", [$obj, $uid]);
            exit;
        }
        if ($aspect === 'create' || $aspect === 'update') strava_fetch_and_import($acc, $obj);
    } catch (Throwable $ex) { error_log('FORMA strava webhook: ' . $ex->getMessage()); }
    exit;
});

// ---------------------------------------------------------------- správce: nastavení Stravy v aplikaci (bez editace config.php)
function strava_subscribe(array $c): array {
    [$code, $r] = strava_http('POST', 'https://www.strava.com/api/v3/push_subscriptions', ['client_id' => $c['client_id'], 'client_secret' => $c['client_secret'],
        'callback_url' => app_url('/api/webhooks/strava'), 'verify_token' => $c['verify_token']]);
    $exists = $code === 400 && stripos(json_encode($r), 'already exists') !== false;
    return [($code >= 200 && $code < 300) || $exists, $code, $r];
}
function strava_admin_status(): array {
    $c = strava_cfg(); $row = null;
    try { app_settings_table(); $row = one("SELECT k FROM app_settings WHERE k = 'strava'"); } catch (Throwable $e) {}
    $out = ['configured' => $c !== null, 'source' => !$c ? null : (is_array(CONFIG['strava'] ?? null) && !empty(CONFIG['strava']['client_id']) ? 'config' : 'admin'),
        'client_id' => $c['client_id'] ?? null, 'callback_domain' => parse_url(app_url(), PHP_URL_HOST), 'website' => app_url(), 'webhook' => null, 'connected_users' => 0];
    if ($c) {
        integ_tables();
        $out['connected_users'] = (int) one("SELECT COUNT(*) n FROM integration_accounts WHERE provider = 'strava'")['n'];
        [$code, $r] = strava_http('GET', 'https://www.strava.com/api/v3/push_subscriptions?' . http_build_query(['client_id' => $c['client_id'], 'client_secret' => $c['client_secret']]));
        $out['webhook'] = $code === 200 && is_array($r) ? count($r) > 0 : null;
        if ($code === 401 || $code === 403) $out['error'] = 'Strava klíče nepřijala. Zkontroluj Client ID a Secret.';
    }
    return $out;
}
$router->get('/admin/integrations/strava/setup', function () { auth('admin'); return strava_admin_status(); });
$router->put('/admin/integrations/strava/setup', function () {
    auth('admin');
    if (is_array(CONFIG['strava'] ?? null) && !empty(CONFIG['strava']['client_id'])) fail(409, 'Strava je nastavená v api/config.php, ta má přednost. Smaž tam řádek strava, pokud chceš nastavení spravovat tady.');
    $id = trim((string) input('client_id', '')); $sec = trim((string) input('client_secret', ''));
    if (!preg_match('/^\d{3,10}$/', $id)) fail(422, 'Client ID je číslo (třeba 123456), najdeš ho na strava.com/settings/api');
    if (!preg_match('/^[0-9a-f]{30,64}$/i', $sec)) fail(422, 'Client Secret je dlouhý text z písmen a číslic, zkopíruj ho celý ze stránky Stravy');
    $old = one("SELECT v FROM app_settings WHERE k = 'strava'");
    $verify = $old ? (json_decode($old['v'], true)['verify_token'] ?? bin2hex(random_bytes(16))) : bin2hex(random_bytes(16));
    strava_save_settings($id, $sec, $verify);
    $c = ['client_id' => $id, 'client_secret' => $sec, 'verify_token' => $verify];
    [$ok, $code, $r] = strava_subscribe($c);
    if (!$ok) {
        if (!$old) q("DELETE FROM app_settings WHERE k = 'strava'");
        $m = $code === 400 || $code === 401 ? 'Strava klíče nepřijala. Zkontroluj Client ID a Secret (a že máš ve Stravě „Authorization Callback Domain“ = ' . parse_url(app_url(), PHP_URL_HOST) . ').' : 'Strava teď neodpověděla (' . $code . '), zkus to za chvíli.';
        fail(422, $m);
    }
    return ['ok' => true] + strava_admin_status();
});
$router->delete('/admin/integrations/strava/setup', function () {
    auth('admin');
    q("DELETE FROM app_settings WHERE k = 'strava'");
    return ['ok' => true];
});

// ---------------------------------------------------------------- správce: zapnutí odběru (jednou)
$router->post('/admin/integrations/strava/subscribe', function () {
    auth('admin');
    $c = strava_cfg() ?? fail(503, 'Doplň strava do api/config.php');
    [$code, $r] = strava_http('POST', 'https://www.strava.com/api/v3/push_subscriptions', ['client_id' => $c['client_id'], 'client_secret' => $c['client_secret'],
        'callback_url' => app_url('/api/webhooks/strava'), 'verify_token' => $c['verify_token']]);
    return ['http' => $code, 'strava' => $r];
});
$router->get('/admin/integrations/strava', function () {
    auth('admin');
    $c = strava_cfg() ?? fail(503, 'Doplň strava do api/config.php');
    [$code, $r] = strava_http('GET', 'https://www.strava.com/api/v3/push_subscriptions?' . http_build_query(['client_id' => $c['client_id'], 'client_secret' => $c['client_secret']]));
    integ_tables();
    return ['subscriptions' => $r, 'connected_users' => (int) one("SELECT COUNT(*) n FROM integration_accounts WHERE provider = 'strava'")['n']];
});
