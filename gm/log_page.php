<?php
/** Página comum dos registros. Incluída por gmlog.php e errorlog.php. */
if (!isset($table)) exit;
need_rank(75);
$here = basename($_SERVER['SCRIPT_NAME']);
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (check_permissions($player, 85)) {
        $db->execute("delete from `$table` where `time`<?", [time() - 30 * 86400]);
        flash($db->affected_rows() . ' registro(s) apagado(s).');
    } else flash('Seu nível não permite apagar registros.', false);
    go($here);
}
$limit = 50;
$total = (int)$db->getone("select count(*) from `$table`");
$pages = max(1, (int)ceil($total / $limit));
$page = max(1, min($pages, posint(str_in($_GET, 'p')) ?: 1));
$list = $db->execute("select * from `$table` order by `id` desc limit ?,?", [($page - 1) * $limit, $limit])->all();
include './header.php';
echo '<section class="caixa"><p>' . $about . '</p>';
if (!$list) echo '<p class="vazio">Nada registrado.</p>';
else {
    echo '<div class="rolar"><table><thead><tr><th>Quando</th><th>O que aconteceu</th></tr></thead><tbody>';
    foreach ($list as $l) echo '<tr><td style="white-space:nowrap">' . when((int)$l['time']) . '</td><td>' . $l['msg'] . '</td></tr>';
    echo '</tbody></table></div>' . pager($here . '?', $page, $pages);
    echo '<div class="acoes"><form method="post" action="' . $here . '" data-confirmar="Apagar tudo o que tem mais de 30 dias?"><button class="btn perigo">Apagar com mais de 30 dias</button></form></div>';
}
echo '</section>';
include './footer.php';
