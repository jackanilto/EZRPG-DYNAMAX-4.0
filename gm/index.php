<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy.
/** Resumo do painel. */
include './lib.php';
define('PAGENAME', 'Resumo');
$day = time() - 86400;
$p = $db->row('select count(*) as n, coalesce(sum(`gold`),0) as gold, coalesce(sum(`bank`),0) as bank, coalesce(max(`level`),0) as lv, coalesce(avg(`level`),0) as av, coalesce(sum(`registered`>?),0) as novos, coalesce(sum(`last_active`>?),0) as ativos, coalesce(sum(`ban`>=?),0) as ban, coalesce(sum(`hp`<=0),0) as caidos from `players`', [$day, $day, time()]);
$m = $db->row('select count(*) as n, coalesce(sum(`kills`),0) as k, coalesce(sum(`deaths`),0) as d from `monsters`');
$top = $db->execute('select `id`,`username`,`level`,`intelligence`,`kills`,`deaths` from `monsters` where `kills`+`deaths`>0 order by `kills`/(`kills`+`deaths`) desc, `kills` desc limit 5')->all();
$new = $db->execute('select `id`,`username`,`level`,`registered` from `players` order by `registered` desc limit 5')->all();
$last = (int)$db->getone("select max(cast(`value` as unsigned)) from `settings` where `name` in ('cron_last_vida','cron_last_energia')");
$num = function ($label, $v) { return '<div><b>' . number_format((float)$v, 0, ',', '.') . '</b><span>' . $label . '</span></div>'; };
include './header.php';
if (!$last) echo '<div class="aviso erro">As tarefas de vida e energia ainda não rodaram, então elas só voltam na virada do dia. <a href="pages.php#cron">Configurar</a></div>';
?>
<section class="caixa"><h2>Jogadores</h2><div class="numeros">
<?= $num('cadastrados', $p['n']) . $num('novos em 24 horas', $p['novos']) . $num('ativos em 24 horas', $p['ativos']) . $num('maior nível', $p['lv']) . $num('nível médio', $p['av']) . $num('sem vida agora', $p['caidos']) . $num('banidos', $p['ban']) ?>
</div></section>
<section class="caixa"><h2>Economia e lutas</h2><div class="numeros">
<?= $num('ouro com jogadores', $p['gold']) . $num('ouro no banco', $p['bank']) . $num('anúncios no mercado', $db->getone("select count(*) from `market` where `sold`='f'")) . $num('monstros', $m['n']) . $num('vitórias dos monstros', $m['k']) . $num('derrotas dos monstros', $m['d']) . $num('mensagens trocadas', $db->getone('select count(*) from `mail`')) ?>
</div></section>
<div class="duas">
<section class="caixa"><h2>Monstros mais difíceis</h2><?php if (!$top) echo '<p class="vazio">Aparecem aqui depois das primeiras lutas.</p>'; else { ?>
<div class="rolar"><table><thead><tr><th>Monstro</th><th class="num">Nível</th><th class="num">Inteligência</th><th class="num">Vence</th></tr></thead><tbody>
<?php foreach ($top as $t) echo '<tr><td><a href="register_monster.php?id=' . (int)$t['id'] . '">' . e($t['username']) . '</a></td><td class="num">' . (int)$t['level'] . '</td><td class="num">' . (int)$t['intelligence'] . '</td><td class="num">' . round(100 * $t['kills'] / ($t['kills'] + $t['deaths'])) . '%</td></tr>'; ?>
</tbody></table></div><?php } ?></section>
<section class="caixa"><h2>Últimos cadastros</h2><div class="rolar"><table><tbody>
<?php foreach ($new as $n) echo '<tr><td><a href="edit_member.php?id=' . (int)$n['id'] . '">' . e($n['username']) . '</a></td><td>nível ' . (int)$n['level'] . '</td><td class="num">' . date('d/m/Y', $n['registered']) . '</td></tr>'; ?>
</tbody></table></div></section>
</div>
<?php include './footer.php';
