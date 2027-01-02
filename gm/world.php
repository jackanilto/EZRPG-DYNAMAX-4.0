<?php
/** Cidade e minas. */
include './lib.php';
define('PAGENAME', 'Cidade e minas');
need_rank(85);
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $do = str_in($_POST, 'acao');
    $id = posint(str_in($_POST, 'id'));
    $name = mb_substr(trim(str_in($_POST, 'name')), 0, 60);
    if ($do === 'apagar') {
        // Quem está no turno recebe normalmente: o valor fica guardado no próprio turno.
        $db->execute('delete from `mines` where `id`=?', [$id]);
        flash('Mina apagada.');
    } elseif ($name === '') flash('Preencha o nome.', false);
    elseif ($do === 'cidade') {
        $db->execute("insert into `settings` (`name`,`value`) values ('city_name',?) on duplicate key update `value`=?", [$name, $name]);
        flash('Cidade salva.');
    } elseif ($do === 'mina') {
        $v = ['name' => $name, 'level' => max(1, posint(str_in($_POST, 'level'))), 'pay' => max(1, posint(str_in($_POST, 'pay'))), 'ore' => isset(ORES[str_in($_POST, 'ore')]) ? str_in($_POST, 'ore') : 'carvao'];
        if ($id) $db->execute('update `mines` set `name`=?,`level`=?,`pay`=?,`ore`=? where `id`=?', array_merge(array_values($v), [$id]));
        else $db->autoexecute('mines', $v);
        flash('Mina salva.');
    }
    gmlog(e($player->username) . ' alterou a cidade ou as minas', $db);
    go('world.php');
}
$mines = $db->execute('select m.*, (select count(*) from `player_mining` w where w.`mine_id`=m.`id`) as `n` from `mines` m order by `level`,`id`')->all();
include './header.php';
?>
<section class="caixa"><h2>Cidade</h2><form method="post" action="world.php"><div class="campos"><?= field('name', 'Nome da cidade', $setting->city_name ?? '', ['attr' => 'maxlength="60" required', 'id' => 'c']) ?></div><div class="acoes"><button class="btn" name="acao" value="cidade">Salvar cidade</button></div></form></section>
<section class="caixa"><h2>Minas</h2><p>O pagamento é o do turno completo, de <?= SHIFT ?> horas. Turnos menores pagam de <?= round(100 * mine_pay(100000, 1) / 100000, 1) ?>% (1 hora) a <?= round(100 * mine_pay(100000, SHIFT - 1) / 100000) ?>% (<?= SHIFT - 1 ?> horas).</p>
<?php foreach (array_merge($mines, [['id' => 0, 'name' => '', 'level' => 1, 'pay' => 100, 'ore' => 'carvao', 'n' => 0]]) as $m): ?>
<form method="post" action="world.php" class="linha-mina"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><div class="campos">
<?= field('name', $m['id'] ? 'Mina' : 'Nova mina', $m['name'], ['attr' => 'maxlength="60" required', 'id' => $m['id']]) ?>
<?= field('level', 'Nível mínimo', $m['level'], ['type' => 'number', 'min' => 1, 'max' => 9999, 'id' => $m['id']]) ?>
<?= field('pay', 'Ouro pelo turno completo', $m['pay'], ['type' => 'number', 'min' => 1, 'max' => 99999999, 'id' => $m['id'], 'help' => $m['id'] ? 'Trabalhando agora: ' . (int)$m['n'] : '']) ?>
<?= field('ore', 'Minério', $m['ore'], ['type' => 'select', 'options' => array_intersect_key(array_column(array_map(function ($k, $v) { return [$k, $v['nome']]; }, array_keys(MATERIALS), MATERIALS), 1, 0), ORES), 'id' => $m['id']]) ?>
</div><div class="acoes"><button class="btn<?= $m['id'] ? ' claro' : '' ?>" name="acao" value="mina"><?= $m['id'] ? 'Salvar' : 'Criar mina' ?></button><?php if ($m['id']) echo '<button class="btn perigo" name="acao" value="apagar">Apagar</button>'; ?></div></form>
<?php endforeach; ?></section>
<section class="caixa"><h2>Caça e pesca</h2><p>Animais, preços e raridade ficam em <a href="items.php?tipo=goods">Itens: caça e pesca</a>.</p></section>
<?php include './footer.php';
