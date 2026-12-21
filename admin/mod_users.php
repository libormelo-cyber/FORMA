<?php
if ($method === 'POST') {
    csrf_check();
    $do = (string) ($_POST['do'] ?? '');
    $back = a('users');
    $newRole = (string) ($_POST['role'] ?? '');
    $u = q_one('SELECT * FROM users WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
    $admins = (int) q_val("SELECT COUNT(*) FROM users WHERE role = 'admin'");

    if ($do === 'add') {
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $pw = (string) ($_POST['password'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($pw) < 10 || !isset(ROLES[$newRole])) {
            back_with('Vyplňte platný e-mail, heslo (nejméně 10 znaků) a vyberte roli.', 'err', $back);
        }
        if (q_val('SELECT id FROM users WHERE email = ?', [$email])) {
            back_with('Člověk s tímto e-mailem už účet má.', 'err', $back);
        }
        q('INSERT INTO users (email, name, pass_hash, role, created) VALUES (?,?,?,?,?)',
            [$email, mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 120), password_hash($pw, PASSWORD_DEFAULT), $newRole, date('Y-m-d H:i:s')]);
        back_with("Účet pro $email je vytvořený. Heslo mu předejte, znovu už ho neuvidíte.", 'ok', $back);
    }
    if (!$u || (int) $u['id'] === (int) $me['id']) {
        back_with('Vlastní účet tady upravit nejde. Heslo si změníte v části „Můj účet“.', 'err', $back);
    }
    if ($do === 'role' && isset(ROLES[$newRole])) {
        if ($u['role'] === 'admin' && $newRole !== 'admin' && $admins < 2) {
            back_with('Musí zůstat alespoň jeden správce webu.', 'err', $back);
        }
        q('UPDATE users SET role = ? WHERE id = ?', [$newRole, $u['id']]);
        back_with($u['email'] . ' má teď roli ' . ROLES[$newRole][0] . '.', 'ok', $back);
    }
    if ($do === 'reset') {
        $pw = (string) ($_POST['password'] ?? '');
        if (mb_strlen($pw) < 10) {
            back_with('Heslo musí mít nejméně 10 znaků.', 'err', $back);
        }
        q('UPDATE users SET pass_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
        back_with('Nové heslo pro ' . $u['email'] . ' je nastavené.', 'ok', $back);
    }
    if ($do === 'delete') {
        if ($u['role'] === 'admin' && $admins < 2) {
            back_with('Posledního správce webu smazat nejde.', 'err', $back);
        }
        q('DELETE FROM users WHERE id = ?', [$u['id']]);
        back_with('Účet byl smazán.', 'ok', $back);
    }
    redirect($back);
}
$users = q_all('SELECT * FROM users ORDER BY id');
$roleSelect = function (string $selected): string {
    $h = '<select name="role" required>';
    foreach (ROLES as $k => [$label]) {
        $h .= '<option value="' . $k . '"' . ($k === $selected ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    return $h . '</select>';
};
?>
<h1>Uživatelé</h1>
<div class="panel"><h2>Co která role umí</h2>
  <dl class="roles"><?php foreach (ROLES as [$label, $desc]): ?><dt><?= e($label) ?></dt><dd><?= e($desc) ?></dd><?php endforeach; ?></dl>
</div>
<?php foreach ($users as $u): $self_ = (int) $u['id'] === (int) $me['id']; ?>
<div class="panel user">
  <div><strong><?= e($u['name'] ?: $u['email']) ?></strong><?= $self_ ? ' <span class="tag">to jste vy</span>' : '' ?><div class="muted small"><?= e($u['email']) ?></div></div>
  <?php if ($self_): ?><div><?= e(ROLES[$u['role']][0] ?? $u['role']) ?></div>
  <?php else: ?>
    <form method="post" class="row-form"><?= csrf_field() ?><input type="hidden" name="do" value="role"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>"><?= $roleSelect((string) $u['role']) ?><button class="btn sm" type="submit">Změnit roli</button></form>
    <details class="more"><summary>Nové heslo / smazat</summary>
      <form method="post" class="row-form"><?= csrf_field() ?><input type="hidden" name="do" value="reset"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
        <input type="text" name="password" minlength="10" required placeholder="nové heslo" autocomplete="off"><button class="btn ghost sm" type="button" data-generate>Vygenerovat</button><button class="btn sm" type="submit">Nastavit heslo</button></form>
      <?= delete_form(a('users'), (int) $u['id'], 'účet ' . $u['email']) ?>
    </details>
  <?php endif; ?>
</div>
<?php endforeach; ?>
<form method="post" class="panel form"><?= csrf_field() ?><input type="hidden" name="do" value="add"><h2>Přidat nového člověka</h2>
  <label>Jméno<input type="text" name="name" maxlength="120" placeholder="např. Jana Nováková"></label>
  <label>E-mail <?= hint('Tímto e-mailem se bude přihlašovat.') ?><input type="email" name="email" required></label>
  <label>Role <?= hint('Vyberte podle tabulky nahoře, co má dělat.') ?><?= $roleSelect('produkty') ?></label>
  <label>Heslo <?= hint('Nejméně 10 znaků. Nejjednodušší je nechat ho vygenerovat a opsat si ho.') ?><input type="text" name="password" required minlength="10" autocomplete="off"></label>
  <button class="btn ghost" type="button" data-generate>Vygenerovat heslo</button>
  <button class="btn big" type="submit">Vytvořit účet</button>
</form>
