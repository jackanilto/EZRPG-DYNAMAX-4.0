<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy.
/** Batalha por turnos contra monstros. */
require_once 'lib.php';
require_once 'lib/monster_ai.php';
require_once 'lib/battle_view.php';
require_once 'lib/wounds.php';
define('PAGENAME', $lang['page_battle']);
$player = check_user($secret_key, $db);

function load_memory($db, $player, $monster)
{
    $d = json_decode((string)$db->getone('select `data` from `monster_memory` where `player_id`=? and `monster_id`=?', [(int)$player, (int)$monster]), true);
    return is_array($d) ? array_merge(MonsterAI::emptyMemory(), $d) : MonsterAI::emptyMemory();
}

/** O monstro decide o próximo golpe ANTES de o jogador escolher o dele. */
function plan(array $s)
{
    $s['next'] = MonsterAI::choose($s['foe'], $s['me'], $s['mem'], $s['int'], $s['pers']);
    $s['tell'] = MonsterAI::tell($s['foe']['name'], $s['next'], $s['int']);
    return $s;
}

/** Vida do monstro numa luta deixada parada por mais de 2 minutos. */
function rested(array $s): int
{
    $idle = time() - ($s['at'] ?? time());
    return $idle < 120 ? (int)$s['foe']['hp'] : regen_hp((int)$s['foe']['hp'], (int)$s['foe']['maxhp'], (int)($s['regen'] ?? REGEN_DEFAULT), $idle);
}

