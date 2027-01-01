<?php
/**
 * Tarefas automáticas. Usadas por cron.php (URL), cron/*.php (comando)
 * e pelo botão "Executar agora" do painel.
 */
const CRON_TASKS = [
    'vida' => [
        'nome' => 'Recuperar vida aos poucos',
        'faz' => 'Devolve uma parte da vida a todos, inclusive a quem foi derrotado. Quem está lutando contra um monstro fica de fora.',
        'quando' => 'a cada 10 minutos', 'cron' => '*/10 * * * *', 'win' => '/sc minute /mo 10',
    ],
    'energia' => [
        'nome' => 'Devolver energia',
        'faz' => 'Devolve 1 ponto de energia a cada jogador.',
        'quando' => 'a cada 10 minutos', 'cron' => '*/10 * * * *', 'win' => '/sc minute /mo 10',
    ],
    'diario' => [
        'nome' => 'Virada do dia',
        'faz' => 'Enche vida e energia, libera os juros do banco e renova as 100 buscas e desconta um dia das suspensões do fórum.',
        'quando' => 'uma vez por dia, à meia-noite', 'cron' => '0 0 * * *', 'win' => '/sc daily /st 00:00',
    ],
];

function cron_setting($db, $name, $value = null)
{
    if ($value === null) return $db->getone('select `value` from `settings` where `name`=?', [$name]);
    $db->execute('insert into `settings` (`name`,`value`) values (?,?) on duplicate key update `value`=?', [$name, (string)$value, (string)$value]);
    return $value;
}

/** Chave secreta da URL. É criada na primeira vez que o painel é aberto. */
function cron_key($db, $renew = false)
{
    $k = $renew ? '' : (string)cron_setting($db, 'cron_key');
    return $k !== '' ? $k : cron_setting($db, 'cron_key', bin2hex(random_bytes(16)));
}

/** Executa uma tarefa e devolve quantos jogadores mudaram. */
function cron_run($db, $task)
{
    if ($task === 'vida') {
        $pct = max(1, min(100, (int)(cron_setting($db, 'cron_hp_percent') ?: 10)));
        $db->execute('update `players` set `hp`=least(`maxhp`, `hp`+ceil(`maxhp`*?/100)) where `hp`<`maxhp`
            and `id` not in (select `player_id` from `monster_battles` where `started`>?)', [$pct, time() - 3600]);
    } elseif ($task === 'energia') {
        $db->execute('update `players` set `energy`=`energy`+1 where `energy`<`maxenergy`');
    } elseif ($task === 'diario') {
        $db->execute('update `players` set `energy`=`maxenergy`, `hp`=`maxhp`, `interest`=0, `search`=100, `forum_ban`=greatest(0, `forum_ban`-1)');
    } else {
        throw new InvalidArgumentException('Tarefa desconhecida.');
    }
    $n = $db->affected_rows();
    cron_setting($db, 'cron_last_' . $task, time());
    return $n;
}
