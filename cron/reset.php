<?php
// Mesma tarefa de cron.php?diario=CHAVE, para quem agenda por comando:
// php /caminho/do/jogo/cron/reset.php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__ . '/../config.php';
require __DIR__ . '/../lib/database.php';
require __DIR__ . '/../lib/cron_tasks.php';
cron_run(new GameDB($config_server, $config_username, $config_password, $config_database), 'diario');
