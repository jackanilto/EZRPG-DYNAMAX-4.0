<?php
/** Forja: melhorar, criar, desmanchar e comprar materiais. */
require_once 'lib.php';
require_once 'lib/scene.php';
define('PAGENAME', 'Forja');
$player = check_user($secret_key, $db);
$id = (int)$player->id;
$tabs = ['melhorar' => 'Melhorar', 'criar' => 'Criar', 'materiais' => 'Materiais'];
$tab = isset($tabs[str_in($_GET, 'aba')]) ? str_in($_GET, 'aba') : 'melhorar';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $do = str_in($_POST, 'acao');
    $n = posint(str_in($_POST, 'id'));
    $back = 'forge.php?aba=' . $tab;
    $r = $db->transaction(function ($db) use ($id, $do, $n) {
        $p = $db->row('select * from `players` where `id`=? for update', [$id]);
        if ($do === 'melhorar') {
            $x = $db->row("select i.`id`, i.`plus`, b.`id` as `bid`, b.`name`, b.`type`, b.`slot`, b.`effect`, b.`effectiveness`, b.`duration`, b.`price` from `items` i join `blueprint_items` b on b.`id`=i.`item_id` where i.`id`=? and i.`player_id`=? and b.`type` in ('weapon','armour') for update", [$n, $id]);
            if (!$x) return 'Essa peça não é sua.';
            $plus = (int)$x['plus'];
            if ($plus >= PLUS_MAX) return 'Essa peça já está no máximo.';
            [$cost, $gold] = upgrade_cost($x);
            $guard = str_in($_POST, 'proteger') === '1' && $plus > PLUS_SAFE;
            if ($guard) $cost['cristal'] = 1;
            if ($e = charge($db, $p, $cost, $gold)) return $e;
            track($db, $id, 'melhorar');
            $won = mt_rand(1, 100) <= PLUS_CHANCE[$plus + 1];
            $new = $won ? $plus + 1 : ($guard ? $plus : max(min($plus, PLUS_SAFE), $plus - 1));
            $db->execute('update `items` set `plus`=? where `id`=?', [$new, (int)$x['id']]);
            $name = e($x['name']);
            return ['ok' => $won, 'img' => item_img($x), 'item' => (int)$x['id'], 'msg' => $won ? "<b>$name +$new</b>! A peça ficou mais forte." : "Falhou. <b>$name</b> " . ($new < $plus ? "caiu para <b>+$new</b>." : 'continua em <b>+' . $new . '</b>.' . ($guard ? ' O cristal segurou o nível.' : ''))];
        }
        if ($do === 'criar') {
            $x = $db->row("select *, `id` as `bid` from `blueprint_items` where `id`=? and `type` in ('weapon','armour')", [$n]);
            if (!$x) return 'Essa peça não existe.';
            [$cost, $gold] = recipe($x);
            if ($e = charge($db, $p, $cost, $gold)) return $e;
            $plus = mt_rand(1, 100) <= MASTERPIECE ? 2 : 0;
            $db->autoexecute('items', ['player_id' => $id, 'item_id' => (int)$x['id'], 'plus' => $plus]);
            return ['ok' => true, 'img' => item_img($x), 'msg' => $plus ? '<b>Obra-prima!</b> Você criou <b>' . e($x['name']) . ' +2</b>.' : 'Você criou <b>' . e($x['name']) . '</b>. Está no seu <a href="inventory.php">inventário</a>.'];
        }
        if ($do === 'desmanchar') {
            $sum = [];
            $sql = "select b.*, b.`id` as `bid`, count(*) as `n` from `items` i join `blueprint_items` b on b.`id`=i.`item_id` where i.`player_id`=? and b.`type`='goods'" . ($n ? ' and b.`id`=?' : '') . ' group by b.`id`';
            foreach ($db->execute($sql, $n ? [$id, $n] : [$id])->all() as $x) {
                $db->execute('delete from `items` where `player_id`=? and `item_id`=?', [$id, (int)$x['id']]);
                [$m, $q] = salvage($x);
                $k = $db->affected_rows();
                $sum[$m] = ($sum[$m] ?? 0) + $q * $k;
                track($db, $id, 'desmanchar', $k);
            }
            if (!$sum) return 'Você não tem isso para desmanchar.';
            foreach ($sum as $m => $q) give_material($db, $id, $m, $q);
            return ['flash' => 'Você conseguiu ' . materials_text($sum) . '.'];
        }
        if ($do === 'comprar') {
            $m = str_in($_POST, 'material');
            $q = min(999, posint(str_in($_POST, 'qtd')));
            if (!isset(MATERIALS[$m]) || !$q) return 'Escolha o material e a quantidade.';
            if ($e = charge($db, $p, [], $q * MATERIALS[$m]['preco'])) return $e;
            give_material($db, $id, $m, $q);
            return ['flash' => 'Você comprou ' . materials_text([$m => $q]) . ' por ' . number_format($q * MATERIALS[$m]['preco'], 0, ',', '.') . ' de ouro.'];
        }
        return 'Ação desconhecida.';
    });
    if (is_string($r)) flash($r, false);
    elseif (isset($r['flash'])) flash($r['flash']);
    else $_SESSION['forged'] = $r;
    $slot = str_in($_POST, 'espaco');
    go($back . ($do === 'melhorar' ? '&item=' . $n : ($do === 'criar' && isset(SLOTS[$slot]) ? '&espaco=' . $slot : '')));
}

