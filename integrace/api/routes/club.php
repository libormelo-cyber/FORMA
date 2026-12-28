<?php
/** @var Router $router */
// Výzvy mezi klienty jednoho trenéra. Dobrovolné: v žebříčku jsou jen ti, kdo se sami přihlásí, pod přezdívkou, kterou si zvolí.
// Počítá se z odjetých tréninků (workout_logs) v zadaném období, stejné typy jako měsíční výzvy (CHALLENGE_TYPES).
// Klient:  GET /api/club-challenges · POST /api/club-challenges/{id}/join {nick} · POST /api/club-challenges/{id}/leave
// Trenér:  GET/POST /api/trainer/club-challenges · DELETE /api/trainer/club-challenges/{id}

function club_tables(): void {
    static $ok = false; if ($ok) return;
    db()->exec('CREATE TABLE IF NOT EXISTS club_challenges (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, trainer_id INT UNSIGNED NOT NULL, title VARCHAR(80) NOT NULL,
        type VARCHAR(20) NOT NULL, target DECIMAL(8,1) NULL, starts_on DATE NOT NULL, ends_on DATE NOT NULL, created_at DATETIME NOT NULL, KEY ix_cc_trainer (trainer_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    db()->exec('CREATE TABLE IF NOT EXISTS club_members (challenge_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL, nick VARCHAR(24) NOT NULL, joined_at DATETIME NOT NULL,
        PRIMARY KEY (challenge_id, user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $ok = true;
}
function club_range(array $c): array {
    $tz = new DateTimeZone(TZ_LOCAL); $utc = new DateTimeZone('UTC');
    $a = new DateTimeImmutable($c['starts_on'] . ' 00:00:00', $tz);
    $b = new DateTimeImmutable($c['ends_on'] . ' 00:00:00', $tz);
    return [$a->setTimezone($utc)->format('Y-m-d H:i:s'), $b->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s')];
}
function club_view(array $c, int $uid): array {
    $d = CHALLENGE_TYPES[$c['type']] ?? CHALLENGE_TYPES['aktivni_min'];
    [$from, $to] = club_range($c);
    [$expr, $where, $args] = ch_sql($c['type']);
    $board = [];
    $mine = null;
    foreach (all('SELECT user_id, nick FROM club_members WHERE challenge_id = ?', [$c['id']]) as $m) {
        $v = (float) one("SELECT $expr v FROM workout_logs wl WHERE wl.user_id = ? AND wl.performed_at >= ? AND wl.performed_at < ?$where", array_merge([(int) $m['user_id'], $from, $to], $args))['v'];
        $row = ['nick' => $m['nick'], 'value' => round($v, 1), 'me' => (int) $m['user_id'] === $uid];
        if ($row['me']) $mine = $row;
        $board[] = $row;
    }
    usort($board, fn ($x, $y) => $y['value'] <=> $x['value']);
    foreach ($board as $i => &$r) $r['rank'] = $i + 1;
    unset($r);
    $today = (new DateTimeImmutable('now', new DateTimeZone(TZ_LOCAL)))->format('Y-m-d');
    $state = $today < $c['starts_on'] ? 'soon' : ($today > $c['ends_on'] ? 'ended' : 'running');
    $left = $state === 'running' ? (int) (new DateTimeImmutable($today))->diff(new DateTimeImmutable($c['ends_on']))->days + 1 : 0;
    return ['id' => (int) $c['id'], 'title' => $c['title'], 'type' => $c['type'], 'label' => $d['label'], 'unit' => $d['unit'], 'target' => $c['target'] !== null ? (float) $c['target'] : null,
        'starts_on' => $c['starts_on'], 'ends_on' => $c['ends_on'], 'state' => $state, 'days_left' => $left, 'joined' => $mine !== null, 'board' => $board, 'members' => count($board)];
}

$router->get('/club-challenges', function () {
    $u = auth('client'); club_tables();
    if (!$u['trainer_id']) return ['challenges' => [], 'has_trainer' => false, 'types' => []];
    $rows = all('SELECT * FROM club_challenges WHERE trainer_id = ? AND ends_on >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) ORDER BY starts_on DESC LIMIT 20', [(int) $u['trainer_id']]);
    return ['has_trainer' => true, 'challenges' => array_map(fn ($c) => club_view($c, (int) $u['id']), $rows)];
});
$router->post('/club-challenges/{id}/join', function ($p) {
    $u = auth('client'); club_tables();
    $c = one('SELECT * FROM club_challenges WHERE id = ? AND trainer_id = ?', [(int) $p['id'], (int) $u['trainer_id']]) ?? fail(404, 'Výzva nenalezena');
    $nick = trim(preg_replace('/[\x00-\x1f<>]/u', '', (string) input('nick')));
    if (mb_strlen($nick) < 2 || mb_strlen($nick) > 20) fail(422, 'Přezdívka má mít 2 až 20 znaků');
    if (one('SELECT 1 x FROM club_members WHERE challenge_id = ? AND user_id <> ? AND LOWER(nick) = LOWER(?)', [$c['id'], $u['id'], $nick])) fail(422, 'Tuhle přezdívku už někdo má');
    q('REPLACE INTO club_members (challenge_id, user_id, nick, joined_at) VALUES (?,?,?,?)', [$c['id'], $u['id'], $nick, now_utc()]);
    return club_view($c, (int) $u['id']);
});
$router->post('/club-challenges/{id}/leave', function ($p) {
    $u = auth('client'); club_tables();
    q('DELETE cm FROM club_members cm JOIN club_challenges cc ON cc.id = cm.challenge_id WHERE cm.challenge_id = ? AND cm.user_id = ? AND cc.trainer_id = ?', [(int) $p['id'], $u['id'], (int) $u['trainer_id']]);
    return ['ok' => true];
});

$router->get('/trainer/club-challenges', function () {
    $t = auth('trainer'); club_tables();
    $rows = all('SELECT * FROM club_challenges WHERE trainer_id = ? ORDER BY starts_on DESC LIMIT 50', [$t['id']]);
    $types = [];
    foreach (CHALLENGE_TYPES as $k => $d) $types[] = ['type' => $k, 'label' => $d['label'], 'unit' => $d['unit']];
    return ['challenges' => array_map(fn ($c) => club_view($c, 0), $rows), 'types' => $types, 'clients' => (int) one("SELECT COUNT(*) n FROM users WHERE trainer_id = ? AND role = 'client'", [$t['id']])['n']];
});
$router->post('/trainer/club-challenges', function () {
    $t = auth('trainer'); club_tables();
    $title = trim((string) input('title'));
    $type = (string) input('type');
    $from = (string) input('starts_on'); $to = (string) input('ends_on');
    $target = input('target');
    if ($title === '' || mb_strlen($title) > 80) fail(422, 'Zadej název (do 80 znaků)');
    if (!isset(CHALLENGE_TYPES[$type])) fail(422, 'Neznámý typ výzvy');
    foreach ([$from, $to] as $d) if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) || !checkdate((int) substr($d, 5, 2), (int) substr($d, 8, 2), (int) substr($d, 0, 4))) fail(422, 'Neplatné datum');
    if ($to < $from) fail(422, 'Konec je před začátkem');
    if ((new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days > 92) fail(422, 'Výzva může trvat nejvýš 3 měsíce');
    $target = ($target === null || $target === '' || (float) $target <= 0) ? null : min(100000, (float) $target);
    if ((int) one('SELECT COUNT(*) n FROM club_challenges WHERE trainer_id = ? AND ends_on >= CURDATE()', [$t['id']])['n'] >= 10) fail(422, 'Máš už 10 aktivních výzev');
    q('INSERT INTO club_challenges (trainer_id, title, type, target, starts_on, ends_on, created_at) VALUES (?,?,?,?,?,?,?)', [$t['id'], $title, $type, $target, $from, $to, now_utc()]);
    return ['ok' => true, 'id' => insert_id()];
});
$router->delete('/trainer/club-challenges/{id}', function ($p) {
    $t = auth('trainer'); club_tables();
    $c = one('SELECT id FROM club_challenges WHERE id = ? AND trainer_id = ?', [(int) $p['id'], $t['id']]) ?? fail(404, 'Výzva nenalezena');
    q('DELETE FROM club_members WHERE challenge_id = ?', [$c['id']]);
    q('DELETE FROM club_challenges WHERE id = ?', [$c['id']]);
    return ['ok' => true];
});
