<?php
/** Mina: trabalho por horas em troca de ouro. */
require_once 'lib.php';
require_once 'lib/scene.php';
define('PAGENAME', 'Mina');
$player = check_user($secret_key, $db);
$id = (int)$player->id;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $do = str_in($_POST, 'acao');
    $mine = posint(str_in($_POST, 'mina'));
    $h = posint(str_in($_POST, 'horas'));
    [$ok, $msg] = $db->transaction(function ($db) use ($id, $do, $mine, $h) {
        $p = $db->row('select * from `players` where `id`=? for update', [$id]);
        $s = shift($db, $id);
        $d = today($db, $id);
        if ($do === 'comecar') {
            if ($s) return [false, $s['end'] > time() ? 'Você já está trabalhando.' : 'Receba o pagamento do último turno antes de começar outro.'];
            $m = $db->row('select * from `mines` where `id`=?', [$mine]);
            if (!$m) return [false, 'Essa mina não existe.'];
            if ($p['level'] < $m['level']) return [false, 'Essa mina aceita só quem tem nível ' . (int)$m['level'] . ' ou mais.'];
            if ($h < 1 || $h > SHIFT) return [false, 'Escolha de 1 a ' . SHIFT . ' horas.'];
            if ($d['mine_hours'] + $h > SHIFT) return [false, 'Você só pode trabalhar mais ' . (SHIFT - $d['mine_hours']) . ' hora(s) hoje.'];
            if ($db->getone('select 1 from `monster_battles` where `player_id`=?', [$id])) return [false, 'Termine antes a sua luta contra o monstro.'];
            $d['mine_hours'] += $h;
            save_today($db, $d);
            $db->autoexecute('player_mining', ['player_id' => $id, 'mine_id' => (int)$m['id'], 'pay' => (int)$m['pay'], 'ore' => $m['ore'], 'hours' => $h, 'started' => time()]);
            return [true, "Turno de $h hora(s) começado. Pode fechar o jogo: o tempo continua contando."];
        }
        if ($do !== 'sair' && $do !== 'receber') return [false, 'Ação desconhecida.'];
        if (!$s) return [false, 'Você não está trabalhando.'];
        $done = min((int)$s['hours'], intdiv(time() - $s['started'], 3600));
        if ($do === 'receber' && $done < $s['hours']) return [false, 'O turno ainda não acabou.'];
        $db->execute('delete from `player_mining` where `player_id`=?', [$id]);
        if ($done < $s['hours'] && date('Y-m-d', $s['started']) === $d['day']) { // horas não trabalhadas voltam para o dia
            $d['mine_hours'] = max(0, $d['mine_hours'] - ($s['hours'] - $done));
            save_today($db, $d);
        }
        track($db, $id, 'mina', $done);
        $v = mine_pay((int)$s['pay'], $done);
        $db->execute('update `players` set `gold`=`gold`+? where `id`=?', [$v, $id]);
        $ores = mine_ores((string)$s['ore'], $done);
        foreach ($ores as $k => $n) give_material($db, $id, $k, $n);
        $v = number_format($v, 0, ',', '.');
        return [true, $done ? "Você trabalhou <b>$done</b> hora(s) e recebeu <b>$v</b> de ouro" . ($ores ? ', mais ' . materials_text($ores) : '') . '.' : 'Você saiu antes de completar uma hora e não recebeu nada.'];
    });
    flash($msg, $ok);
    go('mine.php');
}

$s = shift($db, $id);
$d = today($db, $id);
$free = max(0, SHIFT - $d['mine_hours']);
$gold = function ($v) { return number_format($v, 0, ',', '.'); };
page_top();
echo scene(equipped($db, $id), $s && $s['end'] > time() ? 'minera' : 'parado', 'mina');
if ($s):
    $left = $s['end'] - time();
    $done = min((int)$s['hours'], intdiv(time() - $s['started'], 3600));
    $pct = max(0, min(100, round(100 * (time() - $s['started']) / ($s['hours'] * 3600)))); ?>