$r = $_SESSION['forged'] ?? null;
unset($_SESSION['forged']);
$have = materials($db, $id);
$on = equipped($db, $id);
page_top();
echo scene($on, $r ? 'forja' : 'parado', 'forja', $r ? 1900 : 0);
if ($r) echo '<div class="forjado ' . ($r['ok'] ? 'bom' : 'ruim') . '" role="status"><img src="' . $r['img'] . '" alt=""><span>' . $r['msg'] . '</span></div>';
echo '<div class="abas">';
foreach ($tabs as $k => $t) echo '<a class="btn' . ($k === $tab ? '' : ' claro') . '" href="forge.php?aba=' . $k . '">' . $t . '</a>';
echo '</div><ul class="materiais" aria-label="Seus materiais">';
foreach (MATERIALS as $k => $m) echo '<li' . (isset($have[$k]) ? '' : ' class="zero"') . ' title="' . $m['nome'] . ': ' . $m['de'] . '"><img src="' . material_img($k) . '" alt="' . $m['nome'] . '"><b>' . (int)($have[$k] ?? 0) . '</b></li>';
echo '</ul>';

if ($tab === 'melhorar') {
    $list = $db->execute("select i.`id`, i.`status`, i.`plus`, b.`id` as `bid`, b.`name`, b.`type`, b.`slot`, b.`effect`, b.`effectiveness`, b.`duration`, b.`price` from `items` i join `blueprint_items` b on b.`id`=i.`item_id` where i.`player_id`=? and b.`type` in ('weapon','armour') order by i.`status`, b.`slot`, b.`price` desc", [$id])->all();
    if (!$list) echo '<section class="painel"><p>Você não tem armas nem armaduras. <a href="forge.php?aba=criar">Crie a primeira</a> ou compre na <a href="shop.php">loja</a>.</p></section>';
    else {
        $x = $list[0];
        foreach ($list as $i) if ((int)$i['id'] === posint(str_in($_GET, 'item'))) $x = $i;
        echo '<div class="melhorar"><div class="pecas">';
        foreach ($list as $i) echo '<a class="quadro t' . item_tier($i) . ($i === $x ? ' ativo' : '') . '" href="forge.php?aba=melhorar&item=' . (int)$i['id'] . '" title="' . e(item_name($i)) . '"><img src="' . item_img($i) . '" alt="' . e(item_name($i)) . '">' . plus_tag($i) . ($i['status'] === 'equipped' ? '<i>em uso</i>' : '') . '</a>';
        echo '</div><section class="painel"><h2>' . e(item_name($x)) . '</h2>';
        if ($x['plus'] >= PLUS_MAX) echo '<p>' . item_text($x) . '</p><p>Essa peça já está no máximo.</p>';
        else {
            [$cost, $gold] = upgrade_cost($x);
            $next = ['plus' => $x['plus'] + 1] + $x;
            $risk = $x['plus'] > PLUS_SAFE;
            $miss = (bool)array_filter($cost, function ($n, $k) use ($have) { return ($have[$k] ?? 0) < $n; }, ARRAY_FILTER_USE_BOTH) || $player->gold < $gold;
            echo '<p class="passo">' . item_text($x) . ' <span aria-hidden="true">&rarr;</span> <b>' . item_text($next) . '</b></p><p>Chance de dar certo: <b>' . PLUS_CHANCE[$next['plus']] . '%</b></p>' . cost_list($cost, $gold, $have, (int)$player->gold)
                . '<form method="post" action="forge.php?aba=melhorar"><input type="hidden" name="acao" value="melhorar"><input type="hidden" name="id" value="' . (int)$x['id'] . '">';
            if ($risk) echo '<label class="marca-cristal"><input type="checkbox" name="proteger" value="1"' . (empty($have['cristal']) ? ' disabled' : '') . '> Usar 1 cristal: se falhar, não perde nível (você tem ' . (int)($have['cristal'] ?? 0) . ')</label>';
            echo '<button class="btn"' . ($miss ? ' disabled' : '') . '>' . ($miss ? 'Falta material ou ouro' : 'Melhorar para +' . $next['plus']) . '</button></form><p class="suave">' . ($risk ? 'Se falhar, a peça perde um nível, mas nunca quebra. Os materiais são gastos.' : ($x['plus'] == PLUS_SAFE ? 'Se falhar, a peça continua em +' . PLUS_SAFE . '. Os materiais são gastos.' : 'Até +' . PLUS_SAFE . ' nunca falha.')) . '</p>';
        }
        echo '</section></div>';
    }
} elseif ($tab === 'criar') {
    $slot = isset(SLOTS[str_in($_GET, 'espaco')]) ? str_in($_GET, 'espaco') : 'arma';
    echo '<p class="espacos">';
    foreach (SLOTS as $s => $i) echo '<a href="forge.php?aba=criar&espaco=' . $s . '"' . ($slot === $s ? ' class="ativo"' : '') . '><img src="images/items/' . ($s === 'arma' ? 'espada' : $s) . '-2.svg" alt="">' . $i['nome'] . '</a>';
    echo '</p><p class="suave">Criar custa um quarto do preço da loja, mais os materiais. Uma em cada sete peças, mais ou menos, sai como obra-prima, já em +2.</p><div class="itens">';
    foreach ($db->execute("select *, `id` as `bid` from `blueprint_items` where `slot`=? and `type` in ('weapon','armour') order by `price`", [$slot])->all() as $x) {
        [$cost, $gold] = recipe($x);
        $miss = (bool)array_filter($cost, function ($n, $k) use ($have) { return ($have[$k] ?? 0) < $n; }, ARRAY_FILTER_USE_BOTH) || $player->gold < $gold;
        echo '<article class="item"><header><img class="pocao" src="' . item_img($x) . '" alt=""><div><h3>' . e($x['name']) . '</h3><b>' . item_text($x) . '</b></div></header>' . cost_list($cost, $gold, $have, (int)$player->gold) . '<div class="preco"><span class="suave">Na loja: ' . number_format($x['price'], 0, ',', '.') . '</span>' . item_diff($x, $on) . '</div>'
            . '<form method="post" action="forge.php?aba=criar"><input type="hidden" name="acao" value="criar"><input type="hidden" name="espaco" value="' . $slot . '"><input type="hidden" name="id" value="' . (int)$x['id'] . '"><button class="btn cheio"' . ($miss ? ' disabled>Falta material ou ouro' : '>Criar') . '</button></form></article>';
    }
    echo '</div>';
} else {
    $goods = $db->execute("select b.*, b.`id` as `bid`, count(*) as `n` from `items` i join `blueprint_items` b on b.`id`=i.`item_id` where i.`player_id`=? and b.`type`='goods' group by b.`id` order by b.`effect`, b.`effectiveness`", [$id])->all();
    echo '<h2>Desmanchar caça e pesca</h2>';
    if (!$goods) echo '<section class="painel"><p>Você não tem caça nem pesca. <a href="hunt.php">Sair para caçar</a></p></section>';
    else {
        echo '<ul class="precos">';
        foreach ($goods as $x) {
            [$m, $q] = salvage($x);
            echo '<li><span class="quadro t' . item_tier($x) . '"><img src="' . item_img($x) . '" alt="">' . ($x['n'] > 1 ? '<b>' . (int)$x['n'] . '</b>' : '') . '</span><span><b>' . e($x['name']) . '</b><small>' . $q * $x['n'] . ' de ' . mb_strtolower(MATERIALS[$m]['nome']) . ', ou ' . fair_price($x) * $x['n'] . ' de ouro na feira</small></span><form method="post" action="forge.php?aba=materiais"><input type="hidden" name="acao" value="desmanchar"><button class="btn claro" name="id" value="' . (int)$x['id'] . '">Desmanchar</button></form></li>';
        }
        echo '</ul><form method="post" action="forge.php?aba=materiais" onsubmit="return confirm(\'Desmanchar tudo? Nada vai sobrar para vender na feira.\')"><input type="hidden" name="acao" value="desmanchar"><button class="btn claro">Desmanchar tudo</button></form>';
    }
    echo '<h2>Onde conseguir, e quanto o ferreiro cobra</h2><ul class="precos">';
    foreach (MATERIALS as $k => $m) echo '<li><span class="quadro"><img src="' . material_img($k) . '" alt=""></span><span><b>' . $m['nome'] . '</b><small>' . $m['de'] . '</small></span><form method="post" action="forge.php?aba=materiais"><input type="hidden" name="acao" value="comprar"><input type="hidden" name="material" value="' . $k . '"><input type="number" name="qtd" value="1" min="1" max="999" aria-label="Quantidade de ' . mb_strtolower($m['nome']) . '"><button class="btn claro">' . $m['preco'] . ' cada</button></form></li>';
    echo '</ul>';
}
page_bottom();
