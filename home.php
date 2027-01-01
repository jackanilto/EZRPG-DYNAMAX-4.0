<?php
/** Início: ficha do personagem e o que fazer agora. Versão original da página por Janiltojack. */
require_once("lib.php");
define("PAGENAME", $lang['page_home']);
$player = check_user($secret_key, $db);
$g = $db->execute("select b.`type`,b.`name`,b.`effectiveness` from `items` i join `blueprint_items` b on b.`id`=i.`item_id` where i.`player_id`=? and i.`status`='equipped'", [(int)$player->id])->all();
$gear = array_column($g, null, 'type');
$next = [];
if ($db->getone('select 1 from `monster_battles` where `player_id`=?', [(int)$player->id])) $next[] = ['arena', 'Você deixou uma luta no meio.', 'battlem.php', 'Continuar'];
if ($player->stat_points > 0) $next[] = ['star', 'Você tem <b>' . (int)$player->stat_points . '</b> ponto(s) de atributo para usar.', 'stat_points.php', 'Distribuir'];
if ($player->hp <= 0) $next[] = ['hospital', 'Você está sem vida e não pode lutar.', 'hospital.php', 'Ir ao hospital'];
elseif ($player->hp < $player->maxhp * 0.4) $next[] = ['hospital', 'Sua vida está baixa.', 'hospital.php', 'Curar'];
if ($n = unread_messages($player->id, $db)) $next[] = ['mail', "Você tem <b>$n</b> mensagem(ns) não lida(s).", 'mail.php', 'Ler'];
if (!isset($gear['weapon'])) $next[] = ['sword', 'Você está lutando sem arma.', $db->getone("select i.`id` from `items` i join `blueprint_items` b on b.`id`=i.`item_id` where i.`player_id`=? and b.`type`='weapon'", [(int)$player->id]) ? 'inventory.php' : 'shop.php', 'Conseguir uma'];
if ($player->hp > 0 && $player->energy > 0 && !($next && $next[0][0] === 'arena')
    && ($m = $db->row('select `id`,`username`,`level` from `monsters` where `level`<=? order by `level` desc limit 1', [(int)$player->level]) ?: $db->row('select `id`,`username`,`level` from `monsters` order by `level` limit 1'))) {
    $next[] = ['monster', '<b>' . e($m['username']) . '</b>, nível ' . (int)$m['level'] . ', é um bom adversário para você.', 'battlem.php?m=' . (int)$m['id'], 'Enfrentar'];
}
if ($player->search > 0) $next[] = ['explore', 'Restam <b>' . (int)$player->search . '</b> buscas para hoje.', 'search.php', 'Explorar'];
page_top();
?>
<section class="painel heroi"><img src="<?= avatar_url($player->avatar) ?>" alt=""><div><h2><?= e($player->username) ?></h2>
<span class="suave"><?= $lang['keyword_level'] ?> <?= (int)$player->level ?>, <?= (int)$player->kills ?> vitórias e <?= (int)$player->deaths ?> derrotas</span>
<dl><dt><?= $lang['keyword_hp'] ?></dt><dd><?= bar($player->hp, $player->maxhp, 'vida') ?></dd><dt><?= $lang['keyword_energy'] ?></dt><dd><?= bar($player->energy, $player->maxenergy, 'energia') ?></dd><dt><?= $lang['keyword_exp'] ?></dt><dd><?= bar($player->exp, $player->maxexp, 'exp') ?></dd></dl></div></section>
<section class="painel"><h2>O que fazer agora</h2><ul class="proximos">
<?php foreach ($next as $i => $x) echo '<li>' . icon($x[0]) . '<p>' . $x[1] . '</p><a class="btn' . ($i ? ' claro' : '') . '" href="' . $x[2] . '">' . $x[3] . '</a></li>';
if (!$next) echo '<li>' . icon('bolt') . '<p>Sua energia acabou. Ela volta aos poucos.</p><a class="btn claro" href="forum.php">Ir ao fórum</a></li>'; ?>
</ul></section>
<div class="grade">
<section class="painel"><h2>Atributos</h2><dl class="ficha-dados"><dt><?= icon('arm') . $lang['keyword_strength'] ?></dt><dd><?= (int)$player->strength ?></dd><dt><?= icon('heart') . $lang['keyword_vitality'] ?></dt><dd><?= (int)$player->vitality ?></dd><dt><?= icon('wind') . $lang['keyword_agility'] ?></dt><dd><?= (int)$player->agility ?></dd></dl></section>
<section class="painel"><h2>Equipamento</h2><dl class="ficha-dados"><?php foreach (['weapon' => ['sword', 'Sem arma'], 'armour' => ['shield', 'Sem armadura']] as $t => $i) echo '<dt>' . icon($i[0]) . (isset($gear[$t]) ? e($gear[$t]['name']) : $i[1]) . '</dt><dd>' . (isset($gear[$t]) ? '+' . (int)$gear[$t]['effectiveness'] : '0') . '</dd>'; ?></dl><p><a href="inventory.php">Abrir inventário</a></p></section>
<section class="painel"><h2>Riqueza</h2><dl class="ficha-dados"><dt><?= icon('coin') ?>Na mão</dt><dd><?= number_format($player->gold, 0, ',', '.') ?></dd><dt><?= icon('bank') ?>No banco</dt><dd><?= number_format($player->bank, 0, ',', '.') ?></dd></dl><p class="suave">Jogando há <?= intdiv(time() - $player->registered, 86400) ?> dia(s)</p></section>
</div>
<?php page_bottom();
