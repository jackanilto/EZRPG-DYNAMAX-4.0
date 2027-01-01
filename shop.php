<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy.
/** Loja. */
require_once 'lib.php';
define('PAGENAME', $lang['page_shop']);
$player = check_user($secret_key, $db);
$id = (int)$player->id;
$act = str_in($_GET, 'act');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $item = posint(str_in($_POST, 'id'));
    if ($act === 'buy') {
        $r = $db->transaction(function ($db) use ($item, $id) {
            $b = $db->row('select * from `blueprint_items` where `id`=?', [$item]);
            if (!$b) return null;
            $db->execute('update `players` set `gold`=`gold`-? where `id`=? and `gold`>=?', [(int)$b['price'], $id, (int)$b['price']]);
            if ($b['price'] > 0 && $db->affected_rows() < 1) return false;
            $db->autoexecute('items', ['player_id' => $id, 'item_id' => (int)$b['id']]);
            return $b;
        });
        if ($r) flash(sprintf($lang['msg_bought_item'], e($r['name'])) . ' <a href="inventory.php">' . $lang['page_inventory'] . '</a>');
        else flash($r === false ? $lang['error_cannot_afford'] : $lang['error_no_item'], false);
        go('shop.php' . ($r && $r['type'] === 'armour' ? '?act=armour' : ''));
    }
    if ($act === 'sell') {
        $r = $db->transaction(function ($db) use ($item, $id) {
            $b = $db->row('select b.`name`,b.`price` from `items` i join `blueprint_items` b on b.`id`=i.`item_id` where i.`id`=? and i.`player_id`=? for update', [$item, $id]);
            if (!$b) return null;
            $db->execute('delete from `items` where `id`=? and `player_id`=?', [$item, $id]);
            $db->execute('update `players` set `gold`=`gold`+? where `id`=?', [intdiv((int)$b['price'], 2), $id]);
            return $b;
        });
        $r ? flash(sprintf($lang['msg_sell_success'], e($r['name']), intdiv((int)$r['price'], 2))) : flash($lang['error_no_item'], false);
    }
    go('inventory.php');
}

if ($act === 'sell') {
    $x = $db->row('select i.`id`,b.`name`,b.`price` from `items` i join `blueprint_items` b on b.`id`=i.`item_id` where i.`id`=? and i.`player_id`=?', [posint(str_in($_GET, 'id')), $id]);
    page_top();
    if (!$x) echo $lang['error_no_item'];
    else echo '<p>' . sprintf($lang['msg_verify_sell'], e($x['name']), intdiv((int)$x['price'], 2)) . '</p><form method="post" action="shop.php?act=sell"><input type="hidden" name="id" value="' . (int)$x['id'] . '"><button class="btn">' . $lang['msg_sure'] . '</button> <a class="btn claro" href="inventory.php">' . $lang['keyword_back'] . '</a></form>';
    page_bottom();
    exit;
}

$type = $act === 'armour' ? 'armour' : 'weapon';
$name = str_in($_GET, 'name');
$max = posint(str_in($_GET, 'toprice'));
$sql = 'select * from `blueprint_items` where `type`=?';
$val = [$type];
if ($name !== '') { $sql .= ' and `name` like ?'; $val[] = '%' . addcslashes($name, '%_\\') . '%'; }
if ($max) { $sql .= ' and `price`<=?'; $val[] = $max; }
$list = $db->execute($sql . ' order by `price`', $val)->all();
$g = gear($db, $id);
page_top();
?>
<p><b><?= $lang['npc_shop'] ?>:</b> <i><?= $lang['msg_shop_greeting'] ?></i> </p>
<p><a class="btn<?= $type === 'weapon' ? '' : ' claro' ?>" href="shop.php?act=weapon"><?= $lang['keyword_weapons'] ?></a> <a class="btn<?= $type === 'armour' ? '' : ' claro' ?>" href="shop.php?act=armour"><?= $lang['keyword_armour'] ?></a></p>
<form method="get" action="shop.php" class="filtro"><input type="hidden" name="act" value="<?= $type ?>">
<label><?= $lang['keyword_name'] ?> <input type="text" name="name" value="<?= e($name) ?>"></label> <label><?= $lang['keyword_price'] ?> até <input type="text" name="toprice" size="5" value="<?= $max ?: '' ?>"></label> <button class="btn"><?= $lang['keyword_search'] ?></button></form>
<?php
if (!$list) echo '<p>' . $lang['error_item_search'] . '</p>';
echo '<div class="itens">';
foreach ($list as $x) {
    $d = $x['effectiveness'] - $g[$type];
    $miss = $x['price'] - $player->gold;
    echo '<article class="item"><header>' . icon($type === 'weapon' ? 'sword' : 'shield') . '<div><h3>' . e($x['name']) . '</h3>' . ($type === 'weapon' ? 'Ataque' : 'Defesa') . ' <b>' . (int)$x['effectiveness'] . '</b></div></header><p>' . e($x['description']) . '</p>'
        . '<div class="preco"><span class="ouro">' . icon('coin') . ' ' . number_format($x['price'], 0, ',', '.') . '</span><span class="' . ($d > 0 ? 'ganho' : ($d < 0 ? 'perda' : 'suave')) . '">' . ($d > 0 ? "+$d que o seu" : ($d < 0 ? "$d que o seu" : 'Igual ao seu')) . '</span></div>'
        . '<form method="post" action="shop.php?act=buy"><input type="hidden" name="id" value="' . (int)$x['id'] . '"><button class="btn cheio"' . ($miss > 0 ? ' disabled>Faltam ' . number_format($miss, 0, ',', '.') . ' de ouro' : '>' . $lang['keyword_buy']) . '</button></form></article>';
}
echo '</div>';
page_bottom();
