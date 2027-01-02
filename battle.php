<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy.
/** Arena: luta entre jogadores. O adversário pode estar offline, então os dois lutam com a mesma IA. */
require_once 'lib.php';
require_once 'lib/monster_ai.php';
require_once 'lib/battle_view.php';
define('PAGENAME', $lang['page_battle']);
$player = check_user($secret_key, $db);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $target = str_in($_POST, 'username');
    $r = $db->transaction(function ($db) use ($player, $target, $lang, $setting) {
        $tid = (int)$db->getone('select `id` from `players` where `username`=?', [$target]);
        if (!$tid) return $lang['error_no_user'];
        if ($tid === (int)$player->id) return $lang['error_attack_self'];
        // Sempre na mesma ordem, para dois ataques cruzados não travarem um ao outro.
        $rows = [];
        foreach ($db->execute('select * from `players` where `id` in (?,?) order by `id` for update', [(int)$player->id, $tid])->all() as $x) $rows[$x['id']] = $x;
        $me = $rows[$player->id];
        $foe = $rows[$tid];
        if ($db->getone('select 1 from `monster_battles` where `player_id`=?', [(int)$me['id']])) return 'Termine antes a sua luta contra o monstro.';
        if ($w = busy($db, (int)$me['id'])) return $w;
        if (busy($db, $tid)) return e($foe['username']) . ' está trabalhando na mina e não pode ser atacado agora.';
        if ($foe['hp'] <= 0) return $lang['error_dead_user'];
        if ($me['energy'] <= 0) return $lang['error_no_energy'];
        if ($me['hp'] <= 0) return $lang['error_dead'];
        if ($foe['level'] < $me['level'] - $setting->battle_min_level) return $lang['error_low_level'];

        $gm = gear($db, $me['id']);
        $gf = gear($db, $tid);
        $a = Battle::fighter(buffed($db, $me) + ['atk' => $gm['ataque'], 'def' => $gm['defesa'], 'dano' => $gm['dano'], 'prot' => $gm['protecao'], 'heals' => 1]);
        $b = Battle::fighter(buffed($db, $foe) + ['atk' => $gf['ataque'], 'def' => $gf['defesa'], 'dano' => $gf['dano'], 'prot' => $gf['protecao'], 'heals' => 1]);
        $ma = $mb = MonsterAI::emptyMemory();
        $mine = $his = '';
        $log = [];
        for ($i = 1, $max = max(1, (int)$setting->battle_round_limit); $i <= $max && $a['hp'] > 0 && $b['hp'] > 0; $i++) {
            $xa = MonsterAI::choose($a, $b, $mb, 6);
            $xb = MonsterAI::choose($b, $a, $ma, 6);
            $hp = [$a['hp'], $b['hp']];
            $ev = Battle::turn($a, $b, $xa, $xb);
            $log[] = ['ev' => $ev, 'hp' => $hp];
            $ma = MonsterAI::observe($ma, $xa);
            $mb = MonsterAI::observe($mb, $xb);
            $mine .= "<h4>Turno $i</h4>" . battle_text($ev, $a['name'], $b['name']);
            foreach ($ev as &$y) $y['who'] = $y['who'] === 'a' ? 'b' : 'a';
            unset($y);
            $his .= "<h4>Turno $i</h4>" . battle_text($ev, $b['name'], $a['name']);
        }
        $show = [$log, $a, $b, $foe['avatar'], $tid];
        $db->execute('update `players` set `hp`=?,`energy`=`energy`-1 where `id`=?', [$a['hp'], (int)$me['id']]);
        $db->execute('update `players` set `hp`=? where `id`=?', [$b['hp'], $tid]);

        if ($a['hp'] > 0 && $b['hp'] > 0) {
            addlog($tid, sprintf($lang['msg_log_draw'], e($a['name'])), $his);
            return ['empate', $lang['msg_battle_draw'], $mine, 0, $show];
        }
        $won = $b['hp'] <= 0;
        [$w, $l] = $won ? [$me, $foe] : [$foe, $me];
        $gold = min((int)$l['gold'], mt_rand(1, max(1, (int)($l['gold'] * 0.2))));
        if ($won) {
            $exp = max(1, $l['level'] * 6 - ($w['level'] - $l['level']) * 3);
            $exp = mt_rand((int)ceil($exp * 0.6), $exp);
        } else {
            $exp = min((int)$l['exp'], $l['level'] * 6);
            $db->execute('update `players` set `exp`=`exp`-? where `id`=?', [$exp, (int)$l['id']]);
        }
        $db->execute('update `players` set `gold`=`gold`-?,`deaths`=`deaths`+1 where `id`=?', [$gold, (int)$l['id']]);
        $db->execute('update `players` set `gold`=`gold`+?,`kills`=`kills`+1 where `id`=?', [$gold, (int)$w['id']]);
        $up = gain_exp($db, $w['id'], $exp);
        if ($won) {
            addlog($tid, sprintf($lang['msg_log_lost'], e($a['name'])), $his);
            return ['vitoria', sprintf($lang['msg_battle_winnings'], $exp, $gold), $mine, $up, $show];
        }
        addlog($tid, $up ? sprintf($lang['msg_log_level'], e($a['name']), $gold) : sprintf($lang['msg_log_won'], e($a['name']), $exp, $gold), $his);
        return ['derrota', sprintf($lang['msg_battle_losses'], $exp, $gold), $mine, 0, $show];
    });
    if (is_string($r)) {
        flash($r, false);
        go('battle.php');
    }
    $player = check_user($secret_key, $db);
    page_top();
    $t = ['vitoria' => 'Vitória!', 'derrota' => 'Você foi derrotado', 'empate' => 'Empate'];
    echo '<div class="fim ' . $r[0] . '"><h2>' . $t[$r[0]] . '</h2><p>' . $r[1] . '</p>' . ($r[3] ? '<p><b>' . $lang['msg_levelup'] . '</b></p>' : '') . '<p><a class="btn claro" href="battle.php">Voltar à arena</a></p></div>';
    [$log, $a, $b, $pic, $tid] = $r[4];
    [$ev, $hp] = stage_events($log, 0);
    echo '<div class="arena"' . stage_data(['heroi' => hero_look($db, (int)$player->id), 'rival' => hero_look($db, $tid), 'monstro' => '', 'eventos' => $ev, 'vida' => $hp, 'caiu' => ['vitoria' => 'b', 'derrota' => 'a'][$r[0]] ?? '']) . '>' . fighter_card($a, avatar_url($player->avatar)) . '<div class="versus">X</div>' . fighter_card($b, avatar_url($pic)) . '</div>' . stage_script();
    echo '<section class="painel diario"><h2>Diário da luta</h2>' . $r[2] . '</section>';
    page_bottom();
    exit;
}