/** Encerra a luta e distribui prêmio ou perda. Roda dentro da transação. */
function finish($db, $p, array $s, string $how)
{
    $id = (int)$p['id'];
    $mid = (int)$s['monster'];
    $msg = '';
    $up = 0;
    if ($how === 'vitoria') {
        $diff = $s['foe']['level'] - $s['me']['level'];
        $exp = max(1, $s['foe']['level'] * 6 + $diff * 3);
        $exp = max(1, (int)round(mt_rand((int)ceil($exp * 0.6), $exp) * (1 + max(0, $s['int'] - 5) * 0.05)));
        $gold = mt_rand((int)ceil($s['gold'] * 0.5), max(1, (int)$s['gold']));
        $db->execute('update `players` set `gold`=`gold`+?,`kills`=`kills`+1 where `id`=?', [$gold, $id]);
        $up = gain_exp($db, $id, $exp);
        $db->execute('update `monsters` set `deaths`=`deaths`+1 where `id`=?', [$mid]);
        track($db, $id, 'vencer', 1, $mid);
        if ($db->getone('select `story` from `monsters` where `id`=?', [$mid])) track($db, $id, 'chefe');
        $msg = "Você ganhou <b>$exp</b> de experiência e <b>$gold</b> de ouro.";
        if ($diff >= -3) { // monstro fraco demais não deixa essência
            $n = 1 + intdiv($s['foe']['level'], 10);
            give_material($db, $id, 'essencia', $n);
            $msg .= ' Ele deixou ' . materials_text(['essencia' => $n]) . '.';
        }
    } elseif ($how === 'derrota') {
        $exp = min((int)$p['exp'], (int)$p['level'] * 6);
        $gold = min((int)$p['gold'], mt_rand(1, max(1, (int)($p['gold'] * 0.2))));
        $db->execute('update `players` set `hp`=0,`exp`=`exp`-?,`gold`=`gold`-?,`deaths`=`deaths`+1 where `id`=?', [$exp, $gold, $id]);
        $db->execute('update `monsters` set `kills`=`kills`+1 where `id`=?', [$mid]);
        $msg = "Você perdeu <b>$exp</b> de experiência e <b>$gold</b> de ouro.";
    }
    if ($how !== 'vitoria') { // fuga, empate ou derrota: o dano causado continua valendo
        $hp = (int)$s['foe']['hp'];
        if ($hp < $s['foe']['maxhp']) {
            save_wound($db, $id, $mid, $hp);
            $msg .= ($msg ? ' ' : '') . '<b>' . e($s['foe']['name']) . "</b> ficou ferido, com <b>$hp</b> de " . $s['foe']['maxhp'] . ' de vida. Ele se recupera aos poucos e fica inteiro em <b>' . span(regen_left($hp, $s['foe']['maxhp'], $s['regen'] ?? REGEN_DEFAULT)) . '</b>.';
        } else heal_wound($db, $id, $mid);
    } else heal_wound($db, $id, $mid); // venceu: o próximo começa inteiro
    if ($s['int'] >= 3) { // monstros instintivos não guardam lembrança entre lutas
        $mem = json_encode(MonsterAI::fade($s['mem']));
        $w = $how === 'derrota' ? 1 : 0;
        $db->execute('insert into `monster_memory` (`player_id`,`monster_id`,`data`,`fights`,`wins`) values (?,?,?,1,?) on duplicate key update `data`=?,`fights`=`fights`+1,`wins`=`wins`+?', [$id, $mid, $mem, $w, $mem, $w]);
    }
    $db->execute('delete from `monster_battles` where `player_id`=?', [$id]);
    $_SESSION['battle_end'] = ['how' => $how, 'msg' => $msg, 'up' => $up, 'state' => $s];
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $start = posint(str_in($_POST, 'monster'));
    $do = str_in($_POST, 'acao');

    $error = $db->transaction(function ($db) use ($player, $start, $do, $lang, $setting) {
        $p = $db->row('select * from `players` where `id`=? for update', [(int)$player->id]);
        $b = $db->row('select * from `monster_battles` where `player_id`=? for update', [(int)$player->id]);

        if ($start) {
            if ($b) return ''; // já está lutando: volta para a luta atual
            $m = $db->row('select * from `monsters` where `id`=?', [$start]);
            if (!$m || !story_monster_ok($db, (int)$p['id'], $m)) return 'Esse monstro não existe.';
            if ($w = busy($db, (int)$p['id'])) return $w;
            if ($p['hp'] <= 0) return $lang['error_dead'];
            if ($p['energy'] <= 0) return $lang['error_no_energy'];
            $g = gear($db, $p['id']);
            $int = max(1, min(10, (int)$m['intelligence']));
            $s = [
                'monster' => (int)$m['id'], 'img' => $m['image_path'], 'gold' => (int)$m['gold'], 'int' => $int, 'pers' => $m['personality'],
                'me'  => Battle::fighter(buffed($db, $p) + ['atk' => $g['ataque'], 'def' => $g['defesa'], 'dano' => $g['dano'], 'prot' => $g['protecao']]),
                'foe' => Battle::fighter(['hp' => $m['maxhp'], 'heals' => MonsterAI::heals($int)] + $m),
                'mem' => load_memory($db, $p['id'], $m['id']), 'pmem' => MonsterAI::emptyMemory(),
                'round' => 1, 'log' => [], 'regen' => (int)$m['regen_min'], 'at' => time(),
            ];
            $s['foe']['hp'] = wounds($db, (int)$p['id'])[(int)$m['id']] ?? $s['foe']['maxhp']; // continua ferido da última vez
            $s = plan($s);
            $db->execute('update `players` set `energy`=`energy`-1 where `id`=?', [(int)$p['id']]);
            $db->autoexecute('monster_battles', ['player_id' => (int)$p['id'], 'monster_id' => (int)$m['id'], 'state' => json_encode($s), 'started' => time()]);
            return '';
        }

        if (!$b) return 'Você não está em nenhuma luta.';
        $s = json_decode($b['state'], true);
        $s['me']['maxhp'] = (int)$p['maxhp']; // vigor pode ter acabado
        $s['me']['hp'] = min($s['me']['maxhp'], (int)$p['hp']); // a vida que vale é a do banco
        if ($s['me']['hp'] <= 0) {
            finish($db, $p, $s, 'interrompida');
            return '';
        }

        // Luta parada: enquanto o jogador esteve fora, o monstro se recuperou.
        $rest = rested($s);
        if ($rest > $s['foe']['hp']) {
            $s['log'][] = ['r' => $s['round'], 'note' => $s['foe']['name'] . ' aproveitou a pausa e recuperou ' . ($rest - $s['foe']['hp']) . ' de vida.'];
            $s['foe']['hp'] = $rest;
        }
        $s['at'] = time();

        $s['from'] = count($s['log']); // a tela anima o que acontecer daqui para a frente
        $auto = $do === 'auto';
        $limit = max(1, (int)$setting->battle_round_limit);
        do {
            if ($do === 'fugir') {
                $chance = max(25, min(85, 50 + ($s['me']['agi'] - $s['foe']['agi']) * 3));
                if (mt_rand(1, 100) <= $chance) {
                    $db->execute('update `players` set `hp`=least(`maxhp`,?) where `id`=?', [$s['me']['hp'], (int)$p['id']]);
                    finish($db, $p, $s, 'fuga');
                    return '';
                }
                $mine = 'defender'; // não conseguiu: fica em guarda
                $s['log'][] = ['r' => $s['round'], 'note' => 'Você tentou fugir, mas não conseguiu!'];
            } elseif ($do === 'pocao') {
                $brew = battle_potion($db, (int)$p['id']);
                if (!$brew) return 'Você não tem poção de vida.';
                if (($s['brews'] ?? 0) >= BATTLE_POTIONS) return 'Limite de ' . BATTLE_POTIONS . ' poções por luta.';
                if ($s['me']['hp'] >= $s['me']['maxhp']) return 'Sua vida já está cheia.';
                $s['me']['brew'] = $brew['effectiveness'] / 100;
                $s['me']['heals']++; // a poção não gasta o Recuperar
                $mine = 'curar';
            } elseif ($auto) {
                $mine = MonsterAI::choose($s['me'], $s['foe'], $s['pmem'], 6, 'equilibrado');
            } else {
                $mine = in_array($do, Battle::allowed($s['me']), true) ? $do : 'atacar';
            }
            $foe = $s['next'];
            $hp = [$s['me']['hp'], $s['foe']['hp']];
            $ev = Battle::turn($s['me'], $s['foe'], $mine, $foe);
            if (isset($s['me']['brew'])) {
                unset($s['me']['brew']);
                if (array_filter($ev, function ($x) { return $x['who'] === 'a' && $x['type'] === 'cura'; })) {
                    $db->execute('delete from `items` where `id`=?', [(int)$brew['id']]);
                    $s['brews'] = ($s['brews'] ?? 0) + 1;
                    track($db, (int)$p['id'], 'pocao');
                } else $s['me']['heals']--; // caiu antes de beber: a poção continua no inventário
            }
            $s['log'][] = ['r' => $s['round'], 'ev' => $ev, 'hp' => $hp];
            $s['mem'] = MonsterAI::observe($s['mem'], $mine);
            $s['pmem'] = MonsterAI::observe($s['pmem'], $foe);
            $s['round']++;
            $end = $s['foe']['hp'] <= 0 ? 'vitoria' : ($s['me']['hp'] <= 0 ? 'derrota' : ($s['round'] > $limit ? 'empate' : ''));
            if (!$end) $s = plan($s);
        } while ($auto && !$end);

        $db->execute('update `players` set `hp`=least(`maxhp`,?) where `id`=?', [$s['me']['hp'], (int)$p['id']]);
        if ($end) finish($db, $p, $s, $end);
        else $db->execute('update `monster_battles` set `state`=? where `player_id`=?', [json_encode($s), (int)$p['id']]);
        return '';
    });
    if ($error) {
        flash($error, false);
        go($db->getone('select 1 from `monster_battles` where `player_id`=?', [(int)$player->id]) ? 'battlem.php' : 'monster.php');
    }
    go('battlem.php');
}

