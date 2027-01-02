<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zen.
/** Cadastro de monstros: atributos, inteligência e estilo. */
include './lib.php';
require_once __DIR__ . '/../lib/monster_ai.php';
require_once __DIR__ . '/../lib/battle_view.php';
define('PAGENAME', 'Monstros');
need_rank(85);
$id = posint(str_in($_GET, 'id'));
$images = array_map('basename', glob(__DIR__ . '/../images/monsters/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE));
$num = ['level' => ['Nível', 1, 999], 'intelligence' => ['Inteligência (1 a 10)', 1, 10], 'strength' => ['Força', 1, 99999], 'vitality' => ['Vitalidade', 1, 99999], 'agility' => ['Agilidade', 1, 99999], 'maxhp' => ['Vida', 1, 999999], 'gold' => ['Ouro', 0, 999999], 'regen_min' => ['Recuperação completa (minutos)', 1, 10080]];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $do = str_in($_POST, 'acao');
    $pid = posint(str_in($_POST, 'id'));
    if ($do === 'apagar') {
        foreach (['monster_battles', 'monster_memory', 'monster_wounds'] as $t) $db->execute("delete from `$t` where `monster_id`=?", [$pid]);
        $db->execute('delete from `monsters` where `id`=?', [$pid]);
        flash('Monstro apagado.');
        go('register_monster.php');
    }
    if ($do === 'esquecer') {
        $db->execute('delete from `monster_memory` where `monster_id`=?', [$pid]);
        flash('O monstro esqueceu tudo o que tinha aprendido sobre os jogadores.');
        go('register_monster.php?id=' . $pid);
    }
    $d = ['username' => mb_substr(str_in($_POST, 'username'), 0, 60), 'image_path' => in_array(str_in($_POST, 'image_path'), $images, true) ? str_in($_POST, 'image_path') : '', 'personality' => isset(MonsterAI::PERSONALITIES[str_in($_POST, 'personality')]) ? str_in($_POST, 'personality') : 'equilibrado', 'body' => isset(MONSTER_BODIES[str_in($_POST, 'body')]) ? str_in($_POST, 'body') : ''];
    foreach ($num as $k => $n) $d[$k] = max($n[1], min($n[2], posint(str_in($_POST, $k))));
    $d['hp'] = $d['maxhp'];
    if (mb_strlen($d['username']) < 2) {
        flash('O monstro precisa de um nome com pelo menos 2 letras.', false);
        go('register_monster.php?' . ($pid ? 'id=' . $pid : 'novo=1'));
    }
    if ($pid) $db->execute('update `monsters` set ' . implode(',', array_map(function ($k) { return "`$k`=?"; }, array_keys($d))) . ' where `id`=?', array_merge(array_values($d), [$pid]));
    else $db->autoexecute('monsters', $d);
    gmlog(e($player->username) . ' salvou o monstro ' . e($d['username']), $db);
    flash('Monstro salvo.');
    go('register_monster.php');
}

$m = $id ? $db->row('select * from `monsters` where `id`=?', [$id]) : false;
$v = $m ?: ['id' => 0, 'username' => '', 'image_path' => '', 'personality' => 'equilibrado', 'body' => '', 'level' => 1, 'intelligence' => 1, 'strength' => 3, 'vitality' => 2, 'agility' => 1, 'maxhp' => 40, 'gold' => 30, 'regen_min' => 360];
include './header.php';
if (!$id && !isset($_GET['novo'])):
?>
<section class="caixa"><div class="acoes" style="margin:0 0 12px"><a class="btn claro" href="register_monster.php?novo=1">Criar monstro</a></div>
<div class="rolar"><table><thead><tr><th></th><th>Monstro</th><th class="num">Nível</th><th class="num">Inteligência</th><th>Estilo</th><th class="num">Vida</th><th class="num">Recupera em</th><th class="num">Venceu</th><th class="num">Perdeu</th><th></th></tr></thead><tbody>
<?php foreach ($db->execute('select * from `monsters` order by `level`,`id`')->all() as $x): ?>
<tr><td><img src="../<?= e(monster_img($x['image_path'])) ?>" alt=""></td><td><b><?= e($x['username']) ?></b></td><td class="num"><?= (int)$x['level'] ?></td><td class="num"><?= (int)$x['intelligence'] ?></td><td><?= e(MonsterAI::PERSONALITIES[$x['personality']]['label'] ?? '') ?></td><td class="num"><?= (int)$x['maxhp'] ?></td><td class="num"><?= (int)$x['regen_min'] ?> min</td><td class="num"><?= (int)$x['kills'] ?></td><td class="num"><?= (int)$x['deaths'] ?></td><td class="fim"><a class="btn claro mini" href="register_monster.php?id=<?= (int)$x['id'] ?>">Editar</a></td></tr>
<?php endforeach; ?></tbody></table></div></section>
<?php include './footer.php'; exit; endif;
$help = ['intelligence' => 'A partir de 3 lembra do jogador, de 4 se cura, de 8 blefa.', 'agility' => 'Age primeiro, erra menos e pode bater duas vezes.', 'regen_min' => 'Tempo para ir de zero a cheio depois que o jogador foge. Menor é mais difícil.', 'gold' => 'O vencedor leva de metade até este valor.'];
?>
<p><a href="register_monster.php">Voltar à lista</a></p>
<form method="post" action="register_monster.php"><input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
<div class="duas"><section class="caixa"><h2><?= $m ? e($m['username']) : 'Novo monstro' ?></h2><div class="campos">
<?= field('username', 'Nome', $v['username'], ['attr' => 'maxlength="60" required']) ?>
<?= field('personality', 'Estilo de luta', $v['personality'], ['type' => 'select', 'options' => array_map(function ($p) { return $p['label']; }, MonsterAI::PERSONALITIES)]) ?>
<?= field('body', 'Corpo na luta animada', $v['body'], ['type' => 'select', 'options' => ['' => 'Automático, pela imagem'] + MONSTER_BODIES]) ?>
<?php foreach ($num as $k => $n) echo field($k, $n[0], $v[$k], ['type' => 'number', 'min' => $n[1], 'max' => $n[2]] + (isset($help[$k]) ? ['help' => $help[$k]] : [])); ?>
</div><div class="acoes"><button class="btn" name="acao" value="salvar">Salvar monstro</button></div></section>
<section class="caixa"><h2>Imagem</h2><div class="campos" style="grid-template-columns:1fr"><?= field('image_path', 'Arquivo', basename($v['image_path']), ['type' => 'select', 'options' => array_combine($images, $images), 'help' => 'Para usar outra, coloque o arquivo na pasta images/monsters.', 'attr' => 'onchange="document.getElementById(\'amostra\').src=\'../images/monsters/\'+encodeURIComponent(this.value)"']) ?></div>
<p><img class="amostra" id="amostra" width="200" src="../<?= e($v['image_path'] ? monster_img($v['image_path']) : 'images/monsters/' . rawurlencode($images[0] ?? '')) ?>" alt="Imagem do monstro"></p></section></div></form>
<?php if ($m): ?><section class="caixa"><h2>Memória e exclusão</h2><p>Apagar a memória faz o monstro esquecer como cada jogador luta.</p><div class="acoes">
<form method="post" action="register_monster.php"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><button class="btn claro" name="acao" value="esquecer">Apagar a memória</button></form>
<form method="post" action="register_monster.php" data-confirmar="Apagar este monstro de vez?"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><input type="hidden" name="acao" value="apagar"><button class="btn perigo">Apagar monstro</button></form></div></section>
<?php endif; include './footer.php';
