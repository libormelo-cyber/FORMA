<?php
// očekává: $errors, $old, $token, $msgLabel, $isInquiry
$fe = fn($k) => '<span class="field-err" id="err-' . $k . '">' . e($errors[$k] ?? '') . '</span>';
$ov = fn($k) => e($old[$k] ?? '');
$bad = fn($k) => isset($errors[$k]) ? ' bad' : '';
$choice = function (string $name, array $options) use ($old): string {
    $sel = $old[$name] ?? array_key_first($options);
    $h = '<div class="choices">';
    foreach ($options as $v => $label) {
        $h .= '<label class="choice"><input type="radio" name="' . $name . '" value="' . e($v) . '"' . ($sel === $v ? ' checked' : '') . '><span>' . e($label) . '</span></label>';
    }
    return $h . '</div>';
};
?>
<?php if ($errors): ?>
  <div class="alert" role="alert"><?php foreach ($errors as $k => $m): if (is_int($k)): ?><div><?= e($m) ?></div><?php endif; endforeach; ?>
  <?php if (array_filter(array_keys($errors), 'is_string')): ?><div>Zkontrolujte prosím označená pole.</div><?php endif; ?></div>
<?php endif; ?>
<input type="hidden" name="_t" value="<?= e($token) ?>">
<div class="hp" aria-hidden="true"><label>Web <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

<fieldset class="fs"><legend>Kontaktní osoba</legend>
  <div class="form-grid">
    <label class="field<?= $bad('name') ?>"><span>Jméno a příjmení <i>*</i></span><input type="text" name="name" required maxlength="160" autocomplete="name" value="<?= $ov('name') ?>" data-check="name" aria-describedby="err-name"><?= $fe('name') ?></label>
    <label class="field<?= $bad('email') ?>"><span>E-mail <i>*</i></span><input type="email" name="email" required maxlength="190" autocomplete="email" value="<?= $ov('email') ?>" data-check="email" aria-describedby="err-email"><?= $fe('email') ?><button type="button" class="suggest" hidden></button></label>
    <label class="field<?= $bad('phone') ?>"><span>Telefon</span><input type="tel" name="phone" maxlength="50" autocomplete="tel" value="<?= $ov('phone') ?>" placeholder="+420" data-check="phone" aria-describedby="err-phone"><?= $fe('phone') ?></label>
    <div class="field"><span>Jak se vám máme ozvat?</span><?= $choice('reply_by', ['email' => 'E-mailem', 'phone' => 'Telefonicky']) ?></div>
  </div>
</fieldset>

<fieldset class="fs"><legend>Firma <small>nepovinné</small></legend>
  <div class="form-grid">
    <div class="field"><label for="f-ico"><span>IČO</span></label>
      <div class="with-btn"><input id="f-ico" type="text" name="ico" maxlength="10" inputmode="numeric" value="<?= $ov('ico') ?>" data-check="ico" aria-describedby="err-ico"><button type="button" class="btn btn-ghost btn-sm" data-ares="<?= e(url('ares')) ?>">Doplnit firmu</button></div><?= $fe('ico') ?></div>
    <label class="field"><span>Název firmy</span><input type="text" name="company" maxlength="190" autocomplete="organization" value="<?= $ov('company') ?>"></label>
  </div>
</fieldset>

<?php if ($isInquiry): ?>
<fieldset class="fs"><legend>Dodání</legend>
  <div class="form-grid">
    <div class="field"><span>Způsob</span><?= $choice('delivery', ['doprava' => 'Doprava k nám', 'odber' => 'Osobní odběr']) ?></div>
    <div class="field"><span>Termín</span><?= $choice('term', ['brzy' => 'Co nejdříve', 'mesic' => 'Do měsíce', 'info' => 'Jen zjišťuji cenu']) ?></div>
  </div>
</fieldset>
<?php endif; ?>

<label class="field full<?= $bad('message') ?>"><span><?= e($msgLabel) ?></span><textarea name="message" rows="5" maxlength="4000" data-count<?= $isInquiry ? '' : ' required data-check="message"' ?>><?= $ov('message') ?></textarea><small class="counter" aria-live="polite"></small><?= $fe('message') ?></label>

<label class="check<?= $bad('gdpr') ?>"><input type="checkbox" name="gdpr" value="1" required data-check="gdpr"> <span>Souhlasím se zpracováním osobních údajů za účelem vyřízení <?= $isInquiry ? 'poptávky' : 'zprávy' ?>. <i>*</i></span><?= $fe('gdpr') ?></label>
