<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy, MasterTester, Bogatabeav.
/** Mercado entre jogadores. */
require_once 'lib.php';
define('PAGENAME', $lang['page_market']);
$player = check_user($secret_key, $db);
$id = (int)$player->id;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $mid = posint(str_in($_POST, 'item'));
    $buy = isset($_POST['comprar']);
    // Preço, vendedor e item vêm sempre do banco, nunca do formulário.
    $r = $db->transaction(function ($db) use ($mid, $id, $buy, $player) {
        $m = $db->row("select * from `market` where `market_id`=? and `sold`='f' for update", [$mid]);
        if (!$m) return 'Esse item não está mais à venda.';
        if (!$buy) {
            if ((int)$m['seller_id'] !== $id) return 'Esse anúncio não é seu.';
            $db->execute("update `market` set `sold`='t' where `market_id`=?", [$mid]);
            $db->autoexecute('items', ['player_id' => $id, 'item_id' => (int)$m['item_id'], 'plus' => (int)$m['plus']]);
            return ['Anúncio retirado. O item voltou para o seu inventário.'];
        }
        if ((int)$m['seller_id'] === $id) return 'Você não pode comprar de si mesmo.';
        $v = (int)$m['price'];
        $db->execute('update `players` set `gold`=`gold`-? where `id`=? and `gold`>=?', [$v, $id, $v]);
        if ($db->affected_rows() < 1) return 'Você não tem ouro suficiente.';
        $db->execute('update `players` set `bank`=`bank`+? where `id`=?', [$v, (int)$m['seller_id']]);
        $db->execute("update `market` set `sold`='t',`buyer_id`=? where `market_id`=?", [$id, $mid]);
        $db->autoexecute('items', ['player_id' => $id, 'item_id' => (int)$m['item_id'], 'plus' => (int)$m['plus']]);
        addlog($m['seller_id'], '<a href="profile.php?id=' . e(rawurlencode($player->username)) . '">' . e($player->username) . '</a> comprou seu item <b>' . e($m['item_name']) . "</b> por $v de ouro. O valor está no seu banco.");
        return ['Compra feita! O item está no seu <a href="inventory.php">inventário</a>.'];
    });
    is_array($r) ? flash($r[0]) : flash($r, false);
    go('market.php');
}

$own = str_in($_GET, 'act') === 'ownitems';
$sort = ['item' => 'm.`item_name`', 'price' => 'm.`price`', 'seller' => 'm.`seller`'];
$o = isset($sort[str_in($_GET, 'order')]) ? str_in($_GET, 'order') : 'price';
$limit = 30;
$w = "m.`sold`='f'" . ($own ? " and m.`seller_id`=$id" : '');
$pages = max(1, (int)ceil((int)$db->getone("select count(*) from `market` m where $w") / $limit));
$page = max(1, min($pages, posint(str_in($_GET, 'p')) ?: 1));
$list = $db->execute("select m.*, b.`type`, b.`effectiveness`, b.`effect`, b.`duration`, b.`slot`, b.`name`, b.`price` as `shop_price`, b.`id` as `bid` from `market` m left join `blueprint_items` b on b.`id`=m.`item_id` where $w order by {$sort[$o]} limit ?,?", [($page - 1) * $limit, $limit])->all();
$base = 'market.php?' . ($own ? 'act=ownitems&' : '');
page_top();
echo '<p><a class="btn' . ($own ? ' claro' : '') . '" href="market.php">Tudo à venda</a> <a class="btn' . ($own ? '' : ' claro') . '" href="market.php?act=ownitems">Meus anúncios</a> <a class="btn claro" href="market_sell.php">Anunciar um item</a></p>';
if (!$list) echo '<p>Nenhum item à venda.</p>';
else {
    echo '<table id="forum-list" width="100%"><tr>';
    foreach (['item' => 'Item', 'price' => $lang['keyword_price'], 'seller' => 'Vendedor'] as $k => $t) echo '<th align="left"><a href="' . e($base) . "order=$k\">$t</a></th>";
    echo '<th></th></tr>';
    foreach ($list as $m) {
        $mine = (int)$m['seller_id'] === $id;
        echo '<tr><td>' . ($m['type'] ? '<img class="mini-pocao" src="' . item_img(['price' => $m['shop_price']] + $m) . '" alt=""> ' : '') . '<b>' . e($m['item_name']) . '</b>' . ($m['type'] ? '<br>' . ($m['type'] === 'potion' ? '' : item_kind($m) . ', ') . item_text($m) : '') . '</td><td>' . (int)$m['price'] . '</td><td>' . e($m['seller']) . '</td><td><form method="post" action="market.php"'
            . ($mine ? '' : ' onsubmit="return confirm(\'Comprar por ' . (int)$m['price'] . ' de ouro?\')"') . '><input type="hidden" name="item" value="' . (int)$m['market_id'] . '">'
            . ($mine ? '<button class="btn claro" name="retirar" value="1">Retirar</button>' : '<button class="btn" name="comprar" value="1"' . ($m['price'] > $player->gold ? ' disabled' : '') . '>' . $lang['keyword_buy'] . '</button>') . '</form></td></tr>';
    }
    echo '</table>' . pager($base . "order=$o&", $page, $pages);
}
page_bottom();
