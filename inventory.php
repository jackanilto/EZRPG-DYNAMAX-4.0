<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy.
/** Inventário: personagem com os espaços de equipamento e a bolsa em grade. */
require_once 'lib.php';
define('PAGENAME', $lang['page_inventory']);
$player = check_user($secret_key, $db);
$id = (int)$player->id;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $item = posint(str_in($_POST, 'id'));
    if (str_in($_POST, 'acao') === 'usar') {
        [$ok, $msg] = use_potion($db, $id, $item);
        flash($msg, $ok);
        go('inventory.php');
    }
    go('inventory.php' . (toggle_item($db, $id, $item) ? '?item=' . $item : ''));
}

$on = equipped($db, $id);
$buf = active_buffs($db, $id);
$g = gear($db, $id);
$p = buffed($db, (array)$player);
// Peças iguais ocupam um quadro só, com a quantidade.
$bag = $db->execute("select min(i.`id`) as `id`, count(*) as `n`, i.`plus`, b.`id` as `bid`, b.`name`, b.`description`, b.`type`, b.`slot`, b.`effect`, b.`effectiveness`, b.`duration`, b.`price` from `items` i join `blueprint_items` b on b.`id`=i.`item_id` where i.`player_id`=? and i.`status`='unequipped' group by i.`plus`, b.`id`, b.`name`, b.`description`, b.`type`, b.`slot`, b.`effect`, b.`effectiveness`, b.`duration`, b.`price` order by b.`type`, b.`slot`, b.`effectiveness` desc", [$id])->all();
$mats = materials($db, $id);
$sel = posint(str_in($_GET, 'item'));

/** Um quadro com item. O link funciona mesmo sem JavaScript. */
function item_cell(array $x, bool $worn): string
{
    global $sel;
    $name = e(item_name($x));
    return '<a class="quadro t' . item_tier($x) . ((int)$x['id'] === $sel ? ' ativo' : '') . '" href="inventory.php?item=' . (int)$x['id'] . '#detalhe" draggable="true" data-item="' . (int)$x['id'] . '" data-tipo="' . (['potion' => 'pocao', 'goods' => 'produto'][$x['type']] ?? 'equipamento') . '" data-espaco="' . e($x['slot']) . '"' . ($worn ? ' data-usado="1"' : '') . ' title="' . $name . ': ' . item_text($x) . '"><img src="' . item_img($x) . '" alt="' . $name . '" draggable="false">' . plus_tag($x) . (($x['n'] ?? 1) > 1 ? '<b>' . (int)$x['n'] . '</b>' : '') . '</a>';
}

/** Um espaço do personagem, cheio ou vazio. */
function slot_cell(string $slot, array $on): string
{
    $x = $on[$slot] ?? null;
    $name = SLOTS[$slot]['nome'];
    return '<li data-slot="' . $slot . '">' . ($x ? item_cell($x, true)
        : '<span class="quadro vazio" title="' . $name . ': vazio"><img src="images/items/' . ($slot === 'arma' ? 'espada' : $slot) . '-2.svg" alt=""></span>') . '<small>' . $name . '</small></li>';
}

