<?php
/** Armas e armaduras da loja. */
include './lib.php';
define('PAGENAME', 'Armas e armaduras');
need_rank(85);
$type = str_in($_GET, 'tipo') === 'armour' ? 'armour' : 'weapon';
$list = $db->execute('select b.*, (select count(*) from `items` i where i.`item_id`=b.`id`) as `n` from `blueprint_items` b where b.`type`=? order by b.`effectiveness`', [$type])->all();
include './header.php';
?>
<div class="abas"><a class="btn<?= $type === 'weapon' ? '' : ' claro' ?>" href="items.php">Armas</a><a class="btn<?= $type === 'armour' ? '' : ' claro' ?>" href="items.php?tipo=armour">Armaduras</a></div>
<section class="caixa"><div class="acoes" style="margin:0 0 12px"><a class="btn claro" href="edit_item.php?tipo=<?= $type ?>">Criar item</a></div>
<?php if (!$list) echo '<p class="vazio">Nenhum item cadastrado.</p>'; else { ?>
<div class="rolar"><table><thead><tr><th>Item</th><th class="num"><?= $type === 'weapon' ? 'Ataque' : 'Defesa' ?></th><th class="num">Preço</th><th class="num">Com jogadores</th><th></th></tr></thead><tbody>
<?php foreach ($list as $i): ?>
<tr><td><b><?= e($i['name']) ?></b><br><small><?= e($i['description']) ?></small></td><td class="num"><?= (int)$i['effectiveness'] ?></td><td class="num"><?= number_format($i['price'], 0, ',', '.') ?></td><td class="num"><?= (int)$i['n'] ?></td><td class="fim"><a class="btn claro mini" href="edit_item.php?id=<?= (int)$i['id'] ?>">Editar</a></td></tr>
<?php endforeach; ?></tbody></table></div><?php } ?></section>
<?php include './footer.php';
