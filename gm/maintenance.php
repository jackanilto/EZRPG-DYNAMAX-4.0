<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy.
/** Apaga mensagens e registros antigos. */
include './lib.php';
define('PAGENAME', 'Limpeza');
need_rank(60);
$types = ['mail' => 'Mensagens entre jogadores', 'user_log' => 'Registros dos jogadores'];
$status = ['read' => 'Só as já lidas', 'unread' => 'Só as não lidas', 'all' => 'Todas'];
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $t = str_in($_POST, 'type');
    $s = str_in($_POST, 'status');
    $d = posint(str_in($_POST, 'days'));
    if (isset($types[$t], $status[$s]) && $d >= 1) {
        $db->execute("delete from `$t` where `time`<?" . ($s === 'all' ? '' : " and `status`='$s'"), [time() - $d * 86400]);
        $n = $db->affected_rows();
        gmlog(e($player->username) . " limpou $n de " . $types[$t], $db);
        flash("$n registro(s) apagado(s).");
    } else flash('Informe a partir de quantos dias apagar.', false);
    go('maintenance.php');
}
include './header.php';
echo '<p>O que for apagado aqui não volta.</p><div class="duas" style="grid-template-columns:repeat(auto-fit,minmax(280px,1fr))">';
foreach ($types as $t => $n) {
    echo '<section class="caixa"><h2>' . $n . '</h2><p>Total guardado: <b>' . (int)$db->getone("select count(*) from `$t`") . '</b></p><form method="post" action="maintenance.php" data-confirmar="Apagar de vez?"><input type="hidden" name="type" value="' . $t . '"><div class="campos">'
        . field('days', 'Mais antigas que (dias)', 30, ['id' => $t, 'type' => 'number', 'min' => 1, 'max' => 3650]) . field('status', 'Quais', 'read', ['id' => $t, 'type' => 'select', 'options' => $status]) . '</div><div class="acoes"><button class="btn perigo">Apagar</button></div></form></section>';
}
echo '</div>';
include './footer.php';
