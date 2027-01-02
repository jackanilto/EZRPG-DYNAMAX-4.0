<?php
/** E-mails do jogo, enviados pelo mail() da hospedagem. O remetente fica em Painel > Nome, idioma e e-mail. */
function mail_ready(): bool
{
    global $setting;
    return filter_var($setting->mail_from ?? '', FILTER_VALIDATE_EMAIL) && preg_match('#^https?://[^\s<>"]+$#', $setting->site_url ?? '');
}

function send_mail(string $to, string $subject, string $text): bool
{
    global $setting, $config_name;
    if (!mail_ready() || !filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    $h = function ($s) { return '=?UTF-8?B?' . base64_encode($s) . '?='; };
    $from = $setting->mail_from;
    $head = ['From' => $h($config_name) . " <$from>", 'MIME-Version' => '1.0', 'Content-Type' => 'text/plain; charset=UTF-8', 'Content-Transfer-Encoding' => 'base64'];
    $body = chunk_split(base64_encode($text));
    // O -f deixa o remetente igual no envelope, o que ajuda a não cair no spam.
    return @mail($to, $h($subject), $body, $head, '-f' . escapeshellcmd($from)) || @mail($to, $h($subject), $body, $head);
}
