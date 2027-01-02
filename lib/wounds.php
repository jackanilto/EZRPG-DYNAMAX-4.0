<?php
/**
 * Ferimentos dos monstros.
 *
 * Quando o jogador foge, empata ou é derrotado, a vida do monstro fica guardada só
 * para aquele jogador. Com o passar do tempo o monstro se recupera, sempre no
 * mesmo ritmo: `regen_min` é quantos minutos ele leva para ir de zero a cheio.
 * Nada roda em segundo plano: a conta é feita na hora, pelo tempo que passou.
 */
const REGEN_DEFAULT = 360;

// Logo depois de atualizar, o cache do PHP pode ainda usar o core.php antigo por
// alguns instantes. Por isso o banco também é conferido aqui.
if (isset($db, $setting) && (int)($setting->db_version ?? 0) < 58) {
    require_once __DIR__ . '/upgrade.php';
    upgrade_db($db);
    $setting->db_version = DB_VERSION;
}

/** Vida depois de passados $sec segundos. */
function regen_hp(int $hp, int $max, int $min, int $sec): int
{
    return (int)min($max, $hp + floor($max * max(0, $sec) / (max(1, $min) * 60)));
}

/** Segundos que faltam para a vida ficar cheia. */
function regen_left(int $hp, int $max, int $min): int
{
    return $hp >= $max ? 0 : (int)ceil(($max - $hp) / $max * max(1, $min) * 60);
}

/** Vida atual de cada monstro ferido por este jogador: [id do monstro => vida]. */
function wounds($db, int $player): array
{
    $o = [];
    foreach ($db->execute('select w.*, m.`maxhp`, m.`regen_min` from `monster_wounds` w join `monsters` m on m.`id`=w.`monster_id` where w.`player_id`=?', [$player])->all() as $w) {
        $hp = regen_hp((int)$w['hp'], (int)$w['maxhp'], (int)$w['regen_min'], time() - $w['time']);
        if ($hp < $w['maxhp']) $o[(int)$w['monster_id']] = max(1, $hp);
    }
    return $o;
}

function save_wound($db, int $player, int $monster, int $hp): void
{
    $db->execute('insert into `monster_wounds` (`player_id`,`monster_id`,`hp`,`time`) values (?,?,?,?) on duplicate key update `hp`=?,`time`=?', [$player, $monster, $hp, time(), $hp, time()]);
}

function heal_wound($db, int $player, int $monster): void
{
    $db->execute('delete from `monster_wounds` where `player_id`=? and `monster_id`=?', [$player, $monster]);
}

/** "1 h 20 min" */
function span(int $sec): string
{
    $m = (int)ceil($sec / 60);
    return $m >= 60 ? intdiv($m, 60) . ' h' . ($m % 60 ? ' ' . $m % 60 . ' min' : '') : max(1, $m) . ' min';
}
