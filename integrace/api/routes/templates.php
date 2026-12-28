<?php
/** @var Router $router */
// Šablony týdenních plánů pro trenéry.
// GET    /api/trainer/templates                  – vlastní šablony + startovací sady
// POST   /api/trainer/templates                  – uložit ({name, week_id} z týdne klienta, {name, sessions}, nebo {name, from_starter})
// PATCH  /api/trainer/templates/{id}             – přejmenovat / poznámka
// DELETE /api/trainer/templates/{id}
// POST   /api/trainer/clients/{id}/apply-template – vložit do konceptu týdne klienta ({template_id, day, scale?, approved?})

const TPL_KEEP = ['day', 'sport', 'title', 'summary', 'minutes', 'intensity', 'kind', 'zone', 'why', 'blocks', 'steps', 'coach_note', 'stretches'];

// Startovací sady: ukázka, jak šablona vypadá; trenér si je zkopíruje a upraví.
const TPL_STARTERS = [
    's1' => ['name' => 'Běh pro začátečníka (3 týdně)', 'note' => 'Klidný základ, pomalu navyšovat délku.', 'sessions' => [
        ['day' => 1, 'sport' => 'beh', 'title' => 'Lehký běh', 'minutes' => 30, 'intensity' => 'easy', 'summary' => 'Střídat běh a chůzi, mluvit v celých větách'],
        ['day' => 3, 'sport' => 'beh', 'title' => 'Běh s chůzí', 'minutes' => 25, 'intensity' => 'easy', 'summary' => 'Kratší, klidně svižnější chůze mezi úseky'],
        ['day' => 6, 'sport' => 'beh', 'title' => 'Delší klidný běh', 'minutes' => 40, 'intensity' => 'easy', 'summary' => 'Hlavně pomalu, o tempo nejde']]],
    's2' => ['name' => 'Tři sporty: plavání, kolo, běh + síla', 'note' => 'Základ pro triatlonistu nebo všestranného sportovce, ~7 h.', 'sessions' => [
        ['day' => 1, 'sport' => 'plavani', 'title' => 'Plavání technika', 'minutes' => 40, 'intensity' => 'moderate', 'summary' => 'Technika, pak souvislé úseky'],
        ['day' => 3, 'sport' => 'cyklistika', 'title' => 'Kolo lehce', 'minutes' => 60, 'intensity' => 'easy', 'summary' => 'Rovnoměrně, stálá kadence'],
        ['day' => 4, 'sport' => 'beh', 'title' => 'Běh svižně', 'minutes' => 40, 'intensity' => 'moderate', 'summary' => 'Střední tempo'],
        ['day' => 5, 'sport' => 'fitness', 'title' => 'Posilování celé tělo', 'minutes' => 45, 'intensity' => 'moderate', 'summary' => 'Základní cviky, střed těla'],
        ['day' => 6, 'sport' => 'cyklistika', 'title' => 'Dlouhá jízda', 'minutes' => 120, 'intensity' => 'easy', 'summary' => 'Klidně, hlídat pití a jídlo'],
        ['day' => 7, 'sport' => 'beh', 'title' => 'Klidný běh', 'minutes' => 50, 'intensity' => 'easy', 'summary' => 'Doběhnout rozcvičeně, bez tlaku']]],
    's3' => ['name' => 'Kolo + síla', 'note' => 'Pro cyklisty, kteří chtějí být silnější.', 'sessions' => [
        ['day' => 2, 'sport' => 'cyklistika', 'title' => 'Kolo svižně', 'minutes' => 60, 'intensity' => 'moderate', 'summary' => 'Střední tempo'],
        ['day' => 3, 'sport' => 'fitness', 'title' => 'Posilování nohy a střed těla', 'minutes' => 45, 'intensity' => 'moderate', 'summary' => 'Dřepy, výpady, plank'],
        ['day' => 5, 'sport' => 'cyklistika', 'title' => 'Kolo lehce', 'minutes' => 45, 'intensity' => 'easy', 'summary' => 'Uvolnit nohy'],
        ['day' => 6, 'sport' => 'fitness', 'title' => 'Posilování horní tělo', 'minutes' => 50, 'intensity' => 'moderate', 'summary' => 'Tahy, tlaky, ramena'],
        ['day' => 7, 'sport' => 'cyklistika', 'title' => 'Dlouhá jízda', 'minutes' => 150, 'intensity' => 'easy', 'summary' => 'Klidně, bez honění tempa']]],
    's4' => ['name' => 'Regenerační týden (víc sportů)', 'note' => 'Čtvrtý týden cyklu: poloviční objem, vše lehce.', 'sessions' => [
        ['day' => 2, 'sport' => 'plavani', 'title' => 'Plavání lehce', 'minutes' => 30, 'intensity' => 'easy', 'summary' => 'Uvolnit tělo'],
        ['day' => 3, 'sport' => 'joga', 'title' => 'Jóga a mobilita', 'minutes' => 30, 'intensity' => 'easy', 'summary' => 'Kyčle, záda, ramena'],
        ['day' => 5, 'sport' => 'chuze', 'title' => 'Procházka', 'minutes' => 45, 'intensity' => 'easy', 'summary' => 'Svižná chůze v přírodě'],
        ['day' => 6, 'sport' => 'beh', 'title' => 'Lehký běh', 'minutes' => 30, 'intensity' => 'easy', 'summary' => 'Pomalu a krátce']]],
    's5' => ['name' => 'Posilování 3× + chůze', 'note' => 'Základ pro začátečníka v posilovně.', 'sessions' => [
        ['day' => 1, 'sport' => 'fitness', 'title' => 'Posilování A', 'minutes' => 50, 'intensity' => 'moderate', 'summary' => 'Dřep, tlak, tah'],
        ['day' => 3, 'sport' => 'fitness', 'title' => 'Posilování B', 'minutes' => 50, 'intensity' => 'moderate', 'summary' => 'Mrtvý tah, přítahy, ramena'],
        ['day' => 5, 'sport' => 'fitness', 'title' => 'Posilování C', 'minutes' => 50, 'intensity' => 'moderate', 'summary' => 'Celé tělo, střed těla'],
        ['day' => 7, 'sport' => 'chuze', 'title' => 'Procházka', 'minutes' => 45, 'intensity' => 'easy', 'summary' => 'Svižně, venku']]],
];

