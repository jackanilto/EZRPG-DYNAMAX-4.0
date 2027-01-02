<?php
/** Exploração. */
require_once 'lib.php';
require_once 'lib/scene.php';
define('PAGENAME', $lang['page_search']);
$player = check_user($secret_key, $db);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $id = (int)$player->id;
    if ($w = busy($db, $id)) {
        flash($w, false);
        go('search.php');
    }
    $db->execute('update `players` set `search`=`search`-1 where `id`=? and `search`>0', [$id]);
    if ($db->affected_rows() < 1) {
        flash('Você já explorou tudo o que podia hoje. Volte amanhã.', false);
        go('search.php');
    }
    track($db, $id, 'explorar');
    $n = mt_rand(1, 50);
    $img = 'angry';
    if ($n === 50) {
        $v = mt_rand(1, 3);
        $db->execute('update `players` set `stat_points`=`stat_points`+? where `id`=?', [$v, $id]);
        $msg = "Que sorte! Você encontrou <b>$v</b> ponto(s) de atributo.";
        $img = 'rofl';
    } elseif ($n >= 46) {
        $v = min($player->maxenergy - $player->energy, mt_rand(1, 5));
        $v = max(0, $v);
        $db->execute('update `players` set `energy`=least(`maxenergy`,`energy`+?) where `id`=?', [$v, $id]);
        $msg = $v ? "Você descansou à sombra e recuperou <b>$v</b> de energia." : 'Você achou um lugar para descansar, mas já está com a energia cheia.';
        $img = 'laugh';
    } elseif ($n >= 27) {
        $v = mt_rand(1, 10) * $player->level;
        $db->execute('update `players` set `gold`=`gold`+? where `id`=?', [$v, $id]);
        $msg = "Você encontrou <b>$v</b> de ouro!";
        $img = 'smile';
    } elseif ($n <= 2 && ($b = $db->row("select `id`,`name`,`effect` from `blueprint_items` where `type`='potion' order by rand() limit 1"))) {
        $db->autoexecute('items', ['player_id' => $id, 'item_id' => (int)$b['id']]);
        $msg = 'Você achou: <b>' . e($b['name']) . '</b>! Está no seu <a href="inventory.php">inventário</a>.';
        $img = 'laugh';
    } elseif ($n >= 20 && ($m = $db->row('select `id`,`username` from `monsters` where `story`=0 and `level` between ? and ? order by rand() limit 1', [$player->level - 3, $player->level + 2]))) {
        $msg = 'Você deu de cara com <b>' . e($m['username']) . '</b>! <a class="btn" href="battlem.php?m=' . (int)$m['id'] . '">Enfrentar</a>';
        $img = 'surprised';
    } elseif ($n <= 12) {
        $v = mt_rand(1, 3);
        give_material($db, $id, 'madeira', $v);
        $msg = 'Você juntou ' . materials_text(['madeira' => $v]) . ' para a <a href="forge.php">forja</a>.';
        $img = 'smile';
    } else {
        $msg = 'Você não encontrou nada desta vez.';
        $img = 'sad';
    }
    $_SESSION['found'] = [$msg, $img];
    go('search.php');
}
$left = strtotime('tomorrow') - time();
[$msg, $img] = $_SESSION['found'] ?? ($player->search > 0 ? ['Para onde você quer ir?', 'cool'] : ['Você já explorou tudo por hoje.', 'sleepy']);
$moved = isset($_SESSION['found']);
unset($_SESSION['found']);
page_top();
echo scene(equipped($db, (int)$player->id), $moved ? 'anda' : 'parado', 'floresta', $moved ? 2000 : 0);
?>
<section class="painel"><p class="suave">Buscas restantes hoje: <b><?= (int)$player->search ?></b></p>
<div class="achado<?= $moved ? ' surge' : '' ?>" role="status"><img src="images/<?= $img ?>.png" alt=""><?= $msg ?></div>
<?php if ($player->search > 0): ?><form method="post" action="search.php" class="bussola">
<button class="btn n" name="move" value="n">Norte</button>
<button class="btn o" name="move" value="o">Oeste</button><span class="meio"><?= icon('explore') ?></span><button class="btn l" name="move" value="l">Leste</button>
<button class="btn s" name="move" value="s">Sul</button></form>
<?php else: ?><div class="achado"><p>Suas buscas voltam à meia-noite, em <b><?= $left >= 3600 ? intdiv($left, 3600) . ' h ' : '' ?><?= max(1, intdiv($left % 3600, 60)) ?> min</b>.</p><p><a class="btn" href="monster.php">Enfrentar monstros</a> <a class="btn claro" href="home.php">Voltar ao início</a></p></div><?php endif; ?></section>
<?php page_bottom();
