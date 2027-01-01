<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy.
/** Mensagens entre jogadores. */
require_once 'lib.php';
define('PAGENAME', $lang['page_mail']);
$player = check_user($secret_key, $db);
$id = (int)$player->id;
$act = str_in($_GET, 'act');
$err = '';

if (isset($_POST['sendmail'])) {
    $to = $db->getone('select `id` from `players` where `username`=?', [str_in($_POST, 'to')]);
    $body = str_in($_POST, 'body');
    if (!$to) $err = $lang['error_no_user'];
    elseif ($body === '') $err = $lang['error_enter_message'];
    else {
        $db->autoexecute('mail', ['to' => (int)$to, 'from' => $id, 'subject' => mb_substr(str_in($_POST, 'subject'), 0, 200) ?: 'Sem assunto', 'body' => mb_substr($body, 0, 10000), 'time' => time()]);
        flash(sprintf($lang['msg_mail_sent'], e(str_in($_POST, 'to'))));
        go('mail.php');
    }
    $act = 'compose';
} elseif (isset($_POST['apagar'])) {
    $ids = array_filter(array_map('intval', is_array($_POST['id'] ?? null) ? $_POST['id'] : []));
    foreach ($ids as $x) $db->execute('delete from `mail` where `id`=? and `to`=?', [$x, $id]); // só apaga as próprias
    $ids ? flash($lang['msg_mail_deleted']) : flash($lang['error_select_message'], false);
    go('mail.php');
}

/** Mensagens antigas foram gravadas já com o HTML escapado. */
function mail_text($s) { return html_entity_decode(stripslashes($s), ENT_QUOTES, 'UTF-8'); }

page_top();
echo '<p><a class="btn claro" href="mail.php">' . $lang['keyword_inbox'] . '</a> <a class="btn claro" href="mail.php?act=compose">' . $lang['keyword_compose'] . '</a></p>';
if ($act === 'read') {
    $m = $db->row('select m.*, p.`username` from `mail` m left join `players` p on p.`id`=m.`from` where m.`id`=? and m.`to`=?', [posint(str_in($_GET, 'id')), $id]);
    if ($m) {
        $db->execute("update `mail` set `status`='read' where `id`=?", [(int)$m['id']]);
        $body = mail_text($m['body']);
        $sub = mail_text($m['subject']);
        echo '<fieldset><legend><b>' . e($sub) . '</b></legend>' . $lang['keyword_from'] . ': <a href="profile.php?id=' . e(rawurlencode((string)$m['username'])) . '">' . e($m['username']) . '</a>, ' . date('d/m/Y H:i', $m['time']) . '<p>' . nl2br(e($body)) . '</p></fieldset>'
            . '<form method="post" action="mail.php?act=compose"><input type="hidden" name="to" value="' . e($m['username']) . '"><input type="hidden" name="subject" value="' . e('RE: ' . preg_replace('/^(RE: )+/', '', $sub)) . '"><input type="hidden" name="body" value="' . e("\n\n\n>> " . str_replace("\n", "\n>> ", $body)) . '"><button class="btn">Responder</button></form>'
            . '<form method="post" action="mail.php"><input type="hidden" name="id[]" value="' . (int)$m['id'] . '"><button class="btn claro" name="apagar" value="1">' . $lang['keyword_delete'] . '</button></form>';
    }
} elseif ($act === 'compose') {
    $v = function ($k) { return e(isset($_POST[$k]) && is_string($_POST[$k]) ? $_POST[$k] : str_in($_GET, $k)); };
    if ($err) echo '<div class="aviso erro">' . $err . '</div>';
    echo '<form method="post" action="mail.php?act=compose"><p><label>' . $lang['keyword_to'] . '<br><input type="text" name="to" value="' . $v('to') . '"></label></p><p><label>' . $lang['keyword_subject'] . '<br><input type="text" name="subject" size="40" value="' . $v('subject') . '"></label></p><p><label>' . $lang['keyword_body'] . '<br><textarea name="body" rows="12" style="width:95%">' . "\n" . $v('body') . '</textarea></label></p><button class="btn" name="sendmail" value="1">' . $lang['keyword_send'] . '</button></form>';
} else {
    $list = $db->execute('select m.*, p.`username` from `mail` m left join `players` p on p.`id`=m.`from` where m.`to`=? order by m.`time` desc limit 100', [$id])->all();
    if (!$list) echo '<p>' . $lang['error_no_mail'] . '</p>';
    else {
        echo '<form method="post" action="mail.php"><table id="forum-list" width="100%"><tr><th></th><th align="left">' . $lang['keyword_from'] . '</th><th align="left">' . $lang['keyword_subject'] . '</th><th align="left">' . $lang['keyword_date'] . '</th></tr>';
        foreach ($list as $m) {
            $b = $m['status'] === 'unread' ? ['<b>', '</b>'] : ['', ''];
            echo '<tr><td><input type="checkbox" name="id[]" aria-label="Selecionar" value="' . (int)$m['id'] . '"></td><td>' . $b[0] . e($m['username']) . $b[1] . '</td><td>' . $b[0] . '<a href="mail.php?act=read&id=' . (int)$m['id'] . '">' . e(mail_text($m['subject'])) . '</a>' . $b[1] . '</td><td>' . date('d/m/Y H:i', $m['time']) . '</td></tr>';
        }
        echo '</table><button class="btn claro" name="apagar" value="1" onclick="return confirm(\'Apagar as mensagens marcadas?\')">' . $lang['keyword_delete'] . '</button></form>';
    }
}
page_bottom();
