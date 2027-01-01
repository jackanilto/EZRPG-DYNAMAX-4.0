<?php
// Baseado no ezRPG. Autores originais deste arquivo: Bogatabeav.
/** Blocos que aparecem ao lado e no topo das páginas do jogo. */
include './lib.php';
define('PAGENAME', 'Módulos');
need_rank(75);
$files = array_map('basename', glob(__DIR__ . '/../addins/*.php'));
$places = ['0' => 'Desligado', '1' => 'Topo', '2' => 'Coluna do menu', '3' => 'Segunda coluna'];
$names = ['bar.php' => 'Ficha do jogador', 'createhorlink.php' => 'Menu do topo', 'createlink.php' => 'Menu lateral', 'leaders.php' => 'Ranking', 'threads.php' => 'Tópicos recentes', 'CClogo.php' => 'Licença'];
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    foreach ($files as $i => $f) {
        $p = str_in($_POST, "lugar$i");
        if (!isset($places[$p])) continue;
        $d = [mb_substr(str_in($_POST, "nome$i"), 0, 60) ?: $f, (int)$p, min(127, posint(str_in($_POST, "ordem$i")))];
        $has = $db->getone('select `id` from `addins` where `link`=?', [$f]);
        if ($has) $db->execute('update `addins` set `name`=?,`position`=?,`ord`=? where `link`=?', array_merge($d, [$f]));
        elseif ($p !== '0') $db->autoexecute('addins', ['name' => $d[0], 'position' => $d[1], 'ord' => $d[2], 'link' => $f]);
    }
    flash('Módulos salvos.');
    go('addins.php');
}
include './header.php';
?>
<section class="caixa"><p>A ordem decide quem aparece primeiro dentro do mesmo lugar. Com 2 colunas, a segunda coluna não aparece.</p>
<form method="post" action="addins.php"><div class="rolar"><table><thead><tr><th>Nome</th><th>Arquivo</th><th>Lugar</th><th>Ordem</th></tr></thead><tbody>
<?php foreach ($files as $i => $f):
    $a = $db->row('select * from `addins` where `link`=?', [$f]) ?: ['name' => $names[$f] ?? $f, 'position' => 0, 'ord' => 1]; ?>
<tr><td><input type="text" style="min-width:150px" name="nome<?= $i ?>" aria-label="Nome de <?= e($f) ?>" value="<?= e($a['name']) ?>"></td><td><?= e($f) ?></td>
<td><select style="min-width:160px" name="lugar<?= $i ?>" aria-label="Lugar de <?= e($f) ?>"><?php foreach ($places as $k => $t) echo '<option value="' . $k . '"' . ((int)$a['position'] === (int)$k ? ' selected' : '') . ">$t</option>"; ?></select></td>
<td><input type="number" style="min-width:80px" min="0" max="127" name="ordem<?= $i ?>" aria-label="Ordem de <?= e($f) ?>" value="<?= (int)$a['ord'] ?>"></td></tr>
<?php endforeach; ?></tbody></table></div><div class="acoes"><button class="btn">Salvar módulos</button></div></form></section>
<?php include './footer.php';
