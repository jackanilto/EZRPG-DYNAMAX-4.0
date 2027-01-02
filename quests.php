<?php
/** Missões do dia e história. */
require_once 'lib.php';
require_once 'lib/scene.php';
require_once 'lib/wounds.php';
define('PAGENAME', 'Missões');
$player = check_user($secret_key, $db);
$id = (int)$player->id;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $do = str_in($_POST, 'acao');
    $slot = posint(str_in($_POST, 'missao'));
    [$ok, $msg] = $db->transaction(function ($db) use ($id, $do, $slot) {
        $p = $db->row('select * from `players` where `id`=? for update', [$id]);
        $s = story($db, $id);
        if ($do === 'missao') {
            $day = date('Y-m-d');
            $db->execute('update `player_quests` set `claimed`=1 where `player_id`=? and `slot`=? and `day`=? and `done`>=`goal` and `goal`>0 and `claimed`=0', [$id, $slot, $day]);
            if ($db->affected_rows() < 1) return [false, 'Essa missão ainda não terminou, ou o prêmio já foi recebido.'];
            $q = $db->row('select * from `player_quests` where `player_id`=? and `slot`=?', [$id, $slot]);
            [$t, $up] = give_reward($db, $id, ['ouro' => $q['gold'], 'exp' => $q['exp'], $q['material'] => $q['qty']]);
            $msg = "Você recebeu $t.";
            if ((int)$db->getone('select count(*) from `player_quests` where `player_id`=? and `day`=? and `claimed`=1', [$id, $day]) === 3 && $s['last_full'] !== $day) {
                $n = $s['last_full'] === date('Y-m-d', strtotime('yesterday')) ? $s['streak'] + 1 : 1;
                $db->execute('update `player_story` set `streak`=?,`last_full`=? where `player_id`=?', [$n, $day, $id]);
                [$t, $u] = give_reward($db, $id, streak_reward((int)$p['level'], $n));
                $up += $u;
                $msg .= " Quadro completo, <b>$n</b> dia(s) seguido(s): mais $t.";
            }
            return [true, $msg . ($up ? ' <b>Você subiu de nível!</b>' : '')];
        }
        if ($do !== 'capitulo') return [false, 'Ação desconhecida.'];
        $c = STORY[(int)$s['chapter']] ?? null;
        if (!$c || posint(str_in($_POST, 'capitulo')) !== (int)$s['chapter']) return [false, 'Esse capítulo já foi concluído.'];
        if (story_done($db, $p, $s) < $c[5]) return [false, 'Ainda falta terminar este capítulo.'];
        $db->execute('update `player_story` set `chapter`=`chapter`+1,`progress`=0 where `player_id`=?', [$id]);
        [$t, $up] = give_reward($db, $id, $c[8]);
        $end = (int)$s['chapter'] === count(STORY);
        if ($end) $db->execute('update `players` set `rank`=? where `id`=?', [STORY_TITLE, $id]);
        return [true, "Capítulo concluído! Você recebeu $t." . ($end ? ' Agora você tem o título <b>' . STORY_TITLE . '</b>.' : '') . ($up ? ' <b>Você subiu de nível!</b>' : '')];
    });
    flash($msg, $ok);
    go('quests.php');
}

$quests = daily_quests($db, $id);
$s = story($db, $id);
$on = equipped($db, $id);
$day = date('Y-m-d');
$full = $s['last_full'] === $day;
$streak = $full || $s['last_full'] === date('Y-m-d', strtotime('yesterday')) ? (int)$s['streak'] : 0;
$left = strtotime('tomorrow') - time();
page_top();
$n = (int)$s['chapter'];
if ($c = STORY[$n] ?? null) {
    $done = story_done($db, (array)$player, $s);
    $ok = $done >= $c[5];
    $go = $c[4] === 'chefe' ? 'battlem.php?m=' . (int)$db->getone('select `id` from `monsters` where `story`=1 limit 1') : ($c[4] === 'arma' && $db->getone("select 1 from `items` i join `blueprint_items` b on b.`id`=i.`item_id` where i.`player_id`=? and b.`type`='weapon'", [$id]) ? 'inventory.php' : $c[7]);
    echo scene($on, $c[2], $c[1]) . '<section class="painel capitulo"><small class="suave">Capítulo ' . $n . ' de ' . count(STORY) . '</small><h2>' . $c[0] . '</h2><p>' . $c[3] . '</p>'
        . '<p class="objetivo"><b>' . $c[6] . '</b></p>' . bar($done, $c[5], 'exp') . reward_list($c[8])
        . ($ok ? '<form method="post" action="quests.php"><input type="hidden" name="capitulo" value="' . $n . '"><button class="btn" name="acao" value="capitulo">Concluir capítulo</button></form>' : '<p><a class="btn" href="' . $go . '">Ir agora</a></p>') . '</section>';
} else echo scene($on, 'parado', 'campo') . '<section class="painel capitulo"><small class="suave">História concluída</small><h2>' . STORY_TITLE . '</h2><p>' . STORY_END . '</p></section>';

echo '<h2>Quadro da taverna</h2><p class="suave">Três missões por dia. Trocam em ' . span($left) . '.</p><div class="missoes">';
foreach ($quests as $q) {
    $name = $q['event'] === 'alvo' ? e((string)$db->getone('select `username` from `monsters` where `id`=?', [(int)$q['target']])) : '';
    [$t, $url, $ico] = quest_text($q, $name);
    $ok = $q['done'] >= $q['goal'];
    echo '<section class="painel missao' . ($q['claimed'] ? ' feita' : '') . '"><h3>' . icon($ico) . $t . '</h3>' . bar($q['done'], $q['goal'], 'exp') . reward_list(['ouro' => $q['gold'], 'exp' => $q['exp'], $q['material'] => $q['qty']])
        . ($q['claimed'] ? '<p class="ganho">Prêmio recebido</p>' : ($ok ? '<form method="post" action="quests.php"><input type="hidden" name="acao" value="missao"><button class="btn cheio" name="missao" value="' . (int)$q['slot'] . '">Receber</button></form>' : '<a class="btn claro cheio" href="' . $url . '">Ir agora</a>')) . '</section>';
}
echo '</div><section class="painel"><h2>Dias seguidos</h2><p>Complete as três missões todo dia. O prêmio cresce até o sétimo dia, que também dá um cristal. Se pular um dia, volta ao começo.</p><ol class="sequencia">';
$at = $streak ? ($streak - 1) % 7 + 1 : 0;
if ($at === 7 && !$full) $at = 0;
for ($i = 1; $i <= 7; $i++) {
    $real = $streak - $at + $i;
    $r = streak_reward((int)$player->level, max(1, $real));
    echo '<li' . ($i <= $at ? ' class="feito"' : '') . '><b>Dia ' . $i . '</b>' . number_format($r['ouro'], 0, ',', '.') . ($r['cristal'] ? '<img src="' . material_img('cristal') . '" alt="e 1 cristal" title="Mais 1 cristal">' : '') . '</li>';
}
echo '</ol></section>';
page_bottom();
