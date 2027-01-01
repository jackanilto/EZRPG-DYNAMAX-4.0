<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy, CheapDevotion.
/** Criar ou editar um item. */
include './lib.php';
need_rank(85);
$id = posint(str_in($_GET, 'id'));
$i = $id ? $db->row('select * from `blueprint_items` where `id`=?', [$id]) : false;
if ($id && !$i) { flash('Esse item não existe.', false); go('items.php'); }
define('PAGENAME', $i ? 'Editar item' : 'Criar item');
$v = $i ?: ['name' => '', 'description' => '', 'type' => str_in($_GET, 'tipo') === 'armour' ? 'armour' : 'weapon', 'effectiveness' => 1, 'price' => 100];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if ($i && str_in($_POST, 'acao') === 'apagar') {
        $db->transaction(function ($db) use ($id) {
            $db->execute('delete from `items` where `item_id`=?', [$id]);
            $db->execute("update `market` set `sold`='t' where `item_id`=? and `sold`='f'", [$id]);
            $db->execute('delete from `blueprint_items` where `id`=?', [$id]);
        });
        gmlog(e($player->username) . ' apagou o item ' . e($i['name']), $db);
        flash('Item apagado.');
        go('items.php?tipo=' . $i['type']);
    }
    $v = ['name' => mb_substr(str_in($_POST, 'name'), 0, 80), 'description' => mb_substr(str_in($_POST, 'description'), 0, 500), 'type' => str_in($_POST, 'type') === 'armour' ? 'armour' : 'weapon',
        'effectiveness' => posint(str_in($_POST, 'effectiveness')), 'price' => posint(str_in($_POST, 'price'))];
    if (mb_strlen($v['name']) < 2 || $v['price'] < 1) flash('Preencha o nome e um preço maior que zero.', false);
    else {
        if ($i) $db->execute('update `blueprint_items` set `name`=?,`description`=?,`type`=?,`effectiveness`=?,`price`=? where `id`=?', array_merge(array_values($v), [$id]));
        else $db->autoexecute('blueprint_items', $v);
        gmlog(e($player->username) . ' salvou o item ' . e($v['name']), $db);
        flash('Item salvo.');
        go('items.php?tipo=' . $v['type']);
    }
}
include './header.php';
?>
<p><a href="items.php?tipo=<?= $v['type'] ?>">Voltar à lista</a></p>
<section class="caixa"><form method="post" action="edit_item.php<?= $i ? '?id=' . $id : '' ?>"><div class="campos" style="margin-top:0">
<?= field('name', 'Nome', $v['name'], ['attr' => 'maxlength="80" required']) ?>
<?= field('type', 'Tipo', $v['type'], ['type' => 'select', 'options' => ['weapon' => 'Arma', 'armour' => 'Armadura']]) ?>
<?= field('effectiveness', 'Força do item', $v['effectiveness'], ['type' => 'number', 'min' => 0, 'max' => 999999, 'help' => 'Somada ao ataque (arma) ou à defesa (armadura).']) ?>
<?= field('price', 'Preço em ouro', $v['price'], ['type' => 'number', 'min' => 1, 'max' => 999999999, 'help' => 'Na revenda, a loja paga metade.']) ?>
<?= field('description', 'Descrição', $v['description'], ['type' => 'textarea', 'wide' => true, 'attr' => 'maxlength="500"']) ?>
</div><div class="acoes"><button class="btn" name="acao" value="salvar">Salvar item</button></div></form></section>
<?php if ($i): ?><section class="caixa"><h2>Apagar item</h2><p>Ele some da loja, do mercado e do inventário de todos os jogadores.</p>
<form method="post" action="edit_item.php?id=<?= $id ?>" data-confirmar="Apagar este item de vez?"><input type="hidden" name="acao" value="apagar"><button class="btn perigo">Apagar item</button></form></section>
<?php endif; include './footer.php';