page_top();
$names = array_keys(SLOTS);
?>
<div class="inventario">
<section class="boneco" aria-label="Equipamento em uso">
<ul><?php foreach (array_slice($names, 0, 5) as $s) echo slot_cell($s, $on); ?></ul>
<figure><img src="<?= avatar_url($player->avatar) ?>" alt=""><figcaption><b><?= e($player->username) ?></b><?= $lang['keyword_level'] ?> <?= (int)$player->level ?></figcaption></figure>
<ul><?php foreach (array_slice($names, 5) as $s) echo slot_cell($s, $on); ?></ul>
<dl><dt>Ataque</dt><dd>+<?= num($g['ataque']) ?></dd><dt>Defesa</dt><dd>+<?= num($g['defesa']) ?></dd><dt>Dano causado</dt><dd>+<?= num($g['dano']) ?>%</dd><dt>Proteção</dt><dd>+<?= num($g['protecao']) ?>%</dd><dt>Força</dt><dd><?= (int)$p['strength'] ?></dd><dt>Agilidade</dt><dd><?= (int)$p['agility'] ?></dd></dl>
</section>
<section class="bolsa" aria-label="Bolsa">
<div class="bolsa-topo" role="group" aria-label="Filtrar itens"><button type="button" data-filtro="" aria-pressed="true">Tudo</button><button type="button" data-filtro="equipamento" aria-pressed="false">Equipamentos</button><button type="button" data-filtro="pocao" aria-pressed="false">Poções</button><button type="button" data-filtro="produto" aria-pressed="false">Caça e pesca</button><button type="button" data-filtro="material" aria-pressed="false">Materiais</button><span><?= array_sum(array_column($bag, 'n')) + array_sum($mats) ?> itens</span></div>
<div class="quadros"><?php
foreach ($bag as $x) echo item_cell($x, false);
foreach ($mats as $k => $n) echo '<a class="quadro material" href="forge.php" data-tipo="material" title="' . MATERIALS[$k]['nome'] . '"><img src="' . material_img($k) . '" alt="' . MATERIALS[$k]['nome'] . '"><b>' . $n . '</b></a>';
for ($i = count($bag) + count($mats), $max = max(30, (int)ceil($i / 6) * 6); $i < $max; $i++) echo '<span class="quadro"></span>';
?></div>
<div class="bolsa-base"><span class="ouro"><?= icon('coin') ?> <?= number_format($player->gold, 0, ',', '.') ?></span><a href="shop.php">Loja</a><a href="market.php">Mercado</a></div>
</section>
<section class="painel detalhes" id="detalhe" aria-live="polite">
<?php
$found = false;
foreach (array_merge(array_values($on), $bag) as $x) {
    $worn = !isset($x['n']);
    $potion = $x['type'] === 'potion';
    $busy = $potion && isset($buf[$x['effect']]);
    $show = (int)$x['id'] === $sel;
    $found = $found || $show;
    $label = $potion ? ($busy ? 'Já está em uso' : 'Usar') : $lang[$worn ? 'keyword_unequip' : 'keyword_equip'];
    echo '<article class="detalhe" data-item="' . (int)$x['id'] . '"' . ($show ? '' : ' hidden') . '><span class="quadro t' . item_tier($x) . '"><img src="' . item_img($x) . '" alt=""></span><div><h2>' . e(item_name($x)) . '</h2><p><b>' . item_text($x) . '</b> <span class="suave">' . item_kind($x) . ($worn ? ', em uso' : ((int)$x['n'] > 1 ? ', ' . (int)$x['n'] . ' na bolsa' : '')) . '</span> ' . ($worn ? '' : item_diff($x, $on)) . '</p><p>' . e($x['description']) . '</p></div>'
        . ($x['type'] === 'goods' ? '<form><a class="btn" href="fair.php">Vender na feira</a> <a class="btn claro" href="forge.php?aba=materiais">Desmanchar</a> <a class="btn claro" href="market_sell.php?item=' . (int)$x['id'] . '">' . $lang['keyword_msell'] . '</a></form></article>'
        : '<form method="post" action="inventory.php"><input type="hidden" name="id" value="' . (int)$x['id'] . '">' . ($potion ? '<input type="hidden" name="acao" value="usar">' : '') . '<button class="btn' . ($worn ? ' claro' : '') . '"' . ($busy ? ' disabled' : '') . '>' . $label . '</button>'
        . ($potion ? '' : ' <a class="btn claro" href="forge.php?item=' . (int)$x['id'] . '">Melhorar</a>') . ' <a class="btn claro" href="shop.php?act=sell&id=' . (int)$x['id'] . '">' . $lang['keyword_sell'] . '</a> <a class="btn claro" href="market_sell.php?item=' . (int)$x['id'] . '">' . $lang['keyword_msell'] . '</a></form></article>');
}
echo '<p class="dica suave"' . ($found ? ' hidden' : '') . '>' . ($bag || $on ? 'Toque em um item para ver o que ele faz. No computador, dois cliques equipam ou usam, e dá para arrastar.' : 'Sua bolsa está vazia. Compre a primeira arma na <a href="shop.php">loja</a>.') . '</p>';
?>
</section>
</div>
<?php page_bottom();
