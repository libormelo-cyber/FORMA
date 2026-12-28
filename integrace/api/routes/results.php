<?php
/** @var Router $router */
// Výsledky pro klienta: souhrny, týdenní a měsíční vývoj, osobní rekordy (nejlepší časy) a srozumitelné věty.
// GET /api/results            – pro přihlášeného klienta
// GET /api/trainer/clients/{id}/results – totéž pro trenéra klienta

const RES_LABEL = ['beh' => 'Běh', 'cyklistika' => 'Cyklistika', 'plavani' => 'Plavání', 'chuze' => 'Chůze', 'turistika' => 'Turistika', 'yoga' => 'Jóga', 'fitness' => 'Posilování'];

function res_tz(): DateTimeZone { return new DateTimeZone(defined('TZ_LOCAL') ? TZ_LOCAL : 'Europe/Prague'); }
function res_local(string $utc): DateTimeImmutable { return (new DateTimeImmutable($utc . ' UTC'))->setTimezone(res_tz()); }
function res_fmt_time(int $sec): string {
    $h = intdiv($sec, 3600); $m = intdiv($sec % 3600, 60); $s = $sec % 60;
    return $h > 0 ? sprintf('%d:%02d:%02d', $h, $m, $s) : sprintf('%d:%02d', $m, $s);
}
function res_pct(float $now, float $before): ?int { return $before > 0 ? (int) round(($now - $before) / $before * 100) : null; }

