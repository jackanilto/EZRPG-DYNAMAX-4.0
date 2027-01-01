<?php
/**
 * Tarefas automáticas por URL: cron.php?vida=CHAVE, ?energia=CHAVE ou ?diario=CHAVE.
 * Os endereços prontos ficam em Painel > Regras do jogo > Tarefas automáticas.
 */
ini_set('display_errors', '0');
require __DIR__ . '/config.php';
require __DIR__ . '/lib/database.php';
require __DIR__ . '/lib/cron_tasks.php';
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

$task = '';
foreach (array_keys(CRON_TASKS) as $t) if (isset($_GET[$t])) { $task = $t; break; }
try {
    $db = new GameDB($config_server, $config_username, $config_password, $config_database);
    $key = (string)cron_setting($db, 'cron_key');
    $sent = $task !== '' && is_string($_GET[$task]) ? $_GET[$task] : '';
    if ($task === '' || $key === '' || !hash_equals($key, $sent)) {
        http_response_code(403);
        exit("Negado: tarefa ou chave inválida.\n");
    }
    $n = cron_run($db, $task);
    echo 'OK: ' . CRON_TASKS[$task]['nome'] . ". Jogadores atualizados: $n\n";
} catch (Throwable $e) {
    error_log('[RPG cron] ' . $e->getMessage());
    http_response_code(500);
    echo "Erro ao executar a tarefa. Veja o registro de erros do PHP.\n";
}
