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
    return array_column($db->execute("select i.`id`, i.`plus`, b.`id` as `bid`, b.`name`, b.`description`, b.`type`, b.`slot`, b.`effectiveness`, b.`price`, b.`effect`, b.`duration` from `items` i join `blueprint_items` b on b.`id`=i.`item_id` where i.`player_id`=? and i.`status`='equipped' and b.`slot`<>'' order by b.`effectiveness`", [$player])->all(), null, 'slot');
}

/** Soma das peças em uso: ataque, defesa, dano (%) e protecao (%). */
function gear($db, $id): array
{
    $g = ['ataque' => 0, 'defesa' => 0, 'dano' => 0, 'protecao' => 0];
    foreach (equipped($db, (int)$id) as $slot => $x) if (isset(SLOTS[$slot])) $g[SLOTS[$slot]['da']] += item_value($x);
    return array_map(function ($v) { return round($v, 1); }, $g);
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

/** Força da peça, já com a melhoria da forja. */
function item_value(array $x): float
{
    $pct = in_array(SLOTS[$x['slot']]['da'] ?? '', ['dano', 'protecao'], true);
    return round($x['effectiveness'] + ($pct ? 0.1 : max(0.2, $x['effectiveness'] * 0.03)) * (int)($x['plus'] ?? 0), 1);
}

/** 10 ou 10,5 */
function num($v): string { return number_format($v, $v == (int)$v ? 0 : 1, ',', '.'); }

/** "Espada curta +3" */
function item_name(array $x): string { return $x['name'] . (empty($x['plus']) ? '' : ' +' . (int)$x['plus']); }

/** Etiqueta com o nível de melhoria, para o canto do quadro. */
function plus_tag(array $x): string { return empty($x['plus']) ? '' : '<em>+' . (int)$x['plus'] . '</em>'; }

/** "Ataque +10", "Proteção +3%" ou o efeito da poção. */
function item_text(array $x): string
{
    if ($x['type'] === 'potion') return potion_text($x);
    if ($x['type'] === 'goods') return goods_text($x);
    $s = SLOTS[$x['slot']]['da'] ?? ($x['type'] === 'weapon' ? 'ataque' : 'defesa');
    return STATS[$s] . ' +' . num(item_value($x)) . (in_array($s, ['dano', 'protecao'], true) ? '%' : '');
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
    $d = round(item_value($x) - (isset($on[$x['slot']]) ? item_value($on[$x['slot']]) : 0), 1);
    if (!$d) return '<span class="suave">Igual ao seu</span>';
    return '<span class="' . ($d > 0 ? 'ganho' : 'perda') . '">' . ($d > 0 ? '+' : '−') . num(abs($d)) . (in_array(SLOTS[$x['slot']]['da'] ?? '', ['dano', 'protecao'], true) ? '%' : '') . (isset($on[$x['slot']]) ? ' que o seu' : ', espaço vazio') . '</span>';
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
