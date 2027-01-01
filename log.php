<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy.
/** Registro de acontecimentos do jogador. */
require_once 'lib.php';
define('PAGENAME', $lang['page_log']);
$player = check_user($secret_key, $db);
$id = (int)$player->id;
$act = str_in($_GET, 'act');

if ($act === 'clear') { // link protegido em core.php
    $db->execute('delete from `user_log` where `player_id`=?', [$id]);
    go('log.php');
}
if ($act === 'read') {
    $l = $db->row('select * from `user_log` where `id`=? and `player_id`=?', [posint(str_in($_GET, 'id')), $id]);
    if (!$l) go('log.php');
    page_top();
    echo '<p>' . sprintf($lang['msg_this_event'], date('d/m/Y H:i', $l['time'])) . '</p>' . $l['full_msg'] . '<p><a href="log.php">' . $lang['keyword_back'] . '</a></p>';
    page_bottom();
    exit;
}
$limit = 20;
$pages = max(1, (int)ceil((int)$db->getone('select count(*) from `user_log` where `player_id`=?', [$id]) / $limit));
$page = max(1, min($pages, posint(str_in($_GET, 'p')) ?: 1));
$list = $db->execute('select * from `user_log` where `player_id`=? order by `id` desc limit ?,?', [$id, ($page - 1) * $limit, $limit])->all();
$db->execute("update `user_log` set `status`='read' where `player_id`=? and `status`='unread'", [$id]);
page_top();
if (!$list) echo $lang['error_no_msg'];
else echo '<p><a href="log.php?act=clear" onclick="return confirm(\'Apagar todo o registro?\')">' . $lang['msg_clear_log'] . '</a></p>';
foreach ($list as $l) {
    echo '<fieldset><legend>' . ($l['status'] === 'unread' ? '<b>' . $lang['keyword_unread'] . '</b>' : $lang['keyword_read']) . ', ' . date('d/m/Y H:i', $l['time']) . '</legend>' . $l['msg']
        . ((string)$l['full_msg'] !== '' ? '<br><a href="log.php?act=read&id=' . (int)$l['id'] . '">' . $lang['keyword_more'] . '</a>' : '') . '</fieldset>';
}
echo pager('log.php?', $page, $pages);
page_bottom();
