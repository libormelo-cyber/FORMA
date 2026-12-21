<?php
declare(strict_types=1);

/** Je daný druh e-mailu zapnutý? V ukázkovém režimu je ve výchozím stavu vše vypnuté. */
function mail_enabled(string $key): bool
{
    return setting($key, cfg('demo') ? '0' : '1') === '1';
}

function mail_host(): string
{
    $h = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $h = preg_replace('~^www\.|:\d+$~', '', $h);
    return preg_match('~^[a-z0-9.-]+\.[a-z]{2,}$~', $h) ? $h : 'localhost';
}

/** Adresa odesílatele. Ukázka posílá z domény, na které běží, jinak by zprávy padaly do spamu. */
function mail_sender(): string
{
    $default = 'web@' . mail_host();
    return cfg('demo') ? $default : setting('mail_from', $default);
}

function mail_send(string $to, string $subject, string $text, ?string $html = null, ?string $replyTo = null): bool
{
    $clean = fn(string $s): string => trim(str_replace(["\r", "\n", "\0"], ' ', $s));
    $to = $clean($to);
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $from = $clean(mail_sender());
    $headers = ['From: ' . mb_encode_mimeheader($clean(setting('company_name', 'Qualitop')), 'UTF-8') . ' <' . $from . '>', 'MIME-Version: 1.0'];
    if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
        $headers[] = 'Reply-To: ' . $clean($replyTo);
    }
    $part = fn(string $type, string $c): string => "Content-Type: $type; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($c));
    if ($html === null) {
        $headers[] = 'Content-Type: text/plain; charset=UTF-8';
        $headers[] = 'Content-Transfer-Encoding: base64';
        $body = chunk_split(base64_encode($text));
    } else {
        $b = 'qt' . bin2hex(random_bytes(12));
        $headers[] = 'Content-Type: multipart/alternative; boundary="' . $b . '"';
        $body = "--$b\r\n" . $part('text/plain', $text) . "--$b\r\n" . $part('text/html', $html) . "--$b--\r\n";
    }
    // místní vývoj: místo odeslání uložit do složky
    if ($dir = cfg('mail_log')) {
        return (bool) file_put_contents($dir . '/' . date('His') . '-' . bin2hex(random_bytes(3)) . '.eml',
            "To: $to\r\nSubject: " . $clean($subject) . "\r\n" . implode("\r\n", $headers) . "\r\n\r\n" . $body);
    }
    return @mail($to, mb_encode_mimeheader($clean($subject), 'UTF-8'), $body, implode("\r\n", $headers));
}

/**
 * Potvrzení zákazníkovi. Záměrně neobsahuje jméno ani volný text z formuláře,
 * aby se formulář nedal zneužít k rozesílání cizích zpráv.
 */
function mail_confirmation(string $to, int $number, array $items, bool $isInquiry): bool
{
    if (!mail_enabled('mail_customer')) {
        return false;
    }
    $key = 'mailc:' . substr(hash('sha256', mb_strtolower($to)), 0, 32);
    if (rate_hit($key, 3, 86400)) {
        return false;
    }
    rate_add($key);

    $company = setting('company_name');
    $phone = setting('sales_phone', setting('phone'));
    $sales = setting('sales_email', setting('email'));
    $what = $isInquiry ? 'poptávku' : 'zprávu';
    $subject = ($isInquiry ? "Potvrzení poptávky č. $number" : "Potvrzení přijetí zprávy č. $number") . " – $company";
    $lead = "děkujeme, přijali jsme Vaši $what č. $number. " . ($isInquiry ? 'Ozveme se Vám s cenovou nabídkou a termínem dodání.' : 'Ozveme se Vám co nejdříve.');

    $text = "Dobrý den,\n\n$lead\n";
    $rows = '';
    foreach ($items as $it) {
        $text .= "\n- {$it['name']}" . (!empty($it['code']) ? " (kód {$it['code']})" : '') . ": {$it['qty']} {$it['unit']}";
        $rows .= '<tr><td style="padding:10px 0;border-bottom:1px solid #e3eae9">' . e($it['name'])
            . (!empty($it['code']) ? '<br><span style="color:#647674;font-size:13px">kód ' . e($it['code']) . '</span>' : '')
            . '</td><td style="padding:10px 0 10px 12px;border-bottom:1px solid #e3eae9;text-align:right;white-space:nowrap"><b>' . (int) $it['qty'] . '</b> ' . e($it['unit']) . '</td></tr>';
    }
    $text .= "\n\nPotřebujete něco doplnit? Odpovězte na tento e-mail nebo zavolejte na $phone.\n\n$company\n" . str_replace("\n", ', ', setting('address')) . "\n$sales\n";

    $html = '<!DOCTYPE html><html lang="cs"><body style="margin:0;background:#f2f6f5;font-family:Arial,Helvetica,sans-serif;color:#101c1b">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:24px 12px">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;background:#fff;border-radius:14px;overflow:hidden">'
        . '<tr><td style="background:#0c8a77;color:#fff;padding:24px 28px;font-size:22px;font-weight:bold">' . e($company) . '</td></tr>'
        . '<tr><td style="padding:28px;font-size:15px;line-height:1.6"><p style="margin:0 0 12px">Dobrý den,</p><p style="margin:0 0 20px">' . e($lead) . '</p>'
        . ($rows ? '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:20px">' . $rows . '</table>' : '')
        . '<p style="margin:0">Potřebujete něco doplnit? Odpovězte na tento e-mail nebo zavolejte na <b>' . e($phone) . '</b>.</p></td></tr>'
        . '<tr><td style="background:#f6f8f8;padding:18px 28px;font-size:13px;color:#647674">' . e($company) . '<br>' . nl2br(e(setting('address'))) . '<br>' . e($sales) . '</td></tr>'
        . '</table></td></tr></table></body></html>';

    return mail_send($to, $subject, $text, $html, $sales);
}
