<?php
$__menu = [
    'Geral' => [
        ['index.php', 'Resumo', []], ['pages.php', 'Regras do jogo', []], ['pages.php#cron', 'Tarefas automáticas', ['-']],
        ['config.php', 'Nome, idioma e e-mail', []], ['maintenance.php', 'Limpeza', []],
    ],
    'Jogadores' => [['members.php', 'Jogadores', ['edit_member.php', 'delete_member.php']], ['members.php?f=banidos', 'Banidos', ['-']]],
    'Mundo' => [['register_monster.php', 'Monstros', []], ['items.php', 'Itens e poções', ['edit_item.php']], ['world.php', 'Cidade e minas', []]],
    'Aparência' => [['appearance.php', 'Tema e colunas', []], ['menu.php', 'Menu do jogo', []], ['addins.php', 'Módulos', []]],
    'Registros' => [['gmlog.php', 'Administradores', []], ['errorlog.php', 'Login recusado', []]],
];
$__now = basename($_SERVER['SCRIPT_NAME']);
$__ban = $__now === 'members.php' && str_in($_GET, 'f') === 'banidos';
?><!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(PAGENAME) ?> - Painel</title>
<link rel="icon" href="../images/icone.svg" type="image/svg+xml">
<link rel="stylesheet" href="admin.css?v=<?= filemtime(__DIR__ . '/admin.css') ?>">
</head>
<body>
<header class="topo">
<button type="button" id="abrir-menu" aria-expanded="false" aria-controls="menu">Menu</button>
<a class="marca" href="index.php"><?= e($config_name) ?> <span>Painel</span></a>
<span class="quem"><?= e($player->username) ?></span><a href="../home.php">Voltar ao jogo</a><a href="../logout.php">Sair</a>
</header>
<div class="corpo">
<nav id="menu" aria-label="Painel">
<?php foreach ($__menu as $__g => $__links): ?>
<h2><?= $__g ?></h2><ul>
<?php foreach ($__links as $__l):
    $__on = $__ban ? $__l[0] === 'members.php?f=banidos' : ($__l[0] === $__now || in_array($__now, $__l[2], true)); ?>
<li><a href="<?= $__l[0] ?>"<?= $__on ? ' aria-current="page"' : '' ?>><?= $__l[1] ?></a></li>
<?php endforeach; ?></ul>
<?php endforeach; ?>
</nav>
<main>
<h1><?= e(PAGENAME) ?></h1>
<?php show_flash(); ?>
