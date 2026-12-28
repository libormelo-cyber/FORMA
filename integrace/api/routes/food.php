<?php
/** @var Router $router */
// Výživa: denní cíle podle plánu klienta (v dny s tréninkem víc), deník jídla a pití.
// GET    /api/nutrition?day=YYYY-MM-DD          – cíle, záznamy, součty, týden
// POST   /api/nutrition/entries                 – přidat záznam
// DELETE /api/nutrition/entries/{id}
// PUT    /api/nutrition/water                   – {day, ml}
// GET    /api/trainer/clients/{id}/nutrition    – přehled pro trenéra

// Přibližná spotřeba energie sportu (MET) – hodnoty z běžných tabulek, výsledek je orientační
const FOOD_MET = ['beh' => 9.0, 'cyklistika' => 7.0, 'plavani' => 7.0, 'fitness' => 5.0, 'joga' => 2.5, 'chuze' => 3.5, 'turistika' => 6.0];
const FOOD_INT = ['easy' => 0.85, 'moderate' => 1.0, 'hard' => 1.2];

function food_tables(): void {
    static $ok = false; if ($ok) return;
    db()->exec('CREATE TABLE IF NOT EXISTS food_log (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, day DATE NOT NULL, meal VARCHAR(12) NOT NULL, name VARCHAR(80) NOT NULL,
        kcal INT NOT NULL, protein_g DECIMAL(6,1) NOT NULL DEFAULT 0, carbs_g DECIMAL(6,1) NOT NULL DEFAULT 0, fat_g DECIMAL(6,1) NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, KEY ix_fl (user_id, day)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    db()->exec('CREATE TABLE IF NOT EXISTS food_water (user_id INT UNSIGNED NOT NULL, day DATE NOT NULL, ml INT NOT NULL DEFAULT 0, PRIMARY KEY (user_id, day)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $ok = true;
}
function food_day($d): string {
    $tz = new DateTimeZone(defined('TZ_LOCAL') ? TZ_LOCAL : 'Europe/Prague');
    $today = (new DateTimeImmutable('now', $tz))->format('Y-m-d');
    $d = (string) ($d ?: $today);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) || $d > $today || $d < '2020-01-01') fail(422, 'Neplatné datum');
    return $d;
}
function food_num($v, float $max): float { $n = (float) str_replace(',', '.', (string) $v); return max(0, min($max, $n)); }

