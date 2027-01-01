<?php
/**
 * Trabalho na mina, caça e pesca.
 *
 * O turno da mina corre em tempo real, mesmo com o jogador desconectado: guarda
 * só a hora de início, e a conta é feita quando ele volta.
 * O que se caça e pesca vira item do tipo `goods`, vendido na feira da cidade.
 */
const SHIFT = 8;        // horas de um turno completo, e máximo por dia
const TRIES_DAY = 10;   // tentativas de caça por dia, e outras tantas de pesca
const RISK_WOUND = 5;   // % da vida perdida quando se arrisca e falha

const AREAS = [
    'campo'    => ['nome' => 'Campo', 'tipo' => 'caca', 'nivel' => 1],
    'floresta' => ['nome' => 'Floresta', 'tipo' => 'caca', 'nivel' => 6],
    'montanha' => ['nome' => 'Montanha', 'tipo' => 'caca', 'nivel' => 12],
    'lago'     => ['nome' => 'Lago', 'tipo' => 'pesca', 'nivel' => 1],
    'rio'      => ['nome' => 'Rio', 'tipo' => 'pesca', 'nivel' => 6],
    'mar'      => ['nome' => 'Alto-mar', 'tipo' => 'pesca', 'nivel' => 12],
];
const RARITY = [1 => 'comum', 2 => 'incomum', 3 => 'raro'];

// chance de conseguir, e de cada raridade quando consegue
const WAYS = [
    'calma'    => ['nome' => 'Ir com calma', 'chance' => 75, 'raro' => [1 => 80, 2 => 18, 3 => 2]],
    'arriscar' => ['nome' => 'Arriscar', 'chance' => 45, 'raro' => [1 => 30, 2 => 50, 3 => 20]],
];

/** Pagamento de um turno. A hora vale 60% no turno de 1 hora e sobe até 100% no de 8. */
function mine_pay(int $day, int $hours): int
{
    $h = max(0, min(SHIFT, $hours));
    return $h ? (int)round($day * $h / SHIFT * (0.6 + 0.4 * ($h - 1) / (SHIFT - 1))) : 0;
}

/** Turno atual, com 'end' (quando acaba), ou false. */
function shift($db, int $player)
{
    $s = $db->row('select w.*, m.`name` from `player_mining` w left join `mines` m on m.`id`=w.`mine_id` where w.`player_id`=?', [$player]);
    return $s ? $s + ['end' => $s['started'] + $s['hours'] * 3600] : false;
}

/** Aviso se o jogador está trabalhando agora, ou ''. */
function busy($db, int $player): string
{
    $s = shift($db, $player);
    return $s && $s['end'] > time() ? 'Você está trabalhando na mina. Termine o turno ou <a href="mine.php">saia mais cedo</a>.' : '';
}

/** O que já foi feito hoje: caca, pesca e horas de mina. */
function today($db, int $player): array
{
    $d = $db->row('select * from `player_day` where `player_id`=?', [$player]);
    return $d && $d['day'] === date('Y-m-d') ? $d : ['player_id' => $player, 'day' => date('Y-m-d'), 'caca' => 0, 'pesca' => 0, 'mine_hours' => 0];
}

function save_today($db, array $d): void
{
    $v = [$d['day'], (int)$d['caca'], (int)$d['pesca'], (int)$d['mine_hours']];
    $db->execute('insert into `player_day` (`player_id`,`day`,`caca`,`pesca`,`mine_hours`) values (?,?,?,?,?) on duplicate key update `day`=?,`caca`=?,`pesca`=?,`mine_hours`=?', array_merge([(int)$d['player_id']], $v, $v));
}

/** Chance de conseguir. Agilidade ajuda na caça; vitalidade, na pesca. */
function catch_chance(array $p, string $kind, string $way): int
{
    return WAYS[$way]['chance'] + min(15, intdiv((int)$p[$kind === 'caca' ? 'agility' : 'vitality'], 2));
}

/** Preço de hoje na feira: varia de 80% a 120% e é igual para todos. */
function fair_price(array $x): int
{
    $f = 80 + crc32((int)$x['bid'] . '|' . date('Y-m-d')) % 41;
    return max(1, (int)round($x['price'] * $f / 100));
}

/** Tempo que falta: 7:59:59 ou 12:30. */
function clock(int $s): string
{
    $s = max(0, $s);
    return $s >= 3600 ? sprintf('%d:%02d:%02d', intdiv($s, 3600), intdiv($s % 3600, 60), $s % 60) : sprintf('%d:%02d', intdiv($s, 60), $s % 60);
}

function goods_text(array $x): string
{
    $a = AREAS[$x['effect']] ?? ['nome' => 'Região', 'tipo' => 'caca'];
    return ($a['tipo'] === 'pesca' ? 'Pesca' : 'Caça') . ', ' . mb_strtolower($a['nome']) . ', ' . (RARITY[(int)$x['effectiveness']] ?? 'comum');
}
