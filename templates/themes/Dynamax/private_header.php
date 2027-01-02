<?php
/** Tema Dynamax: topo, menu e início da área principal. */
$__now = basename($_SERVER['SCRIPT_NAME']);
$__now = ['battlem.php' => 'monster.php', 'market_sell.php' => 'market.php', 'profile.php' => 'members.php', 'stat_points.php' => 'home.php', 'fair.php' => 'hunt.php'][$__now] ?? $__now;
$__ic = ['home.php' => 'home', 'city.php' => 'city', 'quests.php' => 'quest', 'mine.php' => 'mine', 'forge.php' => 'forge', 'hunt.php' => 'fish', 'log.php' => 'log', 'inventory.php' => 'bag', 'bank.php' => 'bank', 'hospital.php' => 'hospital', 'monster.php' => 'monster', 'battle.php' => 'arena', 'search.php' => 'explore', 'shop.php' => 'shop', 'market.php' => 'market', 'mail.php' => 'mail', 'members.php' => 'users', 'forum.php' => 'forum', 'custom.php' => 'account', 'help.php' => 'help', 'logout.php' => 'logout'];
$__css = 'templates/themes/Dynamax/style.css';
?><!DOCTYPE html>
<html lang="<?= $config_language === 'en' ? 'en' : 'pt-br' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#0d1214">
<title><?= e(PAGENAME) ?> - <?= e($config_name) ?></title>
<link rel="icon" href="images/icone.svg" type="image/svg+xml">
<link rel="stylesheet" href="templates/game.css?v=<?= filemtime('templates/game.css') ?>">
<link rel="stylesheet" href="<?= $__css ?>?v=<?= filemtime($__css) ?>">
<script src="lib/script.js?v=<?= filemtime('lib/script.js') ?>" defer></script>
</head>
<body>
<a class="pular" href="#conteudo">Ir para o conteúdo</a>
<header class="hud"><div class="hud-dentro">
<a class="marca" href="home.php"><?= brand() ?></a>
<div class="vitais">
<div class="vital hp" title="<?= $lang['keyword_hp'] ?>"><?= icon('heart', $lang['keyword_hp']) . bar($player->hp, $player->maxhp, 'vida') ?></div>
<div class="vital en" title="<?= $lang['keyword_energy'] ?>"><?= icon('bolt', $lang['keyword_energy']) . bar($player->energy, $player->maxenergy, 'energia') ?></div>
<div class="vital xp" title="<?= $lang['keyword_exp'] ?>"><?= icon('star', $lang['keyword_exp']) . bar($player->exp, $player->maxexp, 'exp') ?></div>
</div>
<span class="ouro" title="<?= $lang['keyword_gold'] ?>"><?= icon('coin', $lang['keyword_gold']) . number_format($player->gold, 0, ',', '.') ?></span>
<a class="quem" href="home.php"><img src="<?= avatar_url($player->avatar) ?>" alt=""><span><?= e($player->username) ?>, <?= mb_strtolower($lang['keyword_level']) ?> <?= (int)$player->level ?></span></a>
</div><div class="bufs-celular"><?= buffs_html($db, (int)$player->id) ?></div></header>
<div class="mesa<?= $layout['sidebar2'] ? '' : ' sem-direita' ?>">
<nav class="nav" id="menu" aria-label="Menu do jogo">
<?php if (($setting->avatar_side ?? '') !== 'direita' || !$layout['sidebar2']) echo avatar_card($db, $player); ?>
<?php foreach ($db->execute('select * from `headers` order by `position`,`id`')->all() as $__h):
    $__ls = $db->execute('select * from `links` where `header_id`=? order by `position`,`id`', [$__h['id']])->all();
    if (!$__ls) continue; ?>
<h2><?= e($__h['name']) ?></h2><ul>
<?php foreach ($__ls as $__l):
    $__n = strpos($__l['addin'], 'unread_log') !== false ? unread_log($player->id, $db) : (strpos($__l['addin'], 'unread_messages') !== false ? unread_messages($player->id, $db) : 0); ?>
<li><a href="<?= e($__l['file']) ?>"<?= $__l['file'] === $__now ? ' aria-current="page"' : '' ?>><?= icon($__ic[$__l['file']] ?? 'link') . e($__l['name']) ?><?= $__n ? '<span class="conta" title="Não lidos">' . $__n . '</span>' : '' ?></a></li>
<?php endforeach; ?></ul>
<?php endforeach;
if ($player->gm_rank > 20) echo '<h2>Administração</h2><ul><li><a href="gm/index.php">' . icon('admin') . 'Painel</a></li></ul>';
insert_addins(2, $player, $setting, $lang, $db, ['bar.php', 'createlink.php', 'createhorlink.php']); ?>
</nav>
<main class="col1" id="conteudo">
<?php insert_addins(1, $player, $setting, $lang, $db, ['bar.php', 'createlink.php', 'createhorlink.php']); ?>
<h1 class="titulo"><?= PAGENAME ?></h1>
