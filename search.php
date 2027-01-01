<?php
/** Exploração. */
require_once 'lib.php';
define('PAGENAME', $lang['page_search']);
$player = check_user($secret_key, $db);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $id = (int)$player->id;
    $db->execute('update `players` set `search`=`search`-1 where `id`=? and `search`>0', [$id]);
    if ($db->affected_rows() < 1) {
        flash('Você já explorou tudo o que podia hoje. Volte amanhã.', false);
        go('search.php');
    }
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
    } elseif ($n >= 20 && ($m = $db->row('select `id`,`username` from `monsters` where `level` between ? and ? order by rand() limit 1', [$player->level - 3, $player->level + 2]))) {
        $msg = 'Você deu de cara com <b>' . e($m['username']) . '</b>! <a class="btn" href="battlem.php?m=' . (int)$m['id'] . '">Enfrentar</a>';
        $img = 'surprised';
    } else {
        $msg = 'Você não encontrou nada desta vez.';
        $img = 'sad';
    }
    $_SESSION['found'] = [$msg, $img];
    go('search.php');
}
[$msg, $img] = $_SESSION['found'] ?? ['Para onde você quer ir?', 'cool'];
unset($_SESSION['found']);
page_top();
$off = $player->search > 0 ? '' : ' disabled';
?>
<section class="painel"><p class="suave">Buscas restantes hoje: <b><?= (int)$player->search ?></b></p>
<div class="achado" role="status"><img src="images/<?= $img ?>.png" alt=""><?= $msg ?></div>
<form method="post" action="search.php" class="bussola">
<button class="btn n" name="move" value="n"<?= $off ?>>Norte</button>
<button class="btn o" name="move" value="o"<?= $off ?>>Oeste</button><span class="meio"><?= icon('explore') ?></span><button class="btn l" name="move" value="l"<?= $off ?>>Leste</button>
<button class="btn s" name="move" value="s"<?= $off ?>>Sul</button></form></section>
<?php page_bottom();
