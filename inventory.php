<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy.
/** Inventário. */
require_once 'lib.php';
define('PAGENAME', $lang['page_inventory']);
$player = check_user($secret_key, $db);
$id = (int)$player->id;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $item = $db->row('select i.`id`,i.`status`,b.`type` from `items` i join `blueprint_items` b on b.`id`=i.`item_id` where i.`id`=? and i.`player_id`=?', [posint(str_in($_POST, 'id')), $id]);
    if ($item) {
        // Só um item de cada tipo por vez.
        $db->execute("update `items` i join `blueprint_items` b on b.`id`=i.`item_id` set i.`status`='unequipped' where i.`player_id`=? and b.`type`=?", [$id, $item['type']]);
        if ($item['status'] !== 'equipped') $db->execute("update `items` set `status`='equipped' where `id`=?", [(int)$item['id']]);
    }
    go('inventory.php');
}
page_top();
foreach (['weapon' => ['keyword_weapons', 'error_no_weapons'], 'armour' => ['keyword_armour', 'error_no_armour']] as $type => $t) {
    $list = $db->execute("select i.`id`,i.`status`,b.`name`,b.`description`,b.`effectiveness` from `items` i join `blueprint_items` b on b.`id`=i.`item_id` where i.`player_id`=? and b.`type`=? order by i.`status`, b.`effectiveness` desc", [$id, $type])->all();
    echo '<h2>' . $lang[$t[0]] . '</h2>';
    if (!$list) { echo '<div class="painel"><p>' . $lang[$t[1]] . '</p><p><a class="btn" href="shop.php?act=' . $type . '">Ver na loja</a></p></div>'; continue; }
    echo '<div class="itens">';
    foreach ($list as $x) {
        $on = $x['status'] === 'equipped';
        echo '<article class="item' . ($on ? ' usado' : '') . '"><header>' . icon($type === 'weapon' ? 'sword' : 'shield') . '<div><h3>' . e($x['name']) . '</h3>' . ($type === 'weapon' ? 'Ataque' : 'Defesa') . ' <b>' . (int)$x['effectiveness'] . '</b>' . ($on ? ', em uso' : '') . '</div></header><p>' . e($x['description']) . '</p>'
            . '<form method="post" action="inventory.php"><input type="hidden" name="id" value="' . (int)$x['id'] . '"><button class="btn cheio' . ($on ? ' claro' : '') . '">' . $lang[$on ? 'keyword_unequip' : 'keyword_equip'] . '</button></form>'
            . '<div class="atalhos"><a href="shop.php?act=sell&id=' . (int)$x['id'] . '">' . $lang['keyword_sell'] . '</a><a href="market_sell.php?item=' . (int)$x['id'] . '">' . $lang['keyword_msell'] . '</a></div></article>';
    }
    echo '</div>';
}
page_bottom();