function show_log(array $s)
{
    if (!$s['log']) return;
    echo '<section class="painel diario"><h2>Diário da luta</h2>';
    foreach (array_reverse($s['log']) as $l) {
        echo '<h4>Turno ' . (int)$l['r'] . '</h4>';
        echo isset($l['note']) ? '<p>' . e($l['note']) . '</p>' : battle_text($l['ev'], $s['me']['name'], $s['foe']['name']);
    }
    echo '</section>';
}

// Resultado da luta que acabou de terminar
if (isset($_SESSION['battle_end'])) {
    $r = $_SESSION['battle_end'];
    unset($_SESSION['battle_end']);
    $s = $r['state'];
    $titles = ['vitoria' => 'Vitória!', 'derrota' => 'Você foi derrotado', 'empate' => 'Empate: ninguém aguenta mais lutar', 'fuga' => 'Você escapou', 'interrompida' => 'A luta foi interrompida'];
    page_top();
    echo '<div class="fim ' . $r['how'] . '"><h2>' . $titles[$r['how']] . '</h2><p>' . $r['msg'] . '</p>';
    if ($r['up']) echo '<p><b>Você subiu de nível!</b> Ganhou ' . ($r['up'] * 3) . ' pontos de atributo. <a href="stat_points.php">Distribuir agora</a></p>';
    echo '<p>';
    if ($player->hp > 0 && $player->energy > 0) echo '<a class="btn" href="battlem.php?m=' . (int)$s['monster'] . '">Lutar de novo</a> ';
    if ($player->hp <= 0) echo '<a class="btn" href="hospital.php">Ir ao hospital</a> ';
    echo '<a class="btn claro" href="monster.php">Ver monstros</a></p></div>';
    $lost = ['vitoria' => 'b', 'derrota' => 'a'][$r['how']] ?? '';
    [$ev, $hp] = stage_events($s['log'], (int)($s['from'] ?? 0));
    echo '<div class="arena"' . stage_data(['heroi' => hero_look($db, (int)$player->id), 'monstro' => monster_body($db->row('select * from `monsters` where `id`=?', [(int)$s['monster']])), 'eventos' => $ev, 'vida' => $hp, 'caiu' => $lost]) . '>' . fighter_card($s['me'], avatar_url($player->avatar)) . '<div class="versus">X</div>' . fighter_card($s['foe'], monster_img($s['img'])) . '</div>';
    show_log($s);
    echo stage_script();
    page_bottom();
    exit;
}