function results_for(int $uid): array {
    $logs = all('SELECT w.id, s.slug AS sport, w.performed_at, w.duration_min, w.distance_km, w.avg_hr, w.active_kcal
                   FROM workout_logs w LEFT JOIN sports s ON s.id = w.sport_id
                  WHERE w.user_id = ? AND w.performed_at >= ? ORDER BY w.performed_at DESC LIMIT 3000', [$uid, now_utc('-2 years')]);
    $today = new DateTimeImmutable('today', res_tz());
    $monday = $today->modify('monday this week');
    $monthStart = $today->modify('first day of this month');
    $prevMonthStart = $monthStart->modify('-1 month');

    // ---- týdny (12) a měsíce (12)
    $weeks = []; for ($i = 11; $i >= 0; $i--) { $d = $monday->modify("-$i weeks")->format('Y-m-d'); $weeks[$d] = ['start' => $d, 'workouts' => 0, 'minutes' => 0, 'km' => 0.0]; }
    $months = []; for ($i = 11; $i >= 0; $i--) { $d = $monthStart->modify("-$i months")->format('Y-m'); $months[$d] = ['month' => $d, 'workouts' => 0, 'minutes' => 0, 'km' => 0.0]; }
    $bySport = []; $activeWeeks = []; $days = [];
    $tot = ['workouts' => 0, 'minutes' => 0, 'km' => 0.0]; $sportsUsed = [];
    $recs = [];                      // [sport => [klíč => záznam]]
    $consider = function (string $sport, string $key, string $label, float $value, bool $lowerBetter, array $l, string $text, ?string $extra = null) use (&$recs) {
        $cur = $recs[$sport][$key] ?? null;
        if ($cur && ($lowerBetter ? $value >= $cur['value'] : $value <= $cur['value'])) return;
        $recs[$sport][$key] = ['key' => $key, 'label' => $label, 'value' => $value, 'text' => $text, 'extra' => $extra, 'workout_id' => (int) $l['id'], 'achieved_on' => res_local($l['performed_at'])->format('Y-m-d')];
    };

    foreach ($logs as $l) {
        $sport = $l['sport'] ?? 'other';
        $loc = res_local($l['performed_at']);
        $wk = $loc->modify('monday this week')->format('Y-m-d'); $mo = $loc->format('Y-m');
        $min = (int) $l['duration_min']; $km = (float) ($l['distance_km'] ?? 0);
        if (isset($weeks[$wk])) { $weeks[$wk]['workouts']++; $weeks[$wk]['minutes'] += $min; $weeks[$wk]['km'] += $km; }
        if (isset($months[$mo])) { $months[$mo]['workouts']++; $months[$mo]['minutes'] += $min; $months[$mo]['km'] += $km; }
        $activeWeeks[$wk] = true; $days[$loc->format('Y-m-d')] = true;
        $tot['workouts']++; $tot['minutes'] += $min; $tot['km'] += $km; $sportsUsed[$sport] = true;
        if ($loc >= $today->modify('-90 days')) {
            $b = &$bySport[$sport]; $b ??= ['sport' => $sport, 'label' => RES_LABEL[$sport] ?? 'Jiné', 'workouts' => 0, 'minutes' => 0, 'km' => 0.0];
            $b['workouts']++; $b['minutes'] += $min; $b['km'] += $km; unset($b);
        }
        $sec = $min * 60;
        $consider('all', 'longest_time', 'Nejdelší trénink', $min, false, $l, $min . ' min', RES_LABEL[$sport] ?? null);
        // vzdálenostní rekordy (z celých aktivit, ne z úseků: kdo běží 5,2 km, má čas na „pětku“ jen přibližně)
        if ($km >= 0.5 && $sec > 0) {
            if ($sport === 'beh') {
                $pace = $sec / $km;
                foreach ([['5k', '5 km', 4.9, 5.6, 5.0], ['10k', '10 km', 9.8, 11.0, 10.0], ['21k', 'Půlmaraton', 20.8, 22.5, 21.0975]] as [$k, $lab, $lo, $hi, $std]) {
                    if ($km >= $lo && $km <= $hi) $consider('beh', $k, $lab, $pace * $std, true, $l, res_fmt_time((int) round($pace * $std)), 'tempo ' . res_fmt_time((int) round($pace)) . ' /km');
                }
                if ($km >= 3) $consider('beh', 'pace', 'Nejrychlejší tempo (3 km a víc)', $pace, true, $l, res_fmt_time((int) round($pace)) . ' /km', round($km, 1) . ' km');
                $consider('beh', 'longest', 'Nejdelší běh', $km, false, $l, round($km, 1) . ' km', $min . ' min');
            } elseif ($sport === 'cyklistika') {
                if ($km >= 10) $consider('cyklistika', 'speed', 'Nejvyšší průměrná rychlost (10 km a víc)', $km / ($sec / 3600), false, $l, round($km / ($sec / 3600), 1) . ' km/h', round($km, 1) . ' km');
                $consider('cyklistika', 'longest', 'Nejdelší vyjížďka', $km, false, $l, round($km, 1) . ' km', $min . ' min');
            } elseif ($sport === 'plavani') {
                if ($km >= 0.2) $consider('plavani', 'pace100', 'Nejlepší tempo na 100 m (200 m a víc)', $sec / ($km * 10), true, $l, res_fmt_time((int) round($sec / ($km * 10))) . ' /100 m', round($km * 1000) . ' m');
                $consider('plavani', 'longest', 'Nejdelší plavání', $km, false, $l, round($km * 1000) . ' m', $min . ' min');
            } elseif ($sport === 'chuze' || $sport === 'turistika') {
                $consider($sport, 'longest', $sport === 'turistika' ? 'Nejdelší túra' : 'Nejdelší procházka', $km, false, $l, round($km, 1) . ' km', $min . ' min');
            }
        }
    }
    // ---- série týdnů a dnů
    $streakWeeks = 0; $w = $monday;
    if (empty($activeWeeks[$w->format('Y-m-d')])) $w = $w->modify('-1 week');           // letošní týden ještě nemusí být hotový
    while (!empty($activeWeeks[$w->format('Y-m-d')])) { $streakWeeks++; $w = $w->modify('-1 week'); }
    $bestWeek = null;
    foreach ($weeks as $x) if (!$bestWeek || $x['minutes'] > $bestWeek['minutes']) $bestWeek = $x;

    // ---- porovnání s minulým měsícem
    $cur = $months[$monthStart->format('Y-m')] ?? ['workouts' => 0, 'minutes' => 0, 'km' => 0.0];
    $prev = $months[$prevMonthStart->format('Y-m')] ?? ['workouts' => 0, 'minutes' => 0, 'km' => 0.0];

    // ---- plán: splněno za poslední 4 týdny (zrušené tréninky se nepočítají)
    $done = 0; $total = 0;
    foreach (all("SELECT sessions FROM plan_weeks WHERE user_id = ? AND (status IS NULL OR status = 'approved') ORDER BY week_no DESC LIMIT 4", [$uid]) as $pw)
        foreach (json_col($pw['sessions']) ?? [] as $x) { if (($x['status'] ?? '') === 'cancelled') continue; $total++; if (!empty($x['done'])) $done++; }

    // ---- věty pro běžného člověka
    $tips = [];
    $p = res_pct((float) $cur['minutes'], (float) $prev['minutes']);
    if ($cur['workouts'] === 0 && $prev['workouts'] === 0) $tips[] = 'Zatím tu nemáme žádné tréninky. První zapsaný se ukáže tady.';
    elseif ($p !== null && $p >= 10) $tips[] = "Tento měsíc jsi cvičil(a) o $p % déle než minulý. Výborně.";
    elseif ($p !== null && $p <= -20) $tips[] = 'Tento měsíc je tréninků míň než minule. Stačí přidat jeden krátký a jsi zpátky.';
    if ($streakWeeks >= 2) $tips[] = "Cvičíš $streakWeeks týdny v řadě.";
    if ($total > 0) $tips[] = 'Plán za poslední 4 týdny: splněno ' . $done . ' z ' . $total . ' (' . (int) round($done / $total * 100) . ' %).';
    $newRec = 0;
    foreach ($recs as $sp => $list) foreach ($list as $r)
        if ($newRec < 3 && $r['achieved_on'] >= $today->modify('-14 days')->format('Y-m-d') && $sp !== 'all' && $r['key'] !== 'longest') { $tips[] = 'Nový osobní rekord: ' . $r['label'] . ' – ' . $r['text'] . '.'; $newRec++; }

    $order = ['beh', 'cyklistika', 'plavani', 'turistika', 'chuze', 'all'];
    $records = [];
    foreach ($order as $sp) if (!empty($recs[$sp])) $records[] = ['sport' => $sp, 'label' => $sp === 'all' ? 'Celkově' : (RES_LABEL[$sp] ?? $sp), 'items' => array_values($recs[$sp])];
    // ---- odznaky (dobrovolná motivace: ukazují, co už je hotové a kolik chybí)
    $have = fn (string $sp, string $k) => !empty($recs[$sp][$k]);
    $mk = function (string $key, string $icon, string $title, string $desc, float $cur, float $target) { return ['key' => $key, 'icon' => $icon, 'title' => $title, 'desc' => $desc, 'current' => round(min($cur, $target), 1), 'target' => $target, 'earned' => $cur >= $target]; };
    $badges = [
        $mk('first', '🌱', 'První krok', 'Zapiš první trénink', $tot['workouts'], 1),
        $mk('w10', '🔟', 'Rozjeto', '10 tréninků', $tot['workouts'], 10),
        $mk('w50', '💪', 'Pravidelný', '50 tréninků', $tot['workouts'], 50),
        $mk('w100', '🏆', 'Stovka', '100 tréninků', $tot['workouts'], 100),
        $mk('s2', '🔥', 'Dva týdny v řadě', 'Cvič 2 týdny po sobě', $streakWeeks, 2),
        $mk('s4', '🔥', 'Měsíc v řadě', 'Cvič 4 týdny po sobě', $streakWeeks, 4),
        $mk('s12', '⚡', 'Čtvrtletí v řadě', 'Cvič 12 týdnů po sobě', $streakWeeks, 12),
        $mk('h10', '⏱️', '10 hodin pohybu', 'Součet všech tréninků', $tot['minutes'] / 60, 10),
        $mk('h50', '⏱️', '50 hodin pohybu', 'Součet všech tréninků', $tot['minutes'] / 60, 50),
        $mk('km50', '🗺️', '50 kilometrů', 'Naběhat, nachodit a najet dohromady', $tot['km'], 50),
        $mk('km250', '🗺️', '250 kilometrů', 'Naběhat, nachodit a najet dohromady', $tot['km'], 250),
        $mk('km1000', '🚀', '1000 kilometrů', 'Naběhat, nachodit a najet dohromady', $tot['km'], 1000),
        $mk('r5', '🏃', 'Běžecká pětka', 'Uběhni 5 km v jednom běhu', $have('beh', '5k') ? 1 : 0, 1),
        $mk('r10', '🏃', 'Desítka', 'Uběhni 10 km v jednom běhu', $have('beh', '10k') ? 1 : 0, 1),
        $mk('r21', '🥇', 'Půlmaraton', 'Uběhni 21 km v jednom běhu', $have('beh', '21k') ? 1 : 0, 1),
        $mk('multi', '🎯', 'Všestranný', 'Vyzkoušej 3 různé sporty', count($sportsUsed), 3),
        $mk('plan', '✅', 'Plán splněn', 'Splň celý plán za 4 týdny (min. 3 tréninky)', ($total >= 3 && $done >= $total) ? 1 : 0, 1),
    ];
    $disp = fn ($x) => ['minutes' => (int) $x['minutes'], 'workouts' => (int) $x['workouts'], 'km' => round((float) $x['km'], 1)];

    return [
        'this_month' => $disp($cur), 'last_month' => $disp($prev),
        'change_minutes_pct' => $p,
        'streak_weeks' => $streakWeeks, 'active_days_total' => count($days),
        'best_week' => $bestWeek && $bestWeek['minutes'] > 0 ? ['start' => $bestWeek['start']] + $disp($bestWeek) : null,
        'weeks' => array_values(array_map(fn ($x) => ['start' => $x['start']] + $disp($x), $weeks)),
        'months' => array_values(array_map(fn ($x) => ['month' => $x['month']] + $disp($x), $months)),
        'by_sport' => array_values(array_map(fn ($x) => ['sport' => $x['sport'], 'label' => $x['label']] + $disp($x), $bySport)),
        'plan' => ['done' => $done, 'total' => $total],
        'records' => $records,
        'tips' => $tips,
        'totals' => ['workouts' => $tot['workouts'], 'minutes' => $tot['minutes'], 'km' => round($tot['km'], 1)],
        'badges' => $badges,
    ];
}

$router->get('/results', function () {
    $u = auth('client');
    return results_for((int) $u['id']);
});
$router->get('/trainer/clients/{id}/results', function ($p) {
    $t = auth('trainer');
    $c = trainer_client_or_404($t, $p['id']);
    if (health_revoked((int) $c['id'])) fail(403, 'Klient odvolal souhlas se zdravotními údaji');
    return results_for((int) $c['id']);
});

// Přehled všech online klientů trenéra: kdo cvičí, kdo vypadává, kdo plní plán. Slouží jako „ranní kontrola“.
$router->get('/trainer/overview', function () {
    $t = auth('trainer');
    $cs = all("SELECT u.id, u.name FROM users u WHERE u.trainer_id = ? AND u.deleted_at IS NULL ORDER BY u.name", [$t['id']]);
    $out = [];
    foreach ($cs as $c) {
        $uid = (int) $c['id'];
        if (function_exists('health_revoked') && health_revoked($uid)) { $out[] = ['id' => $uid, 'name' => $c['name'], 'status' => 'private']; continue; }
        $r = results_for($uid);
        $last = one('SELECT MAX(performed_at) m FROM workout_logs WHERE user_id = ?', [$uid])['m'] ?? null;
        $days = $last ? (int) floor((time() - strtotime($last . ' UTC')) / 86400) : null;
        $wk = $r['weeks'][11] ?? ['minutes' => 0, 'workouts' => 0]; $pw = $r['weeks'][10] ?? ['minutes' => 0];
        $adh = $r['plan']['total'] ? (int) round($r['plan']['done'] / $r['plan']['total'] * 100) : null;
        $status = $days === null ? 'new' : ($days >= 14 ? 'lost' : ($days >= 7 || ($adh !== null && $adh < 40) ? 'risk' : 'ok'));
        $food = null;
        if (function_exists('food_tables')) {
            food_tables();
            $f = one('SELECT COUNT(DISTINCT day) d, SUM(kcal) k FROM food_log WHERE user_id = ? AND day >= ?', [$uid, (new DateTimeImmutable('-6 days'))->format('Y-m-d')]);
            if ((int) $f['d'] >= 3) $food = ['avg_kcal' => (int) round($f['k'] / $f['d']), 'target' => food_targets($uid, food_day(null))['kcal'] ?? null, 'days' => (int) $f['d']];
        }
        // upozornění pro trenéra: bolest, chybějící plán na příští týden, nezhodnocený týden
        $alerts = [];
        $tz = new DateTimeZone(TZ_LOCAL);
        $today = new DateTimeImmutable('today', $tz);
        $pw0 = one('SELECT week_no, checkin, starts_on FROM plan_weeks WHERE user_id = ? ORDER BY week_no DESC LIMIT 1', [$uid]);
        $pain = one("SELECT week_no FROM plan_weeks WHERE user_id = ? AND checkin IS NOT NULL AND checkin LIKE '%\"pain\":true%' AND starts_on >= ? ORDER BY week_no DESC LIMIT 1", [$uid, $today->modify('-28 days')->format('Y-m-d')]);
        if ($pain) $alerts[] = ['type' => 'pain', 'text' => 'Hlásí bolest (týden ' . $pain['week_no'] . ')'];
        if ($pw0) {
            $nextMon = $today->modify('monday next week')->format('Y-m-d');
            if (($pw0['starts_on'] ?? '') < $nextMon) $alerts[] = ['type' => 'no_plan', 'text' => 'Nemá naplánovaný příští týden'];
            if (!$pw0['checkin'] && ($pw0['starts_on'] ?? '9') < $today->modify('-7 days')->format('Y-m-d')) $alerts[] = ['type' => 'no_review', 'text' => 'Nezhodnotil(a) týden ' . $pw0['week_no'] . ', stačí se mu připomenout'];
        }
        $out[] = ['alerts' => $alerts, 'id' => $uid, 'name' => $c['name'], 'status' => $status, 'days_since' => $days, 'week_minutes' => (int) $wk['minutes'], 'prev_week_minutes' => (int) $pw['minutes'],
            'week_workouts' => (int) $wk['workouts'], 'plan_pct' => $adh, 'streak_weeks' => $r['streak_weeks'], 'month_minutes' => $r['this_month']['minutes'],
            'month_change_pct' => $r['change_minutes_pct'], 'food' => $food, 'new_records' => count(array_filter($r['tips'], fn ($x) => strpos($x, 'Nový osobní rekord') === 0))];
    }
    $rank = ['lost' => 0, 'risk' => 1, 'new' => 2, 'ok' => 3, 'private' => 4];
    usort($out, fn ($a, $b) => [(int) !(array_filter($a['alerts'] ?? [], fn ($x) => $x['type'] === 'pain')), $rank[$a['status']], $a['name']] <=> [(int) !(array_filter($b['alerts'] ?? [], fn ($x) => $x['type'] === 'pain')), $rank[$b['status']], $b['name']]);
    return ['clients' => $out, 'summary' => ['total' => count($out), 'lost' => count(array_filter($out, fn ($x) => $x['status'] === 'lost')), 'risk' => count(array_filter($out, fn ($x) => $x['status'] === 'risk')), 'ok' => count(array_filter($out, fn ($x) => $x['status'] === 'ok'))]];
});