// Profil z dotazníku (věk, výška, váha, pohlaví, cíl); váha se bere i z posledního zápisu v Pokroku
function food_profile(int $uid): ?array {
    $q = one('SELECT answers FROM questionnaires WHERE user_id = ? ORDER BY id DESC LIMIT 1', [$uid]);
    $a = $q ? (json_col($q['answers']) ?? []) : [];
    $n = fn ($k) => is_numeric(str_replace(',', '.', (string) ($a[$k] ?? ''))) ? (float) str_replace(',', '.', (string) $a[$k]) : null;
    $age = $n('age'); $h = $n('height'); $w = $n('weight'); $sex = ($a['sex'] ?? '') === 'f' ? 'f' : (($a['sex'] ?? '') === 'm' ? 'm' : null);
    try { $e = one("SELECT value FROM progress_entries WHERE user_id = ? AND metric = 'weight' ORDER BY day DESC, id DESC LIMIT 1", [$uid]); if ($e) $w = (float) $e['value']; } catch (Throwable $x) {}
    if (!$age || !$h || !$w || !$sex || $age < 14 || $age > 99 || $h < 120 || $h > 230 || $w < 30 || $w > 250) return null;
    $goal = 'keep';
    foreach ($a['goals'] ?? [] as $g) { $t = is_array($g) ? ($g['type'] ?? '') : ''; if ($t === 'lose') $goal = 'lose'; elseif ($t === 'muscle' && $goal !== 'lose') $goal = 'muscle'; }
    return ['age' => $age, 'height' => $h, 'weight' => $w, 'sex' => $sex, 'goal' => $goal];
}
function food_sessions(int $uid, string $day): array {
    $mon = (new DateTimeImmutable($day))->modify('monday this week')->format('Y-m-d');
    $w = one("SELECT sessions FROM plan_weeks WHERE user_id = ? AND starts_on = ? AND (status IS NULL OR status = 'approved') ORDER BY id DESC LIMIT 1", [$uid, $mon]);
    $dow = (int) (new DateTimeImmutable($day))->format('N');
    return array_values(array_filter($w ? (json_col($w['sessions']) ?? []) : [], fn ($x) => (int) ($x['day'] ?? 0) === $dow && ($x['status'] ?? '') !== 'cancelled'));
}
function food_targets(int $uid, string $day): array {
    $p = food_profile($uid);
    if (!$p) return ['ok' => false, 'reason' => 'Pro výpočet cílů potřebujeme z dotazníku věk, výšku, váhu a pohlaví.'];
    $bmr = 10 * $p['weight'] + 6.25 * $p['height'] - 5 * $p['age'] + ($p['sex'] === 'm' ? 5 : -161);
    $base = $bmr * 1.3;                                           // běžný den bez tréninku
    $sess = food_sessions($uid, $day); $tk = 0.0; $tm = 0; $list = [];
    foreach ($sess as $x) {
        $met = FOOD_MET[$x['sport'] ?? ''] ?? 4.5; $m = (int) ($x['minutes'] ?? 0); $kc = ($met - 1) * $p['weight'] * ($m / 60) * (FOOD_INT[$x['intensity'] ?? 'moderate'] ?? 1);
        $tk += $kc; $tm += $m; $list[] = ['sport' => $x['sport'] ?? '', 'title' => $x['title'] ?? '', 'minutes' => $m, 'kcal' => (int) round($kc)];
    }
    $f = ['lose' => 0.85, 'muscle' => 1.08, 'keep' => 1.0][$p['goal']];
    $kcal = max($bmr * 1.1, ($base + $tk) * $f);
    $pr = $p['weight'] * ($p['goal'] === 'keep' ? 1.6 : 2.0);
    $fat = max($p['weight'] * 0.8, $kcal * 0.27 / 9);
    $carb = max(0, ($kcal - $pr * 4 - $fat * 9) / 4);
    return ['ok' => true, 'kcal' => (int) round($kcal / 10) * 10, 'protein_g' => (int) round($pr), 'carbs_g' => (int) round($carb), 'fat_g' => (int) round($fat),
        'base_kcal' => (int) round($base), 'training_kcal' => (int) round($tk), 'training_minutes' => $tm, 'sessions' => $list, 'goal' => $p['goal'], 'weight' => $p['weight'],
        'note' => 'Orientační odhad podle tvých údajů a plánu na ten den. Trenér ho může upravit.'];
}
function food_entries(int $uid, string $day): array {
    return array_map(fn ($r) => ['id' => (int) $r['id'], 'meal' => $r['meal'], 'name' => $r['name'], 'kcal' => (int) $r['kcal'], 'protein_g' => (float) $r['protein_g'], 'carbs_g' => (float) $r['carbs_g'], 'fat_g' => (float) $r['fat_g']],
        all('SELECT * FROM food_log WHERE user_id = ? AND day = ? ORDER BY id', [$uid, $day]));
}
function food_totals(array $e): array {
    $t = ['kcal' => 0, 'protein_g' => 0.0, 'carbs_g' => 0.0, 'fat_g' => 0.0];
    foreach ($e as $x) foreach ($t as $k => $_) $t[$k] += $x[$k];
    return ['kcal' => (int) $t['kcal'], 'protein_g' => round($t['protein_g']), 'carbs_g' => round($t['carbs_g']), 'fat_g' => round($t['fat_g'])];
}
function food_state(int $uid, string $day): array {
    food_tables();
    $entries = food_entries($uid, $day);
    $water = one('SELECT ml FROM food_water WHERE user_id = ? AND day = ?', [$uid, $day]);
    $week = [];
    for ($i = 6; $i >= 0; $i--) {
        $d = (new DateTimeImmutable($day))->modify("-$i days")->format('Y-m-d');
        $s = one('SELECT COALESCE(SUM(kcal),0) kcal, COUNT(*) n FROM food_log WHERE user_id = ? AND day = ?', [$uid, $d]);
        $week[] = ['day' => $d, 'kcal' => (int) $s['kcal'], 'logged' => (int) $s['n'] > 0, 'target' => food_targets($uid, $d)['kcal'] ?? null];
    }
    $recent = all('SELECT name, kcal, protein_g, carbs_g, fat_g, COUNT(*) c FROM food_log WHERE user_id = ? AND day >= ? GROUP BY name, kcal, protein_g, carbs_g, fat_g ORDER BY c DESC, MAX(id) DESC LIMIT 8', [$uid, (new DateTimeImmutable($day))->modify('-30 days')->format('Y-m-d')]);
    return ['day' => $day, 'targets' => food_targets($uid, $day), 'entries' => $entries, 'totals' => food_totals($entries), 'water_ml' => $water ? (int) $water['ml'] : 0, 'week' => $week,
        'recent' => array_map(fn ($r) => ['name' => $r['name'], 'kcal' => (int) $r['kcal'], 'protein_g' => (float) $r['protein_g'], 'carbs_g' => (float) $r['carbs_g'], 'fat_g' => (float) $r['fat_g']], $recent)];
}