$b = $db->row('select * from `monster_battles` where `player_id`=?', [(int)$player->id]);

// Apresentação do monstro, antes da luta
if (!$b) {
    $m = isset($_GET['m'])
        ? $db->row('select * from `monsters` where `id`=?', [posint(str_in($_GET, 'm'))])
        : $db->row('select * from `monsters` where `username`=?', [str_in($_GET, 'username')]);
    if (!$m || !story_monster_ok($db, (int)$player->id, $m)) go('monster.php');
    $k = $db->row('select * from `monster_memory` where `player_id`=? and `monster_id`=?', [(int)$player->id, (int)$m['id']]);
    $f = Battle::fighter(['hp' => $m['maxhp']] + $m);
    $f['hp'] = wounds($db, (int)$player->id)[(int)$m['id']] ?? $f['maxhp'];
    page_top();
    echo '<div class="arena solo"' . stage_data(['heroi' => hero_look($db, (int)$player->id), 'monstro' => monster_body($m)]) . '>' . fighter_card($f, monster_img($m['image_path'])) . '<div class="ficha painel"><p><b>Inteligência:</b> ' . dots($m['intelligence']) . ' (' . MonsterAI::intLabel((int)$m['intelligence']) . ')<br><b>Estilo:</b> '
        . e(MonsterAI::PERSONALITIES[$m['personality']]['label'] ?? 'Equilibrado') . '<br><b>Força:</b> ' . (int)$m['strength'] . ' &nbsp; <b>Vitalidade:</b> ' . (int)$m['vitality'] . ' &nbsp; <b>Agilidade:</b> ' . (int)$m['agility'] . '</p>';
    echo '<p><b>Recuperação:</b> de zero a cheio em ' . span($m['regen_min'] * 60) . '</p>';
    $w = $db->row('select `hp`,`time` from `monster_wounds` where `player_id`=? and `monster_id`=?', [(int)$player->id, (int)$m['id']]);
    if ($w && $f['hp'] < $f['maxhp']) echo '<p class="ferido">' . icon('heart') . ' Você o deixou com <b>' . $w['hp'] . '</b> de vida há ' . span(time() - $w['time']) . '. Desde então ele recuperou <b>' . ($f['hp'] - $w['hp']) . '</b> e está com <b>' . $f['hp'] . '</b> de ' . $f['maxhp'] . '. Fica inteiro em <b>' . span(regen_left($f['hp'], $f['maxhp'], (int)$m['regen_min'])) . '</b>.</p>';
    if ($k) echo '<p>Vocês já lutaram <b>' . (int)$k['fights'] . '</b> vez(es), e ele se lembra de como você luta. Varie os golpes.</p>';
    echo '<form method="post" action="battlem.php"><input type="hidden" name="monster" value="' . (int)$m['id'] . '"><button class="btn">' . icon('arena') . 'Começar a luta (1 de energia)</button></form><p><a href="monster.php">Escolher outro</a></p></div></div>' . stage_script();
    page_bottom();
    exit;
}

