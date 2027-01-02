<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy.
/** Loja. */
require_once 'lib.php';
define('PAGENAME', $lang['page_shop']);
$player = check_user($secret_key, $db);
$id = (int)$player->id;
$act = str_in($_GET, 'act');

/** A loja paga metade do preço, e mais 10% por nível de melhoria. */
function resale(array $x): int { return (int)floor($x['price'] / 2 * (1 + $x['plus'] / 10)); }

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $item = posint(str_in($_POST, 'id'));
    if ($act === 'buy') {
        $r = $db->transaction(function ($db) use ($item, $id) {
            $b = $db->row('select * from `blueprint_items` where `id`=?', [$item]);
            if (!$b || $b['type'] === 'goods') return null;
            $db->execute('update `players` set `gold`=`gold`-? where `id`=? and `gold`>=?', [(int)$b['price'], $id, (int)$b['price']]);
            if ($b['price'] > 0 && $db->affected_rows() < 1) return false;
            $db->autoexecute('items', ['player_id' => $id, 'item_id' => (int)$b['id']]);
            return $b;
        });
        if ($r) flash(sprintf($lang['msg_bought_item'], e($r['name'])) . ' <a href="inventory.php">' . $lang['page_inventory'] . '</a>');
        else flash($r === false ? $lang['error_cannot_afford'] : $lang['error_no_item'], false);
        go('shop.php' . ($r && $r['type'] !== 'weapon' ? '?act=' . $r['type'] . (isset(SLOTS[str_in($_POST, 'espaco')]) ? '&espaco=' . str_in($_POST, 'espaco') : '') : ''));
    }
    if ($act === 'sell') {
        $r = $db->transaction(function ($db) use ($item, $id) {
            $b = $db->row('select i.`plus`,b.`name`,b.`price` from `items` i join `blueprint_items` b on b.`id`=i.`item_id` where i.`id`=? and i.`player_id`=? for update', [$item, $id]);
            if (!$b) return null;
            $db->execute('delete from `items` where `id`=? and `player_id`=?', [$item, $id]);
            $db->execute('update `players` set `gold`=`gold`+? where `id`=?', [resale($b), $id]);
            return $b;
        });
        $r ? flash(sprintf($lang['msg_sell_success'], e(item_name($r)), resale($r))) : flash($lang['error_no_item'], false);
    }
    go('inventory.php');
}

if ($act === 'sell') {
    $x = $db->row('select i.`id`,i.`plus`,b.`name`,b.`price` from `items` i join `blueprint_items` b on b.`id`=i.`item_id` where i.`id`=? and i.`player_id`=?', [posint(str_in($_GET, 'id')), $id]);
    page_top();
    if (!$x) echo $lang['error_no_item'];
    else echo '<p>' . sprintf($lang['msg_verify_sell'], e(item_name($x)), resale($x)) . '</p><form method="post" action="shop.php?act=sell"><input type="hidden" name="id" value="' . (int)$x['id'] . '"><button class="btn">' . $lang['msg_sure'] . '</button> <a class="btn claro" href="inventory.php">' . $lang['keyword_back'] . '</a></form>';
    page_bottom();
    exit;
}

$type = in_array($act, ['armour', 'potion'], true) ? $act : 'weapon';
$name = str_in($_GET, 'name');
$max = posint(str_in($_GET, 'toprice'));
$slot = $type === 'armour' && isset(SLOTS[str_in($_GET, 'espaco')]) ? str_in($_GET, 'espaco') : '';
$sql = 'select *, `id` as `bid` from `blueprint_items` where `type`=?';
$val = [$type];
if ($slot) { $sql .= ' and `slot`=?'; $val[] = $slot; }
if ($name !== '') { $sql .= ' and `name` like ?'; $val[] = '%' . addcslashes($name, '%_\\') . '%'; }
if ($max) { $sql .= ' and `price`<=?'; $val[] = $max; }
$list = $db->execute($sql . ' order by `effect`,`price`', $val)->all();
$on = equipped($db, $id);
page_top();
?>
<p><b><?= $lang['npc_shop'] ?>:</b> <i><?= $lang['msg_shop_greeting'] ?></i> </p>
<p><a class="btn<?= $type === 'weapon' ? '' : ' claro' ?>" href="shop.php?act=weapon"><?= $lang['keyword_weapons'] ?></a> <a class="btn<?= $type === 'armour' ? '' : ' claro' ?>" href="shop.php?act=armour"><?= $lang['keyword_armour'] ?></a> <a class="btn<?= $type === 'potion' ? '' : ' claro' ?>" href="shop.php?act=potion">Poções</a></p>
<?php if ($type === 'armour') {
    echo '<p class="espacos"><a href="shop.php?act=armour"' . ($slot ? '' : ' class="ativo"') . '>Todos</a>';
    foreach (SLOTS as $s => $i) if ($s !== 'arma') echo '<a href="shop.php?act=armour&espaco=' . $s . '"' . ($slot === $s ? ' class="ativo"' : '') . '><img src="images/items/' . $s . '-2.svg" alt="">' . $i['nome'] . '</a>';
    echo '</p>';
} ?>
<form method="get" action="shop.php" class="filtro"><input type="hidden" name="espaco" value="<?= $slot ?>"><input type="hidden" name="act" value="<?= $type ?>">
<label><?= $lang['keyword_name'] ?> <input type="text" name="name" value="<?= e($name) ?>"></label> <label><?= $lang['keyword_price'] ?> até <input type="text" name="toprice" size="5" value="<?= $max ?: '' ?>"></label> <button class="btn"><?= $lang['keyword_search'] ?></button></form>
<?php
if (!$list) echo '<p>' . $lang['error_item_search'] . '</p>';
echo '<div class="itens">';
foreach ($list as $x) {
    $miss = $x['price'] - $player->gold;
    echo '<article class="item"><header>' . '<img class="pocao" src="' . item_img($x) . '" alt="">' . '<div><h3>' . e($x['name']) . '</h3>' . ($type === 'armour' ? item_kind($x) . ', ' : '') . '<b>' . item_text($x) . '</b>' . '</div></header><p>' . e($x['description']) . '</p>'
        . '<div class="preco"><span class="ouro">' . icon('coin') . ' ' . number_format($x['price'], 0, ',', '.') . '</span>' . item_diff($x, $on) . '</div>'
        . '<form method="post" action="shop.php?act=buy"><input type="hidden" name="id" value="' . (int)$x['id'] . '"><input type="hidden" name="espaco" value="' . $slot . '"><button class="btn cheio"' . ($miss > 0 ? ' disabled>Faltam ' . number_format($miss, 0, ',', '.') . ' de ouro' : '>' . $lang['keyword_buy']) . '</button></form></article>';
}
echo '</div>';
page_bottom();
