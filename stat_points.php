<?php
/*************************************/
/*           ezRPG script            */
/*         Written by Zeggy          */
/*************************************/
require_once("lib.php");

// Garante UTF-8
if (!headers_sent()) {
    header('Content-Type: text/html; charset=utf-8');
}


define("PAGENAME", $lang['page_stats']);
$player = check_user($secret_key, $db);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $opt = [
        '0' => ['strength', 0, $lang['msg_trained_str']],
        '1' => ['vitality', 20, $lang['msg_trained_vit']],
        '2' => ['agility', 0, $lang['msg_trained_agi']],
    ][str_in($_POST, 'act')] ?? null;
    if ($opt) {
        $db->execute("UPDATE `players` SET `stat_points`=`stat_points`-1, `{$opt[0]}`=`{$opt[0]}`+1, `maxhp`=`maxhp`+? WHERE `id`=? AND `stat_points`>0", [$opt[1], (int)$player->id]);
        if ($db->affected_rows() > 0) flash(sprintf($opt[2], $player->{$opt[0]} + 1));
    }
    go('stat_points.php');
}

page_top();
$stats = [
    ['arm', $lang['keyword_strength'], 'Aumenta o dano dos seus golpes.', $player->strength],
    ['heart', $lang['keyword_vitality'], 'Dá 20 de vida máxima e reduz o dano que você recebe.', $player->vitality],
    ['wind', $lang['keyword_agility'], 'Age primeiro, erra menos e às vezes bate duas vezes.', $player->agility],
];
?>
<section class="painel"><p><?= $player->stat_points > 0 ? sprintf($lang['msg_stats_greeting'], $player->stat_points) : $lang['error_no_statpoints2'] ?></p>
<?php foreach ($stats as $i => $s): ?>
<div class="atributo"><?= icon($s[0]) ?><div><b><?= $s[1] ?></b><small><?= $s[2] ?></small></div><span class="valor"><?= (int)$s[3] ?></span>
<?php if ($player->stat_points > 0): ?><form method="post" action="stat_points.php"><input type="hidden" name="act" value="<?= $i ?>"><button class="mais" aria-label="Somar 1 em <?= e($s[1]) ?>"><?= icon('plus') ?></button></form><?php endif; ?></div>
<?php endforeach; ?></section>
<?php page_bottom();