// Luta em andamento
$s = json_decode($b['state'], true);
$s['me']['maxhp'] = (int)$player->maxhp;
$s['me']['hp'] = min($s['me']['maxhp'], (int)$player->hp);
$s['foe']['hp'] = rested($s);
$tips = [
    'atacar' => 'Equilibrado', 'pesado' => 'Muito dano, erra mais. Perde para a defesa',
    'rapido' => 'Quase não erra e fura a defesa', 'defender' => 'Reduz o dano e contra-ataca golpe pesado',
    'curar' => 'Recupera 25% da vida',
];
$last = $s['log'] ? (end($s['log'])['ev'] ?? []) : [];
$icons = ['atacar' => 'sword', 'pesado' => 'axe', 'rapido' => 'wind', 'defender' => 'shield', 'curar' => 'heart'];
page_top();
[$ev, $hp] = stage_events($s['log'], (int)($s['from'] ?? 0));
echo '<div class="arena"' . stage_data(['heroi' => hero_look($db, (int)$player->id), 'monstro' => monster_body($db->row('select * from `monsters` where `id`=?', [(int)$s['monster']])), 'eventos' => $ev, 'vida' => $hp]) . '>' . fighter_card($s['me'], avatar_url($player->avatar), '', $last, 'a') . '<div class="versus">Turno<b>' . (int)$s['round'] . '</b></div>'
    . fighter_card($s['foe'], monster_img($s['img']), '', $last, 'b') . '</div>';
echo '<p class="sinal" role="status">' . e($s['tell']) . '</p>';
echo '<form method="post" action="battlem.php" class="golpes">';
foreach (Battle::ACTIONS as $a) {
    $off = in_array($a, Battle::allowed($s['me']), true) ? '' : ' disabled';
    $label = Battle::LABELS[$a] . ($a === 'curar' ? ' (' . (int)$s['me']['heals'] . ')' : '');
    echo "<button name=\"acao\" value=\"$a\"$off>" . icon($icons[$a]) . "<b>$label</b><small>{$tips[$a]}</small></button>";
}
$brew = battle_potion($db, (int)$player->id);
$can = $brew && ($s['brews'] ?? 0) < BATTLE_POTIONS && $s['me']['hp'] < $s['me']['maxhp'];
echo '</form><form method="post" action="battlem.php" class="extras">' . ($brew ? '<button class="btn claro" name="acao" value="pocao"' . ($can ? '' : ' disabled') . '><img class="mini-pocao" src="' . potion_img('vida') . '" alt="">' . e($brew['name']) . ' (' . (int)$brew['n'] . ')</button> ' : '') . '<button class="btn claro" name="acao" value="auto">' . icon('auto') . 'Lutar no automático</button> <button class="btn claro" name="acao" value="fugir" title="O monstro continua ferido, mas se recupera com o tempo">' . icon('run') . 'Tentar fugir</button></form>';
show_log($s);
echo stage_script();
page_bottom();
