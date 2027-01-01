<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy.
/** Jogadores: lista, busca e banidos. */
include './lib.php';
$ban = str_in($_GET, 'f') === 'banidos';
define('PAGENAME', $ban ? 'Jogadores banidos' : 'Jogadores');
need_rank(75);
$q = str_in($_GET, 'q');
$w = '1=1';
$val = [];
if ($ban) { $w .= ' and `ban`>=?'; $val[] = time(); }
if ($q !== '') { $w .= ' and (`username` like ? or `email` like ? or `ip`=? or `last_ip`=?)'; $s = '%' . addcslashes($q, '%_\\') . '%'; array_push($val, $s, $s, $q, $q); }
$limit = max(5, min(200, (int)$setting->members_default_limit));
$total = (int)$db->getone("select count(*) from `players` where $w", $val);
$pages = max(1, (int)ceil($total / $limit));
$page = max(1, min($pages, posint(str_in($_GET, 'p')) ?: 1));
$list = $db->execute("select * from `players` where $w order by `username` limit ?,?", array_merge($val, [($page - 1) * $limit, $limit]))->all();
include './header.php';
?>
<section class="caixa">
<form method="get" action="members.php" class="busca"><?php if ($ban) echo '<input type="hidden" name="f" value="banidos">'; ?>
<?= field('q', 'Buscar', $q, ['type' => 'search', 'help' => 'Nome, e-mail ou IP']) ?><button class="btn" style="margin-bottom:23px">Buscar</button></form>
<p><b><?= $total ?></b> <?= $ban ? 'banido(s)' : 'jogador(es)' ?></p>
<?php if (!$list) echo '<p class="vazio">Ninguém encontrado.</p>'; else { ?>
<div class="rolar"><table><thead><tr><th>Jogador</th><th class="num">Nível</th><th class="num">Ouro total</th><th>Último acesso</th><th>IP</th><th>Situação</th><th></th></tr></thead><tbody>
<?php foreach ($list as $m):
    $d = days_left((int)$m['ban']); ?>
<tr><td><b><?= e($m['username']) ?></b><?= $m['gm_rank'] > 20 ? ' <span class="tag">Admin ' . (int)$m['gm_rank'] . '</span>' : '' ?><br><small><?= e($m['email']) ?></small></td>
<td class="num"><?= (int)$m['level'] ?></td><td class="num"><?= number_format($m['gold'] + $m['bank'], 0, ',', '.') ?></td><td><?= when((int)$m['last_active']) ?></td><td><?= e($m['last_ip'] ?: $m['ip']) ?></td>
<td><?= $d ? '<span class="tag ruim">Banido, ' . $d . ' dia(s)</span>' : ($m['hp'] > 0 ? 'Ativo' : 'Sem vida') ?></td>
<td class="fim"><a class="btn claro mini" href="edit_member.php?id=<?= (int)$m['id'] ?>">Editar</a></td></tr>
<?php endforeach; ?></tbody></table></div>
<?= pager('members.php?' . ($ban ? 'f=banidos&' : '') . ($q !== '' ? 'q=' . rawurlencode($q) . '&' : ''), $page, $pages); } ?>
</section>
<?php include './footer.php';
