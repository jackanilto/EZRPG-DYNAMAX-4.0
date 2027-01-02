<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy.
/** Perfil de um jogador. */
require_once 'lib.php';
define('PAGENAME', $lang['page_profile']);
$player = check_user($secret_key, $db);
$x = $db->row('select * from `players` where `username`=?', [str_in($_GET, 'id')]);
if (!$x) go('members.php');
$u = e(rawurlencode($x['username']));
page_top();
echo '<div class="arena"><div class="lutador"><img src="' . avatar_url($x['avatar']) . '" alt=""></div><div class="ficha"><h2>' . e($x['username']) . '</h2>' . ($x['rank'] !== '' && $x['rank'] !== 'Membro' ? '<p class="titulo-jogador">' . e($x['rank']) . '</p>' : '')
    . $lang['keyword_level'] . ': <b>' . (int)$x['level'] . '</b><br>' . $lang['keyword_status'] . ': <b>' . $lang[$x['hp'] > 0 ? 'keyword_alive' : 'keyword_dead'] . '</b><br>'
    . $lang['keyword_kills'] . ': <b>' . (int)$x['kills'] . '</b><br>' . $lang['keyword_deaths'] . ': <b>' . (int)$x['deaths'] . '</b><br>'
    . $lang['keyword_registered'] . ': ' . date('d/m/Y', $x['registered']) . '<br>' . $lang['keyword_age'] . ': ' . intdiv(time() - $x['registered'], 86400) . ' ' . $lang['keyword_days']
    . ($x['sig'] !== '' ? '<p><i>' . nl2br(e($x['sig'])) . '</i></p>' : '');
if ((int)$x['id'] !== (int)$player->id) {
    echo '<form method="post" action="battle.php"><input type="hidden" name="username" value="' . e($x['username']) . '"><button class="btn">' . $lang['keyword_attack'] . '</button> <a class="btn claro" href="mail.php?act=compose&to=' . $u . '">' . $lang['keyword_mail'] . '</a></form>';
}
echo '</div></div>';
page_bottom();
