<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy.
/** Ficha completa de um jogador. */
include './lib.php';
define('PAGENAME', 'Editar jogador');
need_rank(85);
$id = posint(str_in($_GET, 'id'));
$x = $db->row('select * from `players` where `id`=?', [$id]);
$me = $x && (int)$x['id'] === (int)$player->id;
$why = !$x ? 'Este jogador não existe.' : ($x['gm_rank'] > $player->gm_rank ? 'Este jogador tem nível de administrador maior que o seu.' : '');
if ($why) {
    flash($why, false);
    go('members.php');
}

// coluna => [rótulo, mín, máx, explicação]
$groups = [
    'Progresso' => [
        'level' => ['Nível', 1, 99999, ''], 'exp' => ['Experiência', 0, 999999999, ''], 'maxexp' => ['Experiência para o próximo nível', 1, 999999999, ''],
        'stat_points' => ['Pontos para distribuir', 0, 99999, ''], 'kills' => ['Vitórias', 0, 999999999, ''], 'deaths' => ['Derrotas', 0, 999999999, ''],
    ],
    'Vida, energia e atributos' => [
        'hp' => ['Vida atual', 0, 999999999, 'Zero significa derrotado.'], 'maxhp' => ['Vida máxima', 1, 999999999, ''],
        'energy' => ['Energia atual', 0, 99999, ''], 'maxenergy' => ['Energia máxima', 1, 99999, ''],
        'strength' => ['Força', 1, 999999, ''], 'vitality' => ['Vitalidade', 1, 999999, ''], 'agility' => ['Agilidade', 1, 999999, ''],
    ],
    'Ouro e buscas' => [
        'gold' => ['Ouro na mão', 0, 999999999, ''], 'bank' => ['Ouro no banco', 0, 999999999, ''], 'search' => ['Buscas restantes hoje', 0, 99999, ''],
    ],
];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $do = str_in($_POST, 'acao');
    $log = '';
    if ($do === 'salvar') {
        $set = ['rank' => mb_substr(str_in($_POST, 'rank'), 0, 60), 'sig' => mb_substr(str_in($_POST, 'sig'), 0, 200)];
        $set['interest'] = str_in($_POST, 'interest') === '1' ? 1 : 0;
        $set['forum_ban'] = min(3650, posint(str_in($_POST, 'forum_ban')));
        foreach ($groups as $g) foreach ($g as $k => $f) if (preg_match('/^\d{1,9}$/', str_in($_POST, $k))) $set[$k] = max($f[1], min($f[2], (int)str_in($_POST, $k)));
        if (!$me && isset($_POST['gm_rank'])) $set['gm_rank'] = max(1, min((int)$player->gm_rank, posint(str_in($_POST, 'gm_rank'))));
        $set['hp'] = min($set['hp'] ?? $x['hp'], $set['maxhp'] ?? $x['maxhp']);
        $set['energy'] = min($set['energy'] ?? $x['energy'], $set['maxenergy'] ?? $x['maxenergy']);
        $db->execute('update `players` set ' . implode(',', array_map(function ($k) { return "`$k`=?"; }, array_keys($set))) . ' where `id`=?', array_merge(array_values($set), [$id]));
        flash('Jogador salvo.');
        $log = 'editou';
    } elseif ($do === 'senha') {
        $p = isset($_POST['nova']) && is_string($_POST['nova']) ? $_POST['nova'] : '';
        if (strlen($p) < 8) flash('A nova senha precisa de pelo menos 8 caracteres.', false);
        else {
            $h = password_hash($p, PASSWORD_DEFAULT);
            $db->execute('update `players` set `password`=? where `id`=?', [$h, $id]);
            if ($me) login_player(['id' => $id, 'password' => $h]);
            flash('Senha trocada. O jogador foi desconectado e precisa entrar com a nova.');
            $log = 'trocou a senha de';
        }
    } elseif ($do === 'banir' && !$me) {
        $d = max(1, min(3650, posint(str_in($_POST, 'dias'))));
        $db->execute('update `players` set `ban`=? where `id`=?', [time() + $d * 86400, $id]);
        flash("Jogador banido por $d dia(s).");
        $log = "baniu por $d dia(s)";
    } elseif ($do === 'desbanir') {
        $db->execute('update `players` set `ban`=0 where `id`=?', [$id]);
        flash('Banimento retirado.');
        $log = 'desbaniu';
    } elseif ($do === 'apagar' && !$me) {
        $db->transaction(function ($db) use ($id) {
            foreach (['items', 'user_log', 'monster_battles', 'monster_memory', 'monster_wounds', 'player_buffs', 'player_mining', 'player_day', 'player_materials', 'player_quests', 'player_story', 'password_resets'] as $t) $db->execute("delete from `$t` where `player_id`=?", [$id]);
            $db->execute('delete from `mail` where `to`=?', [$id]);
            $db->execute("update `market` set `sold`='t' where `seller_id`=? and `sold`='f'", [$id]);
            $db->execute('delete from `players` where `id`=?', [$id]);
        });
        gmlog(e($player->username) . ' apagou ' . e($x['username']), $db);
        flash('Jogador ' . e($x['username']) . ' apagado.');
        go('members.php');
    }
    if ($log) gmlog(e($player->username) . ' ' . $log . ' ' . e($x['username']), $db);
    go('edit_member.php?id=' . $id);
}

