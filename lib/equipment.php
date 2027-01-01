<?php
/**
 * Equipamento: dez espaços, uma peça em cada.
 * A arma soma ataque, o peito soma defesa e as outras peças dão uma porcentagem
 * pequena. Assim o conjunto completo ajuda sem decidir a luta sozinho.
 */
const SLOTS = [
    'elmo'   => ['nome' => 'Elmo', 'da' => 'protecao'],
    'peito'  => ['nome' => 'Armadura', 'da' => 'defesa'],
    'luvas'  => ['nome' => 'Luvas', 'da' => 'dano'],
    'pernas' => ['nome' => 'Pernas', 'da' => 'protecao'],
    'botas'  => ['nome' => 'Botas', 'da' => 'protecao'],
    'arma'   => ['nome' => 'Arma', 'da' => 'ataque'],
    'escudo' => ['nome' => 'Escudo', 'da' => 'protecao'],
    'capa'   => ['nome' => 'Capa', 'da' => 'protecao'],
    'colar'  => ['nome' => 'Colar', 'da' => 'dano'],
    'anel'   => ['nome' => 'Anel', 'da' => 'dano'],
];
const STATS = ['ataque' => 'Ataque', 'defesa' => 'Defesa', 'dano' => 'Dano causado', 'protecao' => 'Proteção'];

/** Peças em uso: [espaço => item]. */
function equipped($db, int $player): array
{
    return array_column($db->execute("select i.`id`, b.`id` as `bid`, b.`name`, b.`description`, b.`type`, b.`slot`, b.`effectiveness`, b.`price`, b.`effect`, b.`duration` from `items` i join `blueprint_items` b on b.`id`=i.`item_id` where i.`player_id`=? and i.`status`='equipped' and b.`slot`<>'' order by b.`effectiveness`", [$player])->all(), null, 'slot');
}

/** Soma das peças em uso: ataque, defesa, dano (%) e protecao (%). */
function gear($db, $id): array
{
    $g = ['ataque' => 0, 'defesa' => 0, 'dano' => 0, 'protecao' => 0];
    foreach (equipped($db, (int)$id) as $slot => $x) if (isset(SLOTS[$slot])) $g[SLOTS[$slot]['da']] += (int)$x['effectiveness'];
    return $g;
}

/** Coloca a peça no espaço dela, tirando a que estava lá; se já está em uso, tira. */
function toggle_item($db, int $player, int $item): bool
{
    return $db->transaction(function ($db) use ($player, $item) {
        $db->row('select `id` from `players` where `id`=? for update', [$player]);
        $x = $db->row("select i.`id`, i.`status`, b.`slot` from `items` i join `blueprint_items` b on b.`id`=i.`item_id` where i.`id`=? and i.`player_id`=? and b.`type` in ('weapon','armour')", [$item, $player]);
        if (!$x) return false;
        $db->execute("update `items` i join `blueprint_items` b on b.`id`=i.`item_id` set i.`status`='unequipped' where i.`player_id`=? and b.`slot`=?", [$player, $x['slot']]);
        if ($x['status'] !== 'equipped') $db->execute("update `items` set `status`='equipped' where `id`=?", [(int)$x['id']]);
        return true;
    });
}

/** "Ataque +10", "Proteção +3%" ou o efeito da poção. */
function item_text(array $x): string
{
    if ($x['type'] === 'potion') return potion_text($x);
    if ($x['type'] === 'goods') return goods_text($x);
    $s = SLOTS[$x['slot']]['da'] ?? ($x['type'] === 'weapon' ? 'ataque' : 'defesa');
    return STATS[$s] . ' +' . (int)$x['effectiveness'] . (in_array($s, ['dano', 'protecao'], true) ? '%' : '');
}

/** Nome do tipo: "Elmo", "Arma", "Poção". */
function item_kind(array $x): string
{
    if ($x['type'] === 'goods') return 'Produto';
    return $x['type'] === 'potion' ? 'Poção' : (SLOTS[$x['slot']]['nome'] ?? 'Item');
}

/** Comparação com a peça em uso no mesmo espaço. */
function item_diff(array $x, array $on): string
{
    if ($x['type'] === 'potion' || $x['type'] === 'goods') return '';
    $d = (int)$x['effectiveness'] - (int)($on[$x['slot']]['effectiveness'] ?? 0);
    if (!$d) return '<span class="suave">Igual ao seu</span>';
    return '<span class="' . ($d > 0 ? 'ganho' : 'perda') . '">' . ($d > 0 ? '+' : '−') . abs($d) . (in_array(SLOTS[$x['slot']]['da'] ?? '', ['dano', 'protecao'], true) ? '%' : '') . (isset($on[$x['slot']]) ? ' que o seu' : ', espaço vazio') . '</span>';
}

/** Bronze, aço ou ouro, conforme o preço. */
function item_tier(array $x): int
{
    if ($x['type'] === 'goods') return max(1, min(3, (int)$x['effectiveness']));
    return $x['price'] < 400 ? 1 : ($x['price'] < 1500 ? 2 : 3);
}

/** Desenho do item. Para usar outro, salve images/items/NUMERO.png (ou .jpg, .webp, .svg). */
function item_img(array $x): string
{
    foreach (['png', 'jpg', 'webp', 'svg'] as $ext) {
        $f = 'images/items/' . (int)($x['bid'] ?? 0) . '.' . $ext;
        if (!empty($x['bid']) && is_file(__DIR__ . '/../' . $f)) return $f;
    }
    if ($x['type'] === 'potion') return potion_img($x['effect']);
    if ($x['type'] === 'goods') return 'images/items/' . (isset(AREAS[$x['effect']]) ? $x['effect'] : 'campo') . '-' . item_tier($x) . '.svg';
    $s = isset(SLOTS[$x['slot']]) ? $x['slot'] : 'peito';
    if ($s === 'arma') $s = mb_stripos($x['name'], 'machado') !== false ? 'machado' : 'espada';
    return 'images/items/' . $s . '-' . item_tier($x) . '.svg';
}
