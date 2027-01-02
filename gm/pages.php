<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy.
/** Regras do jogo e tarefas automáticas, numa página só. */
include './lib.php';
require_once __DIR__ . '/../lib/cron_tasks.php';
define('PAGENAME', 'Regras do jogo');
need_rank(85);

$yes = ['no' => 'Não', 'yes' => 'Sim'];
// nome => [rótulo, tipo, opções ou [mín, máx], explicação]
$rules = [
    'Acesso' => ['acesso', [
        'general_close_game' => ['Fechar o jogo para manutenção', 'select', $yes, 'Só administradores conseguem entrar. Quem está jogando é desconectado.'],
        'register_status' => ['Cadastro de novos jogadores', 'select', ['open' => 'Aberto', 'closed' => 'Fechado'], ''],
        'register_ip_day' => ['Contas novas por conexão, por dia', 'number', [1, 999], 'Segura robôs. Celulares da mesma operadora podem dividir a conexão, então não deixe baixo demais.'],
        'index_log_ip' => ['Registrar jogadores com o mesmo IP', 'select', $yes, 'Anota em Registros quando duas contas usam a mesma conexão.'],
        'members_default_limit' => ['Jogadores por página', 'number', [5, 200], 'Vale para a lista do jogo e a do painel.'],
    ]],
    'Batalha' => ['batalha', [
        'battle_min_level' => ['Diferença máxima de nível na arena', 'number', [0, 999], 'Quantos níveis abaixo do atacante o outro jogador pode estar.'],
        'battle_round_limit' => ['Máximo de turnos por luta', 'number', [1, 200], 'Passando disso, a luta termina empatada.'],
        'hospital_rate' => ['Preço de 1 ponto de vida no hospital', 'number', [0, 9999], 'Em ouro. Zero deixa a cura de graça.'],
    ]],
    'Banco' => ['banco', [
        'bank_interest_rate' => ['Juros por dia (%)', 'number', [0, 100], 'O jogador recolhe uma vez a cada virada do dia.'],
        'bank_limit_type' => ['Tipo de limite', 'select', ['variable' => 'Cresce com o nível', 'fixed' => 'Igual para todos', 'unlimited' => 'Sem limite'], ''],
        'bank_limit' => ['Limite de ouro no banco', 'number', [0, 999999999], 'Se o limite cresce com o nível, este valor é multiplicado pelo nível do jogador.'],
    ]],
];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $do = str_in($_POST, 'acao');
    if ($do === 'regras') {
        foreach ($rules as $g) foreach ($g[1] as $k => $r) {
            if (!isset($_POST[$k])) continue;
            $v = str_in($_POST, $k);
            if ($r[1] === 'select') { if (!isset($r[2][$v])) continue; }
            elseif (!preg_match('/^\d{1,9}$/', $v)) continue;
            else $v = max($r[2][0], min($r[2][1], (int)$v));
            cron_setting($db, $k, $v);
        }
        gmlog(e($player->username) . ' alterou as regras do jogo', $db);
        flash('Regras salvas.');
        go('pages.php');
    }
    if ($do === 'rodar' && isset(CRON_TASKS[str_in($_POST, 'tarefa')])) {
        $t = str_in($_POST, 'tarefa');
        $n = cron_run($db, $t);
        gmlog(e($player->username) . ' executou a tarefa ' . CRON_TASKS[$t]['nome'], $db);
        flash('<b>' . CRON_TASKS[$t]['nome'] . '</b> executada. Jogadores atualizados: ' . $n . '.');
    } elseif ($do === 'porcentagem') {
        $p = max(1, min(100, posint(str_in($_POST, 'cron_hp_percent')) ?: 10));
        cron_setting($db, 'cron_hp_percent', $p);
        flash("Cada execução passa a devolver $p% da vida.");
    } elseif ($do === 'chave') {
        cron_key($db, true);
        flash('Chave trocada. Os endereços antigos pararam de funcionar: atualize os agendamentos.');
    }
    go('pages.php#cron');
}

$key = cron_key($db);
$base = game_url() . '/cron.php?';
$win = PHP_OS_FAMILY === 'Windows';
$pct = (int)(cron_setting($db, 'cron_hp_percent') ?: 10);
/** Caixa de texto com botão Copiar. */
$copy = function ($id, $label, $text) {
    return '<label for="' . $id . '">' . $label . '</label><div class="copiar"><input type="text" readonly id="' . $id . '" value="' . e($text) . '"><button type="button" class="btn claro" data-copiar="' . $id . '">Copiar</button></div>';
};
include './header.php';
?>
<form method="post" action="pages.php">
<?php foreach ($rules as $title => $g): ?>
<section class="caixa" id="<?= $g[0] ?>"><h2><?= $title ?></h2><div class="campos">
<?php foreach ($g[1] as $k => $r) {
    $o = ['type' => $r[1]];
    if ($r[3] !== '') $o['help'] = $r[3];
    if ($r[1] === 'select') $o['options'] = $r[2]; else { $o['min'] = $r[2][0]; $o['max'] = $r[2][1]; }
    echo field($k, $r[0], $setting->$k ?? '', $o);
} ?></div></section>
<?php endforeach; ?>
<div class="fixo"><button class="btn" name="acao" value="regras">Salvar regras</button></div>
</form>

<section class="caixa" id="cron"><h2>Tarefas automáticas</h2>
<p>Abrir o endereço executa a tarefa. Para rodar sozinha, copie o comando de agendamento do seu sistema. Endereço detectado: <b><?= e(game_url()) ?></b></p>
<?php foreach (CRON_TASKS as $t => $c):
    $url = $base . $t . '=' . $key;
    $last = (int)cron_setting($db, 'cron_last_' . $t);
    $w = $copy("win_$t", 'Windows (Prompt de Comando)', 'schtasks /create /f /tn "RPG ' . $t . '" ' . $c['win'] . ' /tr "curl -fsS ' . $url . '"');
    $l = $copy("lin_$t", 'Linux ou cPanel (Cron Jobs)', $c['cron'] . ' curl -fsS "' . str_replace('%', '\%', $url) . '" >/dev/null 2>&1'); ?>
<div class="tarefa"><h3><?= $c['nome'] ?></h3>
<p><?= $c['faz'] ?> Sugestão: <?= $c['quando'] ?>.<br>Última execução: <b><?= when($last) ?></b></p>
<?php if ($t === 'vida'): ?><form method="post" action="pages.php" class="busca"><?= field('cron_hp_percent', 'Vida devolvida por execução (%)', $pct, ['type' => 'number', 'min' => 1, 'max' => 100]) ?><button class="btn claro" name="acao" value="porcentagem">Salvar</button></form><?php endif; ?>
<?= $copy("url_$t", 'Endereço', $url) ?>
<?= $win ? $w . $l : $l . $w ?>
<form method="post" action="pages.php"><input type="hidden" name="tarefa" value="<?= $t ?>"><button class="btn" name="acao" value="rodar">Executar agora</button></form>
</div>
<?php endforeach; ?>
<div class="tarefa"><h3>Chave de segurança</h3><p>Quem tem o endereço consegue executar a tarefa, então não divulgue. Se ele vazar, troque a chave.</p>
<form method="post" action="pages.php" data-confirmar="Trocar a chave? Você vai precisar refazer os agendamentos."><button class="btn claro" name="acao" value="chave">Trocar chave</button></form></div>
</section>
<?php include './footer.php';