$name = str_in($_GET, 'username');
$from = posint(str_in($_GET, 'fromlevel'));
$to = posint(str_in($_GET, 'tolevel'));
$sql = 'select `id`,`username`,`level`,`avatar`,(select count(*) from `player_mining` w where w.`player_id`=`players`.`id` and w.`started`+w.`hours`*3600>unix_timestamp()) as `mine` from `players` where `id`<>? and `hp`>0 and `level`>=?';
$val = [(int)$player->id, max($from, $player->level - (int)$setting->battle_min_level)];
if ($name !== '') { $sql .= ' and `username` like ?'; $val[] = '%' . addcslashes($name, '%_\\') . '%'; }
if ($to) { $sql .= ' and `level`<=?'; $val[] = $to; }
$list = $db->execute($sql . ' order by `level`, `username` limit 30', $val)->all();

page_top();
?>
<form method="get" action="battle.php" class="filtro">
<label><?= $lang['keyword_username'] ?> <input type="text" name="username" value="<?= e($name) ?>"></label>
<label><?= $lang['keyword_level'] ?> de <input type="text" inputmode="numeric" name="fromlevel" size="4" value="<?= $from ?: '' ?>"></label><label>até <input type="text" inputmode="numeric" name="tolevel" size="4" value="<?= $to ?: '' ?>"></label>
<button class="btn"><?= $lang['keyword_search'] ?></button>
</form>
<?php if (!$list) echo '<p>' . $lang['error_no_players'] . '</p>'; else { ?>
<table id="forum-list" width="100%"><tr><th align="left"><?= $lang['keyword_username'] ?></th><th align="left"><?= $lang['keyword_level'] ?></th><th></th></tr>
<?php foreach ($list as $x): ?>
<tr><td><a href="profile.php?id=<?= e(rawurlencode($x['username'])) ?>"><?= e($x['username']) ?></a></td><td><?= (int)$x['level'] ?></td>
<td><?php if ($x['mine']): ?><span class="suave"><?= icon('mine') ?> Na mina</span><?php else: ?><form method="post" action="battle.php"><input type="hidden" name="username" value="<?= e($x['username']) ?>"><button class="btn"><?= icon('arena') . $lang['keyword_attack'] ?></button></form><?php endif; ?></td></tr>
<?php endforeach; ?></table>
<?php }
page_bottom();
