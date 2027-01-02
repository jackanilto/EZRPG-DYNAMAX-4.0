<?php
/** Início: ficha do personagem e o que fazer agora. Versão original da página por Janiltojack. */
require_once("lib.php");
require_once("lib/wounds.php");
define("PAGENAME", $lang['page_home']);
$player = check_user($secret_key, $db);
$gear = equipped($db, (int)$player->id);
$g = gear($db, $player->id);
$next = [];
if ($db->getone('select 1 from `monster_battles` where `player_id`=?', [(int)$player->id])) $next[] = ['arena', 'Você deixou uma luta no meio.', 'battlem.php', 'Continuar'];
$work = shift($db, (int)$player->id);
$free = !$work || $work['end'] <= time();
if ($work) $next[] = ['mine', $free ? 'Seu turno na mina acabou.' : 'Você está trabalhando na mina até ' . date('H:i', $work['end']) . '.', 'mine.php', $free ? 'Receber' : 'Ver turno'];
$qs = daily_quests($db, (int)$player->id);
$st = story($db, (int)$player->id);
$ready = count(array_filter($qs, function ($q) { return $q['done'] >= $q['goal'] && !$q['claimed']; }));
if ($c = STORY[(int)$st['chapter']] ?? null) {
    if (story_done($db, (array)$player, $st) >= $c[5]) $next[] = ['quest', 'Você terminou o capítulo <b>' . $c[0] . '</b>.', 'quests.php', 'Receber prêmio'];
    else $next[] = ['quest', '<b>' . $c[0] . ':</b> ' . mb_strtolower(mb_substr($c[6], 0, 1)) . mb_substr($c[6], 1) . '.', 'quests.php', 'Ver história'];
}
if ($ready) $next[] = ['quest', "Você tem <b>$ready</b> prêmio(s) de missão para receber.", 'quests.php', 'Receber'];
elseif (!$c && count(array_filter($qs, function ($q) { return !$q['claimed']; }))) $next[] = ['quest', 'Há missões novas no quadro da taverna.', 'quests.php', 'Ver missões'];
if ($player->stat_points > 0) $next[] = ['star', 'Você tem <b>' . (int)$player->stat_points . '</b> ponto(s) de atributo para usar.', 'stat_points.php', 'Distribuir'];
if ($player->hp <= 0) $next[] = ['hospital', 'Você está sem vida e não pode lutar.', 'hospital.php', 'Ir ao hospital'];
elseif ($player->hp < $player->maxhp * 0.4) $next[] = ['hospital', 'Sua vida está baixa.', 'hospital.php', 'Curar'];
if ($n = unread_messages($player->id, $db)) $next[] = ['mail', "Você tem <b>$n</b> mensagem(ns) não lida(s).", 'mail.php', 'Ler'];
if (!isset($gear['arma'])) $next[] = ['sword', 'Você está lutando sem arma.', $db->getone("select i.`id` from `items` i join `blueprint_items` b on b.`id`=i.`item_id` where i.`player_id`=? and b.`type`='weapon'", [(int)$player->id]) ? 'inventory.php' : 'shop.php', 'Conseguir uma'];
if ($free && $player->hp > 0 && $player->energy > 0 && !($next && $next[0][0] === 'arena')
    && ($m = $db->row('select `id`,`username`,`level` from `monsters` where `story`=0 and `level`<=? order by `level` desc limit 1', [(int)$player->level]) ?: $db->row('select `id`,`username`,`level` from `monsters` where `story`=0 order by `level` limit 1'))) {
    $next[] = ['monster', '<b>' . e($m['username']) . '</b>, nível ' . (int)$m['level'] . ', é um bom adversário para você.', 'battlem.php?m=' . (int)$m['id'], 'Enfrentar'];
}
if ($free && $player->hp > 0 && $player->energy > 0 && !($next && $next[0][0] === 'arena') && ($w = wounds($db, (int)$player->id))) {
    asort($w);
    $w = $db->row('select `id`,`username`,`maxhp` from `monsters` where `id`=?', [array_key_first($w)]) + ['hp' => reset($w)];
    $url = 'battlem.php?m=' . (int)$w['id'];
    $next = array_values(array_filter($next, function ($x) use ($url) { return $x[2] !== $url; })); // não sugere o mesmo monstro duas vezes
    $next[] = ['heart', '<b>' . e($w['username']) . '</b> ainda está ferido: ' . round(100 * $w['hp'] / $w['maxhp']) . '% de vida, e subindo.', 'battlem.php?m=' . (int)$w['id'], 'Voltar a atacar'];
}
if ($free && $player->search > 0) $next[] = ['explore', 'Restam <b>' . (int)$player->search . '</b> buscas para hoje.', 'search.php', 'Explorar'];
$day = today($db, (int)$player->id);
if (!$work && $day['mine_hours'] < SHIFT) $next[] = ['mine', 'A mina paga por até ' . (SHIFT - $day['mine_hours']) . ' hora(s) de trabalho hoje.', 'mine.php', 'Trabalhar'];
$buf = active_buffs($db, (int)$player->id);
$plus = function ($e) use ($buf) { return isset($buf[$e]) ? ' <span class="ganho">+' . (int)$buf[$e]['amount'] . '</span>' : ''; };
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
<section class="painel"><h2>Atributos</h2><dl class="ficha-dados"><dt><?= icon('arm') . $lang['keyword_strength'] ?></dt><dd><?= (int)$player->strength . $plus('forca') ?></dd><dt><?= icon('heart') . $lang['keyword_vitality'] ?></dt><dd><?= (int)$player->vitality ?></dd><dt><?= icon('wind') . $lang['keyword_agility'] ?></dt><dd><?= (int)$player->agility . $plus('agilidade') ?></dd></dl></section>
<section class="painel"><h2>Equipamento</h2><dl class="ficha-dados"><dt><?= icon('sword') . e(isset($gear['arma']) ? item_name($gear['arma']) : 'Sem arma') ?></dt><dd>+<?= num($g['ataque']) ?></dd><dt><?= icon('shield') . e(isset($gear['peito']) ? item_name($gear['peito']) : 'Sem armadura') ?></dt><dd>+<?= num($g['defesa']) ?></dd><dt><?= icon('bag') ?>Espaços em uso</dt><dd><?= count($gear) ?> de <?= count(SLOTS) ?></dd></dl><p><a href="inventory.php">Abrir inventário</a></p></section>
<section class="painel"><h2>Riqueza</h2><dl class="ficha-dados"><dt><?= icon('coin') ?>Na mão</dt><dd><?= number_format($player->gold, 0, ',', '.') ?></dd><dt><?= icon('bank') ?>No banco</dt><dd><?= number_format($player->bank, 0, ',', '.') ?></dd></dl><p class="suave">Jogando há <?= intdiv(time() - $player->registered, 86400) ?> dia(s)</p></section>
</div>
<?php page_bottom();
