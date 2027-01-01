<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy.
include './lib.php';
define('PAGENAME', 'Login recusado');
$table = 'log_errors';
$about = 'Tentativas com senha errada. Depois de 8 em 10 minutos, o IP fica bloqueado até o prazo passar.';
include './log_page.php';
