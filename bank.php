<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy.
/** Banco. */
require_once 'lib.php';
define('PAGENAME', $lang['page_bank']);
$player = check_user($secret_key, $db);
$free = $setting->bank_limit_type === 'unlimited';
$bank_limit = (int)$setting->bank_limit * ($setting->bank_limit_type === 'variable' ? $player->level : 1);
$rate = (int)$setting->bank_interest_rate;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $id = (int)$player->id;
    // A condição vai dentro do próprio UPDATE: dois cliques ao mesmo tempo não duplicam ouro.
    if (isset($_POST['deposit'])) {
        $v = posint(str_in($_POST, 'deposit'));
        if (!$v || $v > $player->gold) flash($lang['error_deposit'], false);
        elseif (!$free && $player->bank + $v > $bank_limit) flash($lang['error_bank_limit'], false);
        else {
            $db->execute('update `players` set `gold`=`gold`-?,`bank`=`bank`+? where `id`=? and `gold`>=?' . ($free ? '' : ' and `bank`+' . $v . '<=' . $bank_limit), [$v, $v, $id, $v]);
            $db->affected_rows() > 0 ? flash($lang['msg_deposit']) : flash($lang['error_deposit'], false);
        }
    } elseif (isset($_POST['withdraw'])) {
        $v = posint(str_in($_POST, 'withdraw'));
        if ($v) $db->execute('update `players` set `gold`=`gold`+?,`bank`=`bank`-? where `id`=? and `bank`>=?', [$v, $v, $id, $v]);
        $v && $db->affected_rows() > 0 ? flash($lang['msg_withdraw']) : flash($lang['error_withdraw'], false);
    } elseif (isset($_POST['interest'])) {
        $db->execute('update `players` set `gold`=`gold`+floor(`bank`*?/100),`interest`=1 where `id`=? and `interest`=0', [$rate, $id]);
        $db->affected_rows() > 0 ? flash($lang['msg_interest_collected']) : flash($lang['error_interest'], false);
    }
    go('bank.php');
}
$room = $free ? (int)$player->gold : max(0, min((int)$player->gold, $bank_limit - $player->bank));
/** Formulário de quantia com atalhos. */
$box = function ($name, $label, $max) {
    echo '<form method="post" action="bank.php" class="formulario"><label>Quantia<input type="text" inputmode="numeric" name="' . $name . '" value="' . $max . '"></label><div class="abas">';
    foreach (['25%' => 4, '50%' => 2, 'Tudo' => 1] as $t => $d) echo '<button type="button" class="btn claro" data-valor="' . intdiv($max, $d) . '">' . $t . '</button>';
    echo '</div><button class="btn cheio"' . ($max ? '' : ' disabled') . '>' . $label . '</button></form>';
};
page_top();
?>
<p><b><?= $lang['npc_bank'] ?>:</b> <i><?= $lang['msg_bank_greeting'] ?></i> O ouro guardado aqui não se perde nas derrotas.</p>
<div class="grade">
<section class="painel"><h2><?= $lang['keyword_deposit'] ?></h2><p>Na mão: <span class="ouro"><?= number_format($player->gold, 0, ',', '.') ?></span></p><?php $box('deposit', $lang['keyword_deposit'], $room); ?></section>
<section class="painel"><h2><?= $lang['keyword_withdraw'] ?></h2><p>No banco: <span class="ouro"><?= number_format($player->bank, 0, ',', '.') ?></span><?= $free ? '' : ' de ' . number_format($bank_limit, 0, ',', '.') ?></p><?php $box('withdraw', $lang['keyword_withdraw'], (int)$player->bank); ?></section>
<section class="painel"><h2><?= $lang['keyword_interest'] ?></h2><p><?= sprintf($lang['msg_interest_rate'], $rate) ?><br><?= sprintf($lang['msg_daily_interest'], intdiv($player->bank * $rate, 100)) ?></p>
<form method="post" action="bank.php"><button class="btn cheio" name="interest" value="1"<?= $player->interest ? ' disabled' : '' ?>><?= $lang['keyword_collect'] ?></button></form><?= $player->interest ? '<p class="suave">' . $lang['error_interest'] . '</p>' : '' ?></section>
</div>
<?php page_bottom();