$router->get('/nutrition', function () { $u = auth('client'); return food_state((int) $u['id'], food_day($_GET['day'] ?? null)); });

$router->post('/nutrition/entries', function () {
    $u = auth('client'); food_tables(); rate_limit('food:' . $u['id'], 200, 3600);
    $day = food_day(input('day'));
    $name = mb_substr(trim((string) input('name', '')), 0, 80); if ($name === '') fail(422, 'Napiš, co jsi jedl(a)', ['field' => 'name']);
    $kcal = (int) round(food_num(input('kcal'), 5000)); if ($kcal < 1) fail(422, 'Zadej kalorie (kcal)', ['field' => 'kcal']);
    $meal = in_array(input('meal'), ['snidane', 'obed', 'vecere', 'svacina'], true) ? input('meal') : 'svacina';
    if ((int) one('SELECT COUNT(*) n FROM food_log WHERE user_id = ? AND day = ?', [$u['id'], $day])['n'] >= 60) fail(422, 'Za jeden den je záznamů dost');
    q('INSERT INTO food_log (user_id, day, meal, name, kcal, protein_g, carbs_g, fat_g, created_at) VALUES (?,?,?,?,?,?,?,?,?)',
        [$u['id'], $day, $meal, $name, $kcal, food_num(input('protein_g'), 500), food_num(input('carbs_g'), 1000), food_num(input('fat_g'), 500), now_utc()]);
    return food_state((int) $u['id'], $day);
});
$router->delete('/nutrition/entries/{id}', function ($p) {
    $u = auth('client'); food_tables();
    $r = one('SELECT day FROM food_log WHERE id = ? AND user_id = ?', [$p['id'], $u['id']]) ?? fail(404, 'Záznam nenalezen');
    q('DELETE FROM food_log WHERE id = ? AND user_id = ?', [$p['id'], $u['id']]);
    return food_state((int) $u['id'], substr((string) $r['day'], 0, 10));
});
$router->put('/nutrition/water', function () {
    $u = auth('client'); food_tables();
    $day = food_day(input('day')); $ml = (int) max(0, min(10000, (float) input('ml', 0)));
    q('INSERT INTO food_water (user_id, day, ml) VALUES (?,?,?) ON DUPLICATE KEY UPDATE ml = VALUES(ml)', [$u['id'], $day, $ml]);
    return food_state((int) $u['id'], $day);
});
$router->get('/trainer/clients/{id}/nutrition', function ($p) {
    $t = auth('trainer');
    $c = trainer_client_or_404($t, $p['id']);
    if (function_exists('health_revoked') && health_revoked((int) $c['id'])) fail(403, 'Klient odvolal souhlas se zdravotními údaji');
    return food_state((int) $c['id'], food_day(null));
});
