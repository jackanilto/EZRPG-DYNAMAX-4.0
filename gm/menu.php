<?php
/** Grupos e links do menu do jogo. */
include './lib.php';
define('PAGENAME', 'Menu do jogo');
need_rank(75);
$counters = ['' => 'Nenhum', 'unread_log' => 'Registros não lidos', 'unread_messages' => 'Mensagens não lidas'];
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $do = str_in($_POST, 'acao');
    $id = posint(str_in($_POST, 'id'));
    $name = mb_substr(str_in($_POST, 'name'), 0, 60);
    $pos = min(127, posint(str_in($_POST, 'position')));
    if ($do === 'apagar_link') {
        $db->execute('delete from `links` where `id`=?', [$id]);
        flash('Link apagado.');
    } elseif ($do === 'apagar_grupo') {
        if ($db->getone('select count(*) from `links` where `header_id`=?', [$id])) flash('Esse grupo ainda tem links. Mova ou apague os links antes.', false);
        else { $db->execute('delete from `headers` where `id`=?', [$id]); flash('Grupo apagado.'); }
    } elseif ($name === '') {
        flash('Preencha o nome.', false);
    } elseif ($do === 'grupo') {
        if ($id) $db->execute('update `headers` set `name`=?,`position`=? where `id`=?', [$name, $pos, $id]);
        else $db->autoexecute('headers', ['name' => $name, 'position' => $pos]);
        flash('Grupo salvo.');
    } elseif ($do === 'link') {
        $file = mb_substr(str_in($_POST, 'file'), 0, 190);
        $h = posint(str_in($_POST, 'header_id'));
        $a = isset($counters[str_in($_POST, 'addin')]) ? str_in($_POST, 'addin') : '';
        if ($file === '' || (preg_match('/^[a-z][a-z0-9+.\-]*:/i', $file) && !preg_match('#^https?://#i', $file))) flash('Informe uma página do jogo (exemplo: shop.php) ou um endereço com http.', false);
        elseif (!$db->getone('select `id` from `headers` where `id`=?', [$h])) flash('Escolha um grupo.', false);
        else {
            $d = ['name' => $name, 'file' => $file, 'addin' => $a, 'header_id' => $h, 'position' => $pos];
            if ($id) $db->execute('update `links` set `name`=?,`file`=?,`addin`=?,`header_id`=?,`position`=? where `id`=?', array_merge(array_values($d), [$id]));
            else $db->autoexecute('links', $d);
            flash('Link salvo.');
        }
    }
    go('menu.php');
}
$heads = $db->execute('select * from `headers` order by `position`,`id`')->all();
$opts = array_column($heads, 'name', 'id');
$links = $db->execute('select l.* from `links` l left join `headers` h on h.`id`=l.`header_id` order by h.`position`,h.`id`,l.`position`,l.`id`')->all();
$edit = posint(str_in($_GET, 'link'));
$cur = ['id' => 0, 'name' => '', 'file' => '', 'addin' => '', 'header_id' => $heads[0]['id'] ?? 0, 'position' => 1];
foreach ($links as $l) if ((int)$l['id'] === $edit) $cur = $l;
$cnt = strpos($cur['addin'], 'unread_log') !== false ? 'unread_log' : (strpos($cur['addin'], 'unread_messages') !== false ? 'unread_messages' : '');
include './header.php';
?>
<div class="duas">
<section class="caixa"><h2>Links</h2><div class="rolar"><table><thead><tr><th>Grupo</th><th class="num">Ordem</th><th>Link</th><th></th></tr></thead><tbody>
<?php foreach ($links as $l): ?><tr><td><?= e($opts[$l['header_id']] ?? 'Sem grupo') ?></td><td class="num"><?= (int)$l['position'] ?></td><td><b><?= e($l['name']) ?></b><br><small><?= e($l['file']) ?></small></td><td class="fim"><a class="btn claro mini" href="menu.php?link=<?= (int)$l['id'] ?>">Editar</a> <form method="post" action="menu.php" data-confirmar="Apagar este link do menu?"><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"><input type="hidden" name="acao" value="apagar_link"><button class="btn perigo mini">Apagar</button></form></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<div>
<section class="caixa"><h2><?= $cur['id'] ? 'Editar ' . e($cur['name']) : 'Novo link' ?></h2><form method="post" action="menu.php"><input type="hidden" name="id" value="<?= (int)$cur['id'] ?>"><div class="campos">
<?= field('name', 'Nome', $cur['name'], ['attr' => 'maxlength="60" required']) ?>
<?= field('file', 'Página', $cur['file'], ['attr' => 'required', 'help' => 'Exemplo: shop.php']) ?>
<?= field('header_id', 'Grupo', $cur['header_id'], ['type' => 'select', 'options' => $opts]) ?>
<?= field('position', 'Ordem no grupo', $cur['position'], ['type' => 'number', 'min' => 0, 'max' => 127]) ?>
<?= field('addin', 'Contador ao lado', $cnt, ['type' => 'select', 'options' => $counters]) ?>
</div><div class="acoes"><button class="btn" name="acao" value="link">Salvar link</button><?= $cur['id'] ? '<a class="btn claro" href="menu.php">Cancelar</a>' : '' ?></div></form></section>
<section class="caixa"><h2>Grupos</h2>
<?php foreach (array_merge($heads, [['id' => 0, 'name' => '', 'position' => count($heads) + 1]]) as $h): ?>
<form method="post" action="menu.php" class="tarefa"><input type="hidden" name="id" value="<?= (int)$h['id'] ?>"><div class="campos" style="grid-template-columns:2fr 1fr;margin-top:0"><?= field('name', $h['id'] ? 'Nome' : 'Novo grupo', $h['name'], ['id' => 'g' . $h['id'], 'attr' => 'maxlength="60" required']) . field('position', 'Ordem', $h['position'], ['id' => 'g' . $h['id'], 'type' => 'number', 'min' => 0, 'max' => 127]) ?></div>
<div class="acoes" style="margin:10px 0"><button class="btn claro mini" name="acao" value="grupo"><?= $h['id'] ? 'Salvar' : 'Criar grupo' ?></button><?= $h['id'] ? '<button class="btn perigo mini" name="acao" value="apagar_grupo">Apagar</button>' : '' ?></div></form>
<?php endforeach; ?></section></div></div>
<?php include './footer.php';
