<?php
/**
 * Poções e bufs.
 *
 * vida e energia agem na hora. força, agilidade e vigor são bufs: duram alguns
 * minutos e aparecem acima do avatar com contagem regressiva.
 *
 * Força e agilidade são somadas só no momento da luta. Vigor aumenta a vida
 * máxima na tabela e devolve o valor quando acaba (expire_buffs).
 */
const POTIONS = [
    'vida'      => ['nome' => 'Vida', 'buf' => false, 'texto' => 'Recupera %d%% da vida'],
    'energia'   => ['nome' => 'Energia', 'buf' => false, 'texto' => 'Recupera %d de energia'],
    'forca'     => ['nome' => 'Força', 'buf' => true, 'texto' => '+%d%% de força'],
    'agilidade' => ['nome' => 'Agilidade', 'buf' => true, 'texto' => '+%d%% de agilidade'],
    'vigor'     => ['nome' => 'Vida máxima', 'buf' => true, 'texto' => '+%d%% de vida máxima'],
];
const ENERGY_POTIONS_DAY = 3;    // por dia: sem limite, energia viraria ouro infinito
const BATTLE_POTIONS = 2;        // poções de vida por luta

function potion_img($effect)
{
    return 'images/potions/' . (isset(POTIONS[$effect]) ? $effect : 'vida') . '.svg';
}

/** "+25% de força por 20 min" */
function potion_text(array $item): string
{
    $p = POTIONS[$item['effect']] ?? null;
    if (!$p) return '';
    return sprintf($p['texto'], $item['effectiveness']) . ($p['buf'] ? ' por ' . (int)$item['duration'] . ' min' : '');
}

/** Encerra os bufs vencidos de todos os jogadores. */
function expire_buffs($db): void
{
    global $setting;
    if ((int)($setting->db_version ?? 0) < 58) { // cache antigo do PHP logo após atualizar
        require_once __DIR__ . '/upgrade.php';
        upgrade_db($db);
        $setting->db_version = DB_VERSION;
    }
    foreach ($db->execute('select `player_id`,`effect` from `player_buffs` where `until`<=? limit 100', [time()])->all() as $b) {
        $db->transaction(function ($db) use ($b) {
            $id = (int)$b['player_id'];
            $db->row('select `id` from `players` where `id`=? for update', [$id]);
            $x = $db->row('select * from `player_buffs` where `player_id`=? and `effect`=? and `until`<=? for update', [$id, $b['effect'], time()]);
            if (!$x) return; // outra visita já encerrou
            $db->execute('delete from `player_buffs` where `player_id`=? and `effect`=?', [$id, $b['effect']]);
            if ($b['effect'] === 'vigor') {
                $db->execute('update `players` set `maxhp`=greatest(1,`maxhp`-?) where `id`=?', [(int)$x['amount'], $id]);
                $db->execute('update `players` set `hp`=least(`hp`,`maxhp`) where `id`=?', [$id]);
            }
        });
    }
}

/** Bufs ativos: [efeito => linha], com nome e imagem da poção. */
function active_buffs($db, int $player): array
{
    return array_column($db->execute('select f.*, b.`name` from `player_buffs` f left join `blueprint_items` b on b.`id`=f.`item_id` where f.`player_id`=? and f.`until`>? order by f.`until`', [$player, time()])->all(), null, 'effect');
}

/** Ficha do jogador com força e agilidade já aumentadas, para usar na luta. */
function buffed($db, array $row): array
{
    $b = active_buffs($db, (int)$row['id']);
    $row['strength'] += (int)($b['forca']['amount'] ?? 0);
    $row['agility'] += (int)($b['agilidade']['amount'] ?? 0);
    return $row;
}