function tpl_tables(): void {
    static $ok = false; if ($ok) return;
    db()->exec('CREATE TABLE IF NOT EXISTS plan_templates (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, trainer_id INT UNSIGNED NOT NULL, name VARCHAR(80) NOT NULL, note VARCHAR(300) NULL,
        sessions MEDIUMTEXT NOT NULL, created_at DATETIME NOT NULL, KEY ix_pt_trainer (trainer_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $ok = true;
}
function tpl_clean(array $sessions): array {
    $out = [];
    foreach ($sessions as $x) { if (!is_array($x)) continue; $out[] = array_intersect_key($x, array_flip(TPL_KEEP)); }
    return trainer_clean_sessions($out);
}
function tpl_summary(array $s): array {
    $min = 0; $sports = [];
    foreach ($s as $x) { $min += (int) ($x['minutes'] ?? 0); $sports[$x['sport']] = ($sports[$x['sport']] ?? 0) + (int) ($x['minutes'] ?? 0); }
    return ['sessions' => count($s), 'minutes' => $min, 'sports' => (object) $sports];
}
function tpl_row(array $r): array {
    $s = json_col($r['sessions']) ?? [];
    return ['id' => (int) $r['id'], 'name' => $r['name'], 'note' => $r['note'], 'sessions' => $s, 'created_at' => $r['created_at']] + tpl_summary($s);
}

$router->get('/trainer/templates', function () {
    $t = auth('trainer'); tpl_tables();
    $starters = [];
    foreach (TPL_STARTERS as $id => $s) $starters[] = ['id' => $id, 'name' => $s['name'], 'note' => $s['note'], 'sessions' => $s['sessions']] + tpl_summary($s['sessions']);
    return ['templates' => array_map('tpl_row', all('SELECT * FROM plan_templates WHERE trainer_id = ? ORDER BY id DESC LIMIT 100', [$t['id']])), 'starters' => $starters];
});

$router->post('/trainer/templates', function () {
    $t = auth('trainer'); tpl_tables();
    rate_limit('tpl:' . $t['id'], 60, 3600);
    if ((int) one('SELECT COUNT(*) n FROM plan_templates WHERE trainer_id = ?', [$t['id']])['n'] >= 100) fail(422, 'Máš už 100 šablon, nějaké smaž');
    $name = mb_substr(trim((string) input('name', '')), 0, 80);
    $note = mb_substr(trim((string) input('note', '')), 0, 300) ?: null;
    if (input('from_starter')) {
        $s = TPL_STARTERS[(string) input('from_starter')] ?? fail(404, 'Startovací sada neexistuje');
        $sessions = tpl_clean($s['sessions']); $name = $name ?: $s['name']; $note = $note ?: $s['note'];
    } elseif (input('week_id')) {
        $w = one('SELECT pw.sessions, pw.user_id FROM plan_weeks pw JOIN users u ON u.id = pw.user_id WHERE pw.id = ? AND u.trainer_id = ?', [(int) input('week_id'), $t['id']]) ?? fail(404, 'Týden nenalezen');
        $sessions = tpl_clean(array_values(array_filter(json_col($w['sessions']) ?? [], fn ($x) => ($x['status'] ?? '') !== 'cancelled')));
    } else {
        $sessions = tpl_clean((array) input('sessions', []));
    }
    if ($name === '') fail(422, 'Pojmenuj šablonu', ['field' => 'name']);
    if (!$sessions) fail(422, 'Šablona nemá žádný trénink');
    q('INSERT INTO plan_templates (trainer_id, name, note, sessions, created_at) VALUES (?,?,?,?,?)', [$t['id'], $name, $note, json_encode($sessions, JSON_UNESCAPED_UNICODE), now_utc()]);
    return tpl_row(one('SELECT * FROM plan_templates WHERE id = ?', [insert_id()]));
});

$router->patch('/trainer/templates/{id}', function ($p) {
    $t = auth('trainer'); tpl_tables();
    $r = one('SELECT * FROM plan_templates WHERE id = ? AND trainer_id = ?', [$p['id'], $t['id']]) ?? fail(404, 'Šablona nenalezena');
    $name = mb_substr(trim((string) input('name', $r['name'])), 0, 80); if ($name === '') fail(422, 'Pojmenuj šablonu');
    $note = array_key_exists('note', body()) ? (mb_substr(trim((string) input('note')), 0, 300) ?: null) : $r['note'];
    q('UPDATE plan_templates SET name = ?, note = ? WHERE id = ?', [$name, $note, $r['id']]);
    return tpl_row(one('SELECT * FROM plan_templates WHERE id = ?', [$r['id']]));
});

$router->delete('/trainer/templates/{id}', function ($p) {
    $t = auth('trainer'); tpl_tables();
    q('DELETE FROM plan_templates WHERE id = ? AND trainer_id = ?', [$p['id'], $t['id']]);
    return ['ok' => true];
});

// Vložení šablony do konceptu týdne klienta (pondělí v příštích týdnech). Stejná pravidla jako ruční uložení konceptu.
$router->post('/trainer/clients/{id}/apply-template', function ($p) {
    $t = auth('trainer'); tpl_tables(); frame_tables();
    $c = trainer_client_or_404($t, $p['id']);
    $tid = (string) input('template_id', '');
    if (isset(TPL_STARTERS[$tid])) $src = TPL_STARTERS[$tid]['sessions'];
    else $src = json_col((one('SELECT sessions FROM plan_templates WHERE id = ? AND trainer_id = ?', [(int) $tid, $t['id']]) ?? fail(404, 'Šablona nenalezena'))['sessions']) ?? [];
    $day = draft_day((string) input('day', ''));
    $scale = max(0.5, min(1.5, (float) input('scale', 1)));
    $src = array_map(function ($x) use ($scale) { if ($scale != 1.0 && !empty($x['minutes'])) $x['minutes'] = max(10, (int) (round($x['minutes'] * $scale / 5) * 5)); if ($scale != 1.0) unset($x["steps"]); return $x; }, $src);
    $new = training_sync_compensation(training_keep_choices([], tpl_clean($src)));
    $old = draft_for((int) $c['id'], $day);
    $json = json_encode($new, JSON_UNESCAPED_UNICODE);
    $note = mb_substr(trim((string) input('trainer_note', '')), 0, 1000) ?: ($old['trainer_note'] ?? null);
    $ok = input('approved') ? 1 : 0;
    if ($old) q('UPDATE plan_drafts SET sessions = ?, trainer_note = ?, approved = ?, trainer_id = ?, updated_at = ? WHERE id = ?', [$json, $note, $ok, $t['id'], now_utc(), $old['id']]);
    else q('INSERT INTO plan_drafts (user_id, starts_on, sessions, trainer_note, approved, trainer_id, updated_at) VALUES (?,?,?,?,?,?,?)', [$c['id'], $day, $json, $note, $ok, $t['id'], now_utc()]);
    return trainer_frame_data($c);
});
