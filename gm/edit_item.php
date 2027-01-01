<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy, CheapDevotion.
/** Criar ou editar um item. */
include './lib.php';
need_rank(85);
$id = posint(str_in($_GET, 'id'));
$i = $id ? $db->row('select * from `blueprint_items` where `id`=?', [$id]) : false;
if ($id && !$i) { flash('Esse item não existe.', false); go('items.php'); }
define('PAGENAME', $i ? 'Editar item' : 'Criar item');
$v = $i ?: ['name' => '', 'description' => '', 'type' => in_array(str_in($_GET, 'tipo'), ['armour', 'potion', 'goods'], true) ? str_in($_GET, 'tipo') : 'weapon', 'effectiveness' => 1, 'price' => 100, 'effect' => '', 'duration' => 20, 'slot' => 'peito'];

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
    $v = ['name' => mb_substr(str_in($_POST, 'name'), 0, 80), 'description' => mb_substr(str_in($_POST, 'description'), 0, 500), 'type' => in_array(str_in($_POST, 'type'), ['armour', 'potion', 'goods'], true) ? str_in($_POST, 'type') : 'weapon',
        'effectiveness' => posint(str_in($_POST, 'effectiveness')), 'price' => posint(str_in($_POST, 'price')),
        'effect' => str_in($_POST, 'type') === 'potion' ? (isset(POTIONS[str_in($_POST, 'effect')]) ? str_in($_POST, 'effect') : 'vida') : '', 'duration' => min(1440, posint(str_in($_POST, 'duration')))];
    if ($v['type'] === 'goods') $v['effect'] = isset(AREAS[str_in($_POST, 'area')]) ? str_in($_POST, 'area') : 'campo';
    $slot = str_in($_POST, 'slot');
    $v['slot'] = in_array($v['type'], ['potion', 'goods'], true) ? '' : ($v['type'] === 'weapon' ? 'arma' : (isset(SLOTS[$slot]) && $slot !== 'arma' ? $slot : 'peito'));
    if (in_array(SLOTS[$v['slot']]['da'] ?? '', ['dano', 'protecao'], true)) $v['effectiveness'] = min(50, $v['effectiveness']);
    if ($v['type'] === 'potion') $v['effectiveness'] = max(1, min($v['effect'] === 'vida' ? 100 : 500, $v['effectiveness']));
    if ($v['type'] === 'goods') $v['effectiveness'] = max(1, min(3, $v['effectiveness']));
    if ($v['type'] === 'potion' && POTIONS[$v['effect']]['buf']) $v['duration'] = max(1, $v['duration']);
    else $v['duration'] = 0;
    if (mb_strlen($v['name']) < 2 || $v['price'] < 1) flash('Preencha o nome e um preço maior que zero.', false);
    else {
        if ($i) $db->execute('update `blueprint_items` set `name`=?,`description`=?,`type`=?,`effectiveness`=?,`price`=?,`effect`=?,`duration`=?,`slot`=? where `id`=?', array_merge(array_values($v), [$id]));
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
<?= field('type', 'Tipo', $v['type'], ['type' => 'select', 'options' => ['weapon' => 'Arma', 'armour' => 'Armadura', 'potion' => 'Poção', 'goods' => 'Caça ou pesca']]) ?>
<?= field('slot', 'Espaço da armadura', $v['slot'], ['type' => 'select', 'options' => array_map(function ($s) { return $s['nome'] . ' (' . mb_strtolower(STATS[$s['da']]) . ')'; }, array_diff_key(SLOTS, ['arma' => 1])), 'help' => 'Só para armaduras e acessórios.']) ?>
<?= field('effectiveness', 'Força do item', $v['effectiveness'], ['type' => 'number', 'min' => 0, 'max' => 999999, 'help' => 'Arma: soma ao ataque. Armadura: soma à defesa. Outras peças: % de dano ou de proteção, até 50. Em poção: % de vida, pontos de energia ou % do buf. Em caça e pesca: 1 comum, 2 incomum, 3 raro.']) ?>
<?= field('price', 'Preço em ouro', $v['price'], ['type' => 'number', 'min' => 1, 'max' => 999999999, 'help' => 'Na revenda, a loja paga metade.']) ?>
<?= field('effect', 'Efeito da poção', $v['effect'], ['type' => 'select', 'options' => ['' => 'Não é poção'] + array_map(function ($p) { return $p['nome'] . ($p['buf'] ? ' (buf)' : ' (na hora)'); }, POTIONS)]) ?>
<?= field('area', 'Lugar da caça ou pesca', $v['effect'], ['type' => 'select', 'options' => array_map(function ($a) { return $a['nome'] . ' (' . ($a['tipo'] === 'pesca' ? 'pesca' : 'caça') . ', nível ' . $a['nivel'] . ')'; }, AREAS), 'help' => 'Só para caça e pesca.']) ?>
<?= field('duration', 'Duração do buf (minutos)', $v['duration'], ['type' => 'number', 'min' => 0, 'max' => 1440, 'help' => 'Só para força, agilidade e vida máxima.']) ?>
<?= field('description', 'Descrição', $v['description'], ['type' => 'textarea', 'wide' => true, 'attr' => 'maxlength="500"']) ?>
</div><div class="acoes"><button class="btn" name="acao" value="salvar">Salvar item</button></div></form></section>
<?php if ($i): ?><section class="caixa"><h2>Apagar item</h2><p>Ele some da loja, do mercado e do inventário de todos os jogadores.</p>
<form method="post" action="edit_item.php?id=<?= $id ?>" data-confirmar="Apagar este item de vez?"><input type="hidden" name="acao" value="apagar"><button class="btn perigo">Apagar item</button></form></section>
<?php endif; include './footer.php';
