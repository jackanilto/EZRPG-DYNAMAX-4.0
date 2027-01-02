<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy, MasterTester, Bogatabeav.
/** Anunciar item no mercado. */
require_once 'lib.php';
define('PAGENAME', $lang['page_market']);
$player = check_user($secret_key, $db);
$id = (int)$player->id;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $item = posint(str_in($_POST, 'item'));
    $price = posint(str_in($_POST, 'price'));
    $fee = max(1, intdiv($price, 10));
    if (!$price) {
        flash('Digite um preço válido, maior que zero.', false);
        go('market_sell.php?item=' . $item);
    }
    $r = $db->transaction(function ($db) use ($item, $price, $fee, $id, $player) {
        $x = $db->row('select i.`item_id`,i.`plus`,b.`name` from `items` i join `blueprint_items` b on b.`id`=i.`item_id` where i.`id`=? and i.`player_id`=? for update', [$item, $id]);
        if (!$x) return 'Esse item não é seu.';
        $db->execute('update `players` set `gold`=`gold`-? where `id`=? and `gold`>=?', [$fee, $id, $fee]);
        if ($db->affected_rows() < 1) return "Você precisa de $fee de ouro para pagar a taxa.";
        $db->execute('delete from `items` where `id`=?', [$item]);
        $db->autoexecute('market', ['item_id' => (int)$x['item_id'], 'plus' => (int)$x['plus'], 'item_name' => item_name($x), 'qty' => 1, 'price' => $price, 'total_cost' => $price, 'seller_id' => $id, 'seller' => $player->username]);
        return '';
    });
    $r ? flash($r, false) : flash("Item anunciado por $price de ouro. Taxa cobrada: $fee.");
    go('market.php?act=ownitems');
}
$list = $db->execute('select i.`id`,i.`plus`,b.`name`,b.`type`,b.`effect`,b.`duration`,b.`slot`,b.`effectiveness`,b.`price` from `items` i join `blueprint_items` b on b.`id`=i.`item_id` where i.`player_id`=? order by b.`type`,b.`name`', [$id])->all();
$sel = posint(str_in($_GET, 'item'));
page_top();
echo '<p><a href="market.php">Voltar ao mercado</a></p>';
if (!$list) echo '<p>Você não tem itens para vender.</p>';
else {
    echo '<p>O mercado cobra 10% do preço (no mínimo 1 de ouro) na hora de anunciar.</p><form method="post" action="market_sell.php"><p><label>Item<br><select name="item">';
    foreach ($list as $x) echo '<option value="' . (int)$x['id'] . '"' . ((int)$x['id'] === $sel ? ' selected' : '') . '>' . e(item_name($x)) . ' (' . item_text($x) . ', na loja custa ' . (int)$x['price'] . ')</option>';
    echo '</select></label></p><p><label>Preço em ouro<br><input type="text" inputmode="numeric" name="price"></label></p><button class="btn">Anunciar</button></form>';
}
page_bottom();
