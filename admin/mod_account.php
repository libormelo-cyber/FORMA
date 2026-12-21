<?php
if ($method === 'POST') {
    csrf_check();
    $new = (string) ($_POST['new'] ?? '');
    if (!password_verify((string) ($_POST['current'] ?? ''), $me['pass_hash'])) {
        back_with('Stávající heslo nesouhlasí.', 'err', a('account'));
    }
    if (mb_strlen($new) < 10 || $new !== (string) ($_POST['new2'] ?? '')) {
        back_with('Nové heslo musí mít nejméně 10 znaků a do obou políček musíte napsat totéž.', 'err', a('account'));
    }
    $hash = password_hash($new, PASSWORD_DEFAULT);
    q('UPDATE users SET pass_hash = ? WHERE id = ?', [$hash, $me['id']]);
    session_regenerate_id(true);
    $_SESSION['pw'] = substr(hash('sha256', $hash), 0, 24);
    back_with('Heslo je změněné. Příště se přihlaste novým.', 'ok', a('account'));
}
?>
<h1>Můj účet</h1>
<div class="panel"><p><strong><?= e($me['name'] ?: $me['email']) ?></strong> · <?= e($me['email']) ?><br><?= e(ROLES[$role][0]) ?> – <?= e(ROLES[$role][1]) ?></p></div>
<form method="post" class="panel form narrow"><?= csrf_field() ?><h2>Změnit heslo</h2>
  <label>Stávající heslo<input type="password" name="current" required autocomplete="current-password"></label>
  <label>Nové heslo <?= hint('Nejméně 10 znaků.') ?><input type="password" name="new" required minlength="10" autocomplete="new-password"></label>
  <label>Nové heslo ještě jednou<input type="password" name="new2" required minlength="10" autocomplete="new-password"></label>
  <label class="check"><input type="checkbox" data-show-password> Zobrazit hesla</label>
  <button class="btn big" type="submit">Změnit heslo</button>
</form>
