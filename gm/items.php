<?php
/** Armas e armaduras da loja. */
include './lib.php';
define('PAGENAME', 'Itens e poções');
need_rank(85);
$type = in_array(str_in($_GET, 'tipo'), ['armour', 'potion', 'goods'], true) ? str_in($_GET, 'tipo') : 'weapon';
$list = $db->execute('select b.*, (select count(*) from `items` i where i.`item_id`=b.`id`) as `n` from `blueprint_items` b where b.`type`=? order by b.`effect`, b.`slot`, b.`effectiveness`', [$type])->all();
include './header.php';
?>
<div class="abas"><a class="btn<?= $type === 'weapon' ? '' : ' claro' ?>" href="items.php">Armas</a><a class="btn<?= $type === 'armour' ? '' : ' claro' ?>" href="items.php?tipo=armour">Armaduras e acessórios</a><a class="btn<?= $type === 'potion' ? '' : ' claro' ?>" href="items.php?tipo=potion">Poções</a><a class="btn<?= $type === 'goods' ? '' : ' claro' ?>" href="items.php?tipo=goods">Caça e pesca</a></div>
<section class="caixa"><div class="acoes" style="margin:0 0 12px"><a class="btn claro" href="edit_item.php?tipo=<?= $type ?>">Criar item</a></div>
<?php if (!$list) echo '<p class="vazio">Nenhum item cadastrado.</p>'; else { ?>
<div class="rolar"><table><thead><tr><th>Item</th><th class="num"><?= ['weapon' => 'Ataque', 'armour' => 'Espaço e efeito', 'potion' => 'Efeito', 'goods' => 'Lugar e raridade'][$type] ?></th><th class="num">Preço</th><th class="num">Com jogadores</th><th></th></tr></thead><tbody>
<?php foreach ($list as $i): ?>
<tr><td><b><?= e($i['name']) ?></b><br><small><?= e($i['description']) ?></small></td><td class="num"><?= ($type === 'armour' ? item_kind($i) . ', ' : '') . item_text($i) ?></td><td class="num"><?= number_format($i['price'], 0, ',', '.') ?></td><td class="num"><?= (int)$i['n'] ?></td><td class="fim"><a class="btn claro mini" href="edit_item.php?id=<?= (int)$i['id'] ?>">Editar</a></td></tr>
<?php endforeach; ?></tbody></table></div><?php } ?></section>
<?php include './footer.php';