$days = days_left((int)$x['ban']);
$url = 'edit_member.php?id=' . $id;
include './header.php';
?>
<p><a href="members.php">Voltar à lista</a></p>
<section class="caixa"><div class="perfil"><img src="../<?= avatar_url($x['avatar']) ?>" alt=""><div><h2><?= e($x['username']) ?> <?= $days ? '<span class="tag ruim">Banido, ' . $days . ' dia(s)</span>' : '' ?></h2><p>Nível <?= (int)$x['level'] ?>, <a href="../profile.php?id=<?= e(rawurlencode($x['username'])) ?>">ver perfil no jogo</a></p></div></div>
<div class="campos"><?= info('Código', (int)$x['id']) . info('E-mail', e($x['email'])) . info('Cadastrado em', when((int)$x['registered'])) . info('Último acesso', when((int)$x['last_active'])) . info('IP do cadastro', e($x['ip'])) . info('Último IP', e($x['last_ip'])) ?></div></section>

<form method="post" action="<?= $url ?>">
<?php foreach ($groups as $title => $g): ?>
<section class="caixa"><h2><?= $title ?></h2><div class="campos">
<?php foreach ($g as $k => $f) echo field($k, $f[0], $x[$k], ['type' => 'number', 'min' => $f[1], 'max' => $f[2]] + ($f[3] ? ['help' => $f[3]] : []));
if (isset($g['bank'])) echo field('interest', 'Juros de hoje', $x['interest'] ? '1' : '0', ['type' => 'select', 'options' => ['0' => 'Ainda não recolheu', '1' => 'Já recolheu']]); ?>
</div></section>
<?php endforeach; ?>
<section class="caixa"><h2>Conta</h2><div class="campos">
<?= field('rank', 'Título', $x['rank'], ['attr' => 'maxlength="60"']) ?>
<?= field('gm_rank', 'Nível de administrador', $x['gm_rank'], ['type' => 'number', 'min' => 1, 'max' => (int)$player->gm_rank, 'attr' => $me ? 'disabled' : '', 'help' => $me ? 'Você não pode mudar o seu próprio nível.' : '1 é jogador comum. Acima de 20 entra no painel, 75 vê jogadores, 85 edita, 90 muda tudo.']) ?>
<?= field('forum_ban', 'Suspensão do fórum (dias)', $x['forum_ban'], ['type' => 'number', 'min' => 0, 'max' => 3650, 'help' => 'Zero libera o acesso.']) ?>
<?= field('sig', 'Assinatura', $x['sig'], ['type' => 'textarea', 'wide' => true, 'attr' => 'maxlength="200"']) ?>
</div></section>
<div class="fixo"><button class="btn" name="acao" value="salvar">Salvar alterações</button></div>
</form>

<section class="caixa"><h2>Trocar a senha</h2><p>Para quando o jogador esqueceu a dele.</p>
<form method="post" action="<?= $url ?>" class="busca"><?= field('nova', 'Nova senha', '', ['type' => 'password', 'attr' => 'minlength="8" autocomplete="new-password" required']) ?><button class="btn claro" name="acao" value="senha">Trocar senha</button></form></section>
<?php if (!$me): ?>
<section class="caixa"><h2>Banir ou apagar</h2><p>Banido, o jogador não entra até o prazo acabar. Apagar remove a conta, os itens e as mensagens, sem volta.</p>
<?php if ($days): ?><form method="post" action="<?= $url ?>"><button class="btn claro" name="acao" value="desbanir">Retirar banimento</button></form>
<?php else: ?><form method="post" action="<?= $url ?>" class="busca"><?= field('dias', 'Banir por quantos dias', 7, ['type' => 'number', 'min' => 1, 'max' => 3650]) ?><button class="btn perigo" name="acao" value="banir">Banir</button></form><?php endif; ?>
<div class="acoes"><form method="post" action="<?= $url ?>" data-confirmar="Apagar <?= e($x['username']) ?> de vez? Não dá para desfazer."><input type="hidden" name="acao" value="apagar"><button class="btn perigo">Apagar jogador</button></form></div></section>
<?php endif; include './footer.php';
