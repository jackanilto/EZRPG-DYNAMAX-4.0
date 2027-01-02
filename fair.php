<?php
/** Feira da cidade: compra a caça e a pesca dos jogadores. */
require_once 'lib.php';
define('PAGENAME', 'Feira de caça e pesca');
$player = check_user($secret_key, $db);
$id = (int)$player->id;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $only = posint(str_in($_POST, 'item'));
    $one = str_in($_POST, 'qtd') === '1';
    $all = str_in($_POST, 'tudo') === '1';
    [$n, $gold] = $db->transaction(function ($db) use ($id, $only, $one, $all) {
        $db->row('select `id` from `players` where `id`=? for update', [$id]);
        $n = $gold = 0;
        $sql = "select b.`id` as `bid`, b.`price`, count(*) as `n` from `items` i join `blueprint_items` b on b.`id`=i.`item_id` where i.`player_id`=? and b.`type`='goods'" . ($all ? '' : ' and b.`id`=?') . ' group by b.`id`, b.`price`';
        foreach ($db->execute($sql, $all ? [$id] : [$id, $only])->all() as $x) {
            $db->execute('delete from `items` where `player_id`=? and `item_id`=? limit ' . ($one && !$all ? 1 : (int)$x['n']), [$id, (int)$x['bid']]);
            $k = $db->affected_rows();
            $n += $k;
            $gold += $k * fair_price($x);
        }
        if ($gold) $db->execute('update `players` set `gold`=`gold`+? where `id`=?', [$gold, $id]);
        track($db, $id, 'vender', $n);
        return [$n, $gold];
    });
    $n ? flash("Você vendeu <b>$n</b> por <b>" . number_format($gold, 0, ',', '.') . '</b> de ouro.') : flash('Você não tem isso para vender.', false);
    go('fair.php');
}

$have = array_column($db->execute("select b.`id`, count(*) as `n` from `items` i join `blueprint_items` b on b.`id`=i.`item_id` where i.`player_id`=? and b.`type`='goods' group by b.`id`", [$id])->all(), 'n', 'id');
$list = $db->execute("select *, `id` as `bid` from `blueprint_items` where `type`='goods' order by field(`effect`,'" . implode("','", array_keys(AREAS)) . "'),`effectiveness`")->all();
$sum = 0;
foreach ($list as $x) $sum += ($have[$x['id']] ?? 0) * fair_price($x);
/** Preço de hoje comparado com o normal. */
function trend(array $x): string
{
    $d = (int)round(100 * fair_price($x) / $x['price']) - 100;
    return '<span class="' . ($d > 0 ? 'ganho' : ($d < 0 ? 'perda' : 'suave')) . '">' . ($d > 0 ? "+$d%" : ($d < 0 ? '−' . abs($d) . '%' : 'normal')) . '</span>';
}
page_top();
?>
<p>Os preços mudam todo dia, de 20% abaixo a 20% acima do normal. Se hoje está ruim, guarde e volte amanhã.</p>
<h2>O que você tem</h2>
<?php if (!$have): ?><section class="painel"><p>Nada para vender ainda.</p><p><a class="btn" href="hunt.php">Caçar</a> <a class="btn claro" href="hunt.php?tipo=pesca">Pescar</a></p></section>
<?php else: ?><div class="rolar"><table id="table-list"><tr><th>Produto</th><th>Hoje paga</th><th>Você tem</th><th></th></tr>
<?php foreach ($list as $x): if (!($n = $have[$x['id']] ?? 0)) continue; ?>
<tr><td><img class="mini-pocao" src="<?= item_img($x) ?>" alt=""> <b><?= e($x['name']) ?></b></td><td><span class="ouro"><?= fair_price($x) ?></span> <?= trend($x) ?></td><td><?= (int)$n ?></td><td><form method="post" action="fair.php"><input type="hidden" name="item" value="<?= (int)$x['id'] ?>"><?php if ($n > 1) echo '<button class="btn claro" name="qtd" value="1">Vender 1</button> '; ?><button class="btn claro" name="qtd" value="todos"><?= $n > 1 ? "Vender $n" : 'Vender' ?></button></form></td></tr>
<?php endforeach; ?></table></div>
<form method="post" action="fair.php"><input type="hidden" name="tudo" value="1"><button class="btn">Vender tudo por <?= number_format($sum, 0, ',', '.') ?></button></form>
<?php endif; ?>
<h2>Preços de hoje</h2>
<ul class="precos"><?php foreach ($list as $x) echo '<li><span class="quadro t' . item_tier($x) . '"><img src="' . item_img($x) . '" alt=""></span><span><b>' . e($x['name']) . '</b><small>' . e(AREAS[$x['effect']]['nome'] ?? '') . '</small></span><span><b class="ouro">' . fair_price($x) . '</b>' . trend($x) . '</span></li>'; ?></ul>
<?php page_bottom();
