<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy.
/**
 * Configuração padrão. NÃO coloque senhas aqui: este arquivo vai para o GitHub.
 * Os dados reais ficam em config.local.php, criado pelo install.php
 * e ignorado pelo Git (veja .gitignore).
 */
$config_server   = 'localhost';
$config_database = '';
$config_username = '';
$config_password = '';
$secret_key      = '';
$config_language = 'pt_br';
$config_name     = 'Reino de Arthan';

if (is_file(__DIR__ . '/config.local.php')) require __DIR__ . '/config.local.php';
if ($config_name === 'RPG DynaMax') $config_name = 'Reino de Arthan'; // nome usado até a 5.5

$version = '5.7.1';
