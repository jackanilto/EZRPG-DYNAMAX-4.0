<?php $__css = 'templates/themes/Dynamax/style.css'; ?><!DOCTYPE html>
<html lang="<?= $config_language === 'en' ? 'en' : 'pt-br' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#0d1214">
<title><?= e(PAGENAME) ?> - <?= e($config_name) ?></title>
<link rel="icon" href="images/icone.svg" type="image/svg+xml">
<link rel="stylesheet" href="templates/game.css?v=<?= filemtime('templates/game.css') ?>">
<link rel="stylesheet" href="<?= $__css ?>?v=<?= filemtime($__css) ?>">
</head>
<body style="padding-bottom:0">
<header class="hud"><div class="hud-dentro"><a class="marca" href="index.php"><?= brand() ?></a>
<a class="btn claro" style="margin:0 0 0 auto" href="index.php">Entrar</a><a class="btn" style="margin:0" href="register.php">Criar conta</a></div></header>
<main class="publico">
