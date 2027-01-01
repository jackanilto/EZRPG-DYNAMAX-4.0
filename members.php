<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy.
/** Lista de jogadores, do maior nível para o menor. */
require_once 'lib.php';
define('PAGENAME', $lang['page_members']);
$player = check_user($secret_key, $db);
$limit = max(5, (int)$setting->members_default_limit);
$total = (int)$db->getone('select count(*) from `players`');
$pages = max(1, (int)ceil($total / $limit));
$page = max(1, min($pages, posint(str_in($_GET, 'p')) ?: 1));
page_top();
echo '<p>' . $lang['keyword_total'] . ': <b>' . $total . '</b></p>' . pager('members.php?', $page, $pages);
echo '<table id="forum-list" width="100%"><tr><th align="left">' . $lang['keyword_username'] . '</th><th align="left">' . $lang['keyword_level'] . '</th><th align="left">' . $lang['keyword_actions'] . '</th></tr>';
foreach ($db->execute('select `id`,`username`,`level` from `players` order by `level` desc,`exp` desc limit ?,?', [($page - 1) * $limit, $limit])->all() as $m) {
    $u = e(rawurlencode($m['username']));
    $me = (int)$m['id'] === (int)$player->id;
    echo '<tr><td><a href="profile.php?id=' . $u . '">' . ($me ? '<b>' . e($m['username']) . '</b>' : e($m['username'])) . '</a></td><td>' . (int)$m['level'] . '</td><td>'
        . ($me ? '' : '<a href="mail.php?act=compose&to=' . $u . '">' . $lang['keyword_mail'] . '</a> | <a href="battle.php?username=' . $u . '">' . $lang['keyword_attack'] . '</a>') . '</td></tr>';
}
echo '</table>';
page_bottom();
