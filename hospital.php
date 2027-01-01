<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy.
/** Hospital. */
require_once 'lib.php';
define('PAGENAME', $lang['page_hospital']);
$player = check_user($secret_key, $db);
$rate = max(0, (int)$setting->hospital_rate);
$cost = ($player->maxhp - $player->hp) * $rate;
// Quem não tem ouro para tudo pode pagar uma cura parcial.
$part = $rate > 0 ? min($player->maxhp - $player->hp, intdiv((int)$player->gold, $rate)) : 0;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $hp = str_in($_POST, 'quanto') === 'parte' ? $part : $player->maxhp - $player->hp;
    if ($db->getone('select 1 from `monster_battles` where `player_id`=?', [(int)$player->id])) {
        flash('Você está no meio de uma luta. Termine ou fuja antes de se curar.', false);
    } elseif ($hp > 0) {
        $db->execute('update `players` set `gold`=`gold`-?,`hp`=`hp`+? where `id`=? and `gold`>=? and `hp`+?<=`maxhp`', [$hp * $rate, $hp, (int)$player->id, $hp * $rate, $hp]);
        $db->affected_rows() > 0 ? flash($hp === $part && $part < $player->maxhp - $player->hp ? "Você recuperou $hp de vida." : $lang['msg_healed']) : flash($lang['error_gold'], false);
    }
    go('hospital.php');
}
page_top();
echo '<section class="painel"><p><b>' . $lang['npc_hospital'] . ':</b> <i>' . ($cost || $player->hp < $player->maxhp ? sprintf($lang['msg_hospital'], $cost) : $lang['msg_full_health']) . '</i></p>' . bar($player->hp, $player->maxhp, 'vida');
if ($player->hp < $player->maxhp) {
    echo '<form method="post" action="hospital.php">';
    if ($player->gold >= $cost) echo '<button class="btn" name="quanto" value="tudo">' . $lang['keyword_heal'] . '</button>';
    elseif ($part > 0) echo '<p>Seu ouro não paga a cura completa.</p><button class="btn" name="quanto" value="parte">Recuperar ' . $part . ' de vida por ' . $part * $rate . ' de ouro</button>';
    else echo '<p>Você está sem ouro. Sua vida volta sozinha na virada do dia, ou <a href="search.php">explore</a> para achar ouro.</p>';
    echo '</form>';
}
echo '</section>';
page_bottom();