/** Usa uma poção do inventário. Devolve [deu certo, mensagem]. */
function use_potion($db, int $player, int $item): array
{
    return $db->transaction(function ($db) use ($player, $item) {
        $p = $db->row('select * from `players` where `id`=? for update', [$player]);
        $i = $db->row("select i.`id`, b.`id` as `bid`, b.`name`, b.`effect`, b.`effectiveness`, b.`duration` from `items` i join `blueprint_items` b on b.`id`=i.`item_id` where i.`id`=? and i.`player_id`=? and b.`type`='potion' for update", [$item, $player]);
        if (!$i || !isset(POTIONS[$i['effect']])) return [false, 'Essa poção não está no seu inventário.'];
        $e = $i['effect'];
        $n = max(1, (int)$i['effectiveness']);
        if ($e !== 'energia' && $db->getone('select 1 from `monster_battles` where `player_id`=?', [$player])) {
            return [false, $e === 'vida' ? 'Você está lutando. Use a poção pelo botão da própria luta.' : 'Termine a luta antes de tomar um elixir.'];
        }
        if ($e === 'vida') {
            $v = min($p['maxhp'] - $p['hp'], (int)ceil($p['maxhp'] * $n / 100));
            if ($v <= 0) return [false, 'Sua vida já está cheia.'];
            $db->execute('update `players` set `hp`=`hp`+? where `id`=?', [$v, $player]);
            $msg = "Você recuperou <b>$v</b> de vida.";
        } elseif ($e === 'energia') {
            if ($p['energy_potions'] >= ENERGY_POTIONS_DAY) return [false, 'Seu corpo só aguenta ' . ENERGY_POTIONS_DAY . ' poções de energia por dia. Volte amanhã.'];
            $v = min($p['maxenergy'] - $p['energy'], $n);
            if ($v <= 0) return [false, 'Sua energia já está cheia.'];
            $db->execute('update `players` set `energy`=`energy`+?,`energy_potions`=`energy_potions`+1 where `id`=?', [$v, $player]);
            $msg = "Você recuperou <b>$v</b> de energia. Poções de energia restantes hoje: " . (ENERGY_POTIONS_DAY - $p['energy_potions'] - 1) . '.';
        } else {
            $b = $db->row('select * from `player_buffs` where `player_id`=? and `effect`=?', [$player, $e]);
            if ($b) return [false, 'Esse efeito já está ativo. Espere acabar para não desperdiçar a poção.'];
            $base = ['forca' => $p['strength'], 'agilidade' => $p['agility'], 'vigor' => $p['maxhp']][$e];
            $v = max(1, (int)round($base * $n / 100));
            $db->autoexecute('player_buffs', ['player_id' => $player, 'effect' => $e, 'amount' => $v, 'item_id' => (int)$i['bid'], 'started' => time(), 'until' => time() + max(1, (int)$i['duration']) * 60]);
            if ($e === 'vigor') $db->execute('update `players` set `maxhp`=`maxhp`+?,`hp`=if(`hp`>0,`hp`+?,0) where `id`=?', [$v, $v, $player]);
            $msg = '<b>' . e($i['name']) . "</b>: +$v de " . mb_strtolower(POTIONS[$e]['nome']) . ' por ' . (int)$i['duration'] . ' min.';
        }
        $db->execute('delete from `items` where `id`=?', [(int)$i['id']]);
        track($db, $player, 'pocao');
        return [true, $msg];
    });
}

/** Poção de vida mais fraca que o jogador tem, para usar na luta. */
function battle_potion($db, int $player)
{
    return $db->row("select i.`id`, b.`name`, b.`effectiveness`, (select count(*) from `items` x join `blueprint_items` y on y.`id`=x.`item_id` where x.`player_id`=i.`player_id` and y.`effect`='vida' and y.`type`='potion') as `n` from `items` i join `blueprint_items` b on b.`id`=i.`item_id` where i.`player_id`=? and b.`type`='potion' and b.`effect`='vida' order by b.`effectiveness`, i.`id` limit 1", [$player]);
}

/** Bufs em uso, com imagem e contagem. Fica logo acima do avatar. */
function buffs_html($db, int $player): string
{
    $o = '';
    foreach (active_buffs($db, $player) as $e => $b) {
        $left = max(0, $b['until'] - time());
        $name = ($b['name'] ?: POTIONS[$e]['nome']) . ': +' . (int)$b['amount'] . ' de ' . mb_strtolower(POTIONS[$e]['nome']);
        $o .= '<li title="' . e($name) . '"><img src="' . potion_img($e) . '" alt="' . e($name) . '"><b class="contagem" data-resta="' . $left . '">' . sprintf('%d:%02d', intdiv($left, 60), $left % 60) . '</b></li>';
    }
    $s = shift($db, $player);
    if ($s && $s['end'] > time()) $o .= '<li title="Trabalhando na mina"><a href="mine.php"><img src="images/items/picareta.svg" alt="Trabalhando na mina"></a><b class="contagem" data-resta="' . ($s['end'] - time()) . '">' . clock($s['end'] - time()) . '</b></li>';
    return $o ? '<ul class="bufs" aria-label="Efeitos ativos">' . $o . '</ul>' : '';
}

/** Avatar com os bufs em cima. */
function avatar_card($db, $player): string
{
    global $lang;
    return '<section class="cartao-avatar" aria-label="Seu personagem">' . buffs_html($db, (int)$player->id)
        . '<a href="home.php"><img class="foto" src="' . avatar_url($player->avatar) . '" alt=""></a><b>' . e($player->username) . '</b><small>' . $lang['keyword_level'] . ' ' . (int)$player->level . '</small></section>';
}
