<?php
require_once dirname(__DIR__) . '/inc/schema.php';
$fields = [
    'Firma' => [
        'company_name' => ['Název firmy', 'text'], 'company_tagline' => ['Slogan v hlavičce', 'text'], 'address' => ['Adresa', 'area'],
        'ico' => ['IČ', 'text'], 'dic' => ['DIČ', 'text'], 'register' => ['Zápis v obchodním rejstříku', 'area'],
    ],
    'Kontakty' => [
        'phone' => ['Telefon', 'text'], 'email' => ['Obecný e-mail', 'text'],
        'sales_name' => ['Odbyt – jméno', 'text'], 'sales_email' => ['Odbyt – e-mail', 'text'], 'sales_phone' => ['Odbyt – telefon', 'text'],
    ],
    'Poptávky' => [
        'inquiry_email' => ['E-mail, kam chodí poptávky a zprávy', 'text'],
        'mail_from' => ['Odesílatel e-mailů z webu (adresa na doméně webu)', 'text'],
    ],
    'Úvodní stránka' => [
        'hero_title' => ['Hlavní nadpis', 'text'], 'hero_text' => ['Úvodní text', 'area'],
        'usp' => ['Výhody – jedna na řádek ve tvaru „Titulek|Popis“', 'area'], 'meta_description' => ['Popis webu pro vyhledávače', 'area'],
    ],
];
if ($method === 'POST') {
    csrf_check();
    $do = (string) ($_POST['do'] ?? '');
    if ($do === 'test_mail') {
        $to = trim((string) ($_POST['test_to'] ?? ''));
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            back_with('Napište platnou e-mailovou adresu.', 'err', a('settings'));
        }
        if (rate_hit('testmail:' . $me['id'], 5, 3600)) {
            back_with('Zkušebních e-mailů už bylo hodně, zkuste to za hodinu.', 'err', a('settings'));
        }
        rate_add('testmail:' . $me['id']);
        $ok = mail_send($to, 'Zkušební e-mail z webu', "Tohle je zkušební zpráva z administrace webu.\nPokud ji čtete, odesílání funguje.\n");
        back_with($ok ? "Server zprávu přijal k odeslání na $to z adresy " . mail_sender() . '. Zkontrolujte schránku i spam.' : 'Server e-mail nepřijal. Obraťte se na poskytovatele hostingu.', $ok ? 'ok' : 'err', a('settings'));
    }
    if ($do === 'save') {
        setting_save('mail_customer', empty($_POST['mail_customer']) ? '0' : '1');
        setting_save('mail_company', empty($_POST['mail_company']) ? '0' : '1');
        foreach ($fields as $group) {
            foreach ($group as $k => $_) {
                $v = trim((string) ($_POST[$k] ?? ''));
                if (in_array($k, ['inquiry_email', 'email', 'sales_email', 'mail_from'], true) && $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
                    back_with('Neplatný e-mail v poli: ' . $k, 'err', a('settings'));
                }
                setting_save($k, mb_substr($v, 0, 2000));
            }
        }
        back_with('Nastavení bylo uloženo.', 'ok', a('settings'));
    }
}
?>
<h1>Nastavení webu</h1>
<form method="post" class="panel form" data-warn><?= csrf_field() ?><input type="hidden" name="do" value="save">
  <h2>E-maily z webu</h2>
  <label class="switch"><input type="checkbox" name="mail_customer" value="1" <?= mail_enabled('mail_customer') ? 'checked' : '' ?>> <span><b>Posílat zákazníkovi potvrzení</b><?= hint('Po odeslání poptávky nebo zprávy mu přijde e-mail s přehledem.') ?></span></label>
  <label class="switch"><input type="checkbox" name="mail_company" value="1" <?= mail_enabled('mail_company') ? 'checked' : '' ?>> <span><b>Posílat upozornění firmě</b><?= hint('Na adresu uvedenou níže v poli „E-mail, kam chodí poptávky a zprávy“.') ?></span></label>
<?php foreach ($fields as $group => $items): ?>
  <h2><?= e($group) ?></h2>
  <?php foreach ($items as $k => [$label, $type]): ?>
    <label><?= e($label) ?>
      <?php if ($type === 'area'): ?><textarea name="<?= e($k) ?>" rows="<?= $k === 'usp' ? 6 : 3 ?>"><?= e(setting($k)) ?></textarea>
      <?php else: ?><input type="text" name="<?= e($k) ?>" value="<?= e(setting($k)) ?>"><?php endif; ?></label>
  <?php endforeach; ?>
<?php endforeach; ?>
  <div class="savebar"><button class="btn big" type="submit">Uložit nastavení</button></div>
</form>
<form method="post" class="panel form narrow"><?= csrf_field() ?><input type="hidden" name="do" value="test_mail">
  <h2>Vyzkoušet odesílání</h2>
  <label>Poslat zkušební e-mail na <input type="email" name="test_to" required placeholder="vas@email.cz"></label>
  <button class="btn ghost" type="submit">Odeslat zkoušku</button>
</form>