<section class="painel turno"><h2><?= e($s['name'] ?? 'Mina') ?></h2>
<?php if ($left > 0): ?>
<p>Turno de <?= (int)$s['hours'] ?> hora(s). Faltam <b class="contagem" data-resta="<?= $left ?>" data-recarrega="1"><?= clock($left) ?></b>.</p>
<div class="barra exp" role="img" aria-label="<?= $pct ?>% do turno"><i style="width:<?= $pct ?>%"></i><span><?= $pct ?>%</span></div>
<p>No fim você recebe <b class="ouro"><?= icon('coin') . ' ' . $gold(mine_pay((int)$s['pay'], (int)$s['hours'])) ?></b>. Enquanto trabalha, não dá para lutar, explorar, caçar nem pescar.</p>
<form method="post" action="mine.php"><button class="btn claro" name="acao" value="sair">Sair agora e receber <?= $gold(mine_pay((int)$s['pay'], $done)) ?></button></form>
<p class="suave">Saindo antes, valem só as horas completas, com o valor do turno menor.</p>
<?php else: ?>
<p>O turno de <?= (int)$s['hours'] ?> hora(s) acabou.</p>
<form method="post" action="mine.php"><button class="btn" name="acao" value="receber">Receber <?= $gold(mine_pay((int)$s['pay'], (int)$s['hours'])) ?> de ouro</button></form>
<?php endif; ?></section>
<?php else:
    $mines = $db->execute('select * from `mines` order by `level`,`id`')->all();
    $open = array_filter($mines, function ($m) use ($player) { return $m['level'] <= $player->level; });
    $best = $open ? (int)end($open)['id'] : 0; ?>
<p>O turno completo é de <?= SHIFT ?> horas e paga o dia inteiro. Dá para trabalhar menos, mas cada hora vale menos. O tempo corre mesmo com o jogo fechado.</p>
<?php if ($free < 1): ?><section class="painel"><p>Você já trabalhou as <?= SHIFT ?> horas de hoje. Volte amanhã.</p><p><a class="btn" href="city.php">Voltar à cidade</a></p></section>
<?php elseif (!$open): ?><section class="painel"><p>Nenhuma mina aceita o seu nível ainda.</p></section>
<?php else: ?><form method="post" action="mine.php" class="painel mina"><input type="hidden" name="acao" value="comecar">
<fieldset><legend>Mina</legend><?php foreach ($mines as $m): $ok = $m['level'] <= $player->level; ?>
<label<?= $ok ? '' : ' class="fechada"' ?>><input type="radio" name="mina" value="<?= (int)$m['id'] ?>" data-dia="<?= (int)$m['pay'] ?>"<?= $ok ? ((int)$m['id'] === $best ? ' checked' : '') : ' disabled' ?>><span><b><?= e($m['name']) ?></b><?= $ok ? $gold($m['pay']) . ' pelo turno completo<br>' . materials_text(mine_ores($m['ore'], SHIFT)) : 'Nível ' . (int)$m['level'] . ' ou mais' ?></span></label>
<?php endforeach; ?></fieldset>
<fieldset><legend>Horas de trabalho</legend><div class="horas"><?php $pay = (int)$open[array_key_last($open)]['pay'];
for ($i = 1; $i <= SHIFT; $i++): ?><label><input type="radio" name="horas" value="<?= $i ?>"<?= $i === $free ? ' checked' : '' ?><?= $i > $free ? ' disabled' : '' ?>><span><b><?= $i ?> h</b><i data-parte="<?= mine_pay(1000000, $i) / 1000000 ?>"><?= $gold(mine_pay($pay, $i)) ?></i></span></label><?php endfor; ?></div>
<?php if ($free < SHIFT) echo '<p class="suave">Restam ' . $free . ' hora(s) de trabalho hoje.</p>'; ?></fieldset>
<button class="btn">Começar a trabalhar</button></form>
<?php endif;
endif;
page_bottom();
