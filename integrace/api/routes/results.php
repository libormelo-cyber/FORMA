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
