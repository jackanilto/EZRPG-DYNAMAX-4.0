<?php
/**
 * Materiais, criação e melhoria de equipamento.
 *
 * As receitas não são cadastradas: saem do espaço e do preço de cada peça. Assim
 * uma peça criada no painel já pode ser feita na forja, sem mais nada.
 */
const MATERIALS = [
    'madeira'  => ['nome' => 'Madeira', 'preco' => 6, 'de' => 'Exploração'],
    'carvao'   => ['nome' => 'Carvão', 'preco' => 8, 'de' => 'Todas as minas'],
    'ferro'    => ['nome' => 'Ferro', 'preco' => 15, 'de' => 'Minas de carvão e de ferro'],
    'prata'    => ['nome' => 'Prata', 'preco' => 40, 'de' => 'Mina de prata'],
    'ouro'     => ['nome' => 'Pepita de ouro', 'preco' => 90, 'de' => 'Mina de ouro'],
    'couro'    => ['nome' => 'Couro', 'preco' => 12, 'de' => 'Desmanchar caça'],
    'escama'   => ['nome' => 'Escama', 'preco' => 12, 'de' => 'Desmanchar pesca'],
    'essencia' => ['nome' => 'Essência', 'preco' => 60, 'de' => 'Vencer monstros'],
    'cristal'  => ['nome' => 'Cristal', 'preco' => 350, 'de' => 'Mina de cristal'],
];
const ORES = ['carvao' => 12, 'ferro' => 12, 'prata' => 12, 'ouro' => 12, 'cristal' => 4]; // rendimento do turno completo
const METAL = [1 => 'ferro', 2 => 'prata', 3 => 'ouro'];

const PLUS_MAX = 10;
const PLUS_SAFE = 3;      // até aqui nunca falha, e nenhuma falha desce abaixo disso
const PLUS_CHANCE = [1 => 100, 2 => 100, 3 => 100, 4 => 90, 5 => 80, 6 => 70, 7 => 60, 8 => 50, 9 => 40, 10 => 30];
const MASTERPIECE = 15;   // % de chance de a peça criada já sair +2

/** Materiais do jogador: [material => quantidade], só os que ele tem. */
function materials($db, int $player): array
{
    $m = array_column($db->execute('select `material`,`qty` from `player_materials` where `player_id`=? and `qty`>0', [$player])->all(), 'qty', 'material');
    return array_intersect_key(array_map('intval', array_replace(array_intersect_key(MATERIALS, $m), $m)), MATERIALS);
}

function give_material($db, int $player, string $mat, int $n): void
{
    if ($n > 0 && isset(MATERIALS[$mat])) $db->execute('insert into `player_materials` (`player_id`,`material`,`qty`) values (?,?,?) on duplicate key update `qty`=`qty`+?', [$player, $mat, $n, $n]);
}

/** Cobra ouro e materiais de uma vez. Chame dentro de uma transação, com o jogador travado. */
function charge($db, array $p, array $cost, int $gold): string
{
    $have = materials($db, (int)$p['id']);
    foreach ($cost as $k => $n) if (($have[$k] ?? 0) < $n) return 'Falta ' . mb_strtolower(MATERIALS[$k]['nome']) . '.';
    if ($p['gold'] < $gold) return 'Você não tem ouro suficiente.';
    foreach ($cost as $k => $n) $db->execute('update `player_materials` set `qty`=`qty`-? where `player_id`=? and `material`=?', [$n, (int)$p['id'], $k]);
    $db->execute('update `players` set `gold`=`gold`-? where `id`=?', [$gold, (int)$p['id']]);
    return '';
}

/** Receita de uma peça: [materiais, ouro]. */
function recipe(array $x): array
{
    $u = max(2, (int)round(sqrt(max(0, $x['price'])) * 0.35));
    $h = max(1, (int)round($u / 2));
    $q = max(1, (int)round($u / 4));
    $m = METAL[item_tier($x)];
    $r = [
        'arma'   => [$m => $u, 'madeira' => $h, 'carvao' => $h],
        'escudo' => [$m => $h, 'madeira' => $u, 'carvao' => $h],
        'elmo'   => [$m => $u, 'couro' => $h, 'carvao' => $h],
        'peito'  => [$m => $u, 'couro' => $u, 'carvao' => $h],
        'luvas'  => [$m => $h, 'couro' => $u],
        'pernas' => [$m => $h, 'couro' => $u],
        'botas'  => [$m => $h, 'couro' => $u, 'madeira' => $q],
        'capa'   => [$m => $h, 'couro' => $h, 'escama' => $u],
        'colar'  => [$m => $h, 'escama' => $u, 'essencia' => $q],
        'anel'   => [$m => $h, 'escama' => $h, 'essencia' => $q],
    ];
    return [$r[$x['slot']] ?? $r['peito'], (int)ceil($x['price'] / 4)];
}

/** Custo para passar a peça do nível atual para o próximo: [materiais, ouro]. */
function upgrade_cost(array $x): array
{
    $n = (int)$x['plus'] + 1;
    return [[METAL[item_tier($x)] => $n, 'carvao' => $n, 'essencia' => (int)ceil($n / 2)], max(5, (int)ceil($x['price'] * 0.08 * $n))];
}

/** O que sai de um animal ou peixe desmanchado: [material, quantidade]. */
function salvage(array $x): array
{
    $a = AREAS[$x['effect']] ?? AREAS['campo'];
    $tier = $a['nivel'] >= 12 ? 3 : ($a['nivel'] >= 6 ? 2 : 1);
    return [$a['tipo'] === 'pesca' ? 'escama' : 'couro', [1 => 1, 2 => 2, 3 => 5][item_tier($x)] * $tier];
}

/** Materiais de um turno na mina: [material => quantidade]. */
function mine_ores(string $ore, int $hours): array
{
    if (!isset(ORES[$ore])) return [];
    $part = mine_pay(1000000, $hours) / 1000000;
    return array_filter([$ore => (int)round(ORES[$ore] * $part), $ore === 'carvao' ? 'ferro' : 'carvao' => (int)round(6 * $part)]);
}

function material_img(string $k): string { return 'images/materials/' . $k . '.svg'; }

/** "3 de ferro e 2 de carvão" */
function materials_text(array $m): string
{
    $o = [];
    foreach ($m as $k => $n) $o[] = "<b>$n</b> de " . mb_strtolower(MATERIALS[$k]['nome']);
    $last = array_pop($o);
    return $o ? implode(', ', $o) . ' e ' . $last : (string)$last;
}

/** Lista do que é preciso, mostrando o que falta. */
function cost_list(array $cost, int $gold, array $have, int $mygold): string
{
    $o = '<ul class="custo">';
    foreach ($cost as $k => $n) $o .= '<li' . (($have[$k] ?? 0) < $n ? ' class="falta"' : '') . '><img src="' . material_img($k) . '" alt="">' . MATERIALS[$k]['nome'] . ' <b>' . (int)($have[$k] ?? 0) . '/' . $n . '</b></li>';
    return $o . '<li' . ($mygold < $gold ? ' class="falta"' : '') . '>' . icon('coin') . 'Ouro <b>' . number_format($gold, 0, ',', '.') . '</b></li></ul>';
}
