<?php
/** Caça e pesca. */
require_once 'lib.php';
require_once 'lib/scene.php';
$kind = str_in($_GET, 'tipo') === 'pesca' ? 'pesca' : 'caca';
define('PAGENAME', $kind === 'pesca' ? 'Pesca' : 'Caça');
$player = check_user($secret_key, $db);
$id = (int)$player->id;
$url = 'hunt.php' . ($kind === 'pesca' ? '?tipo=pesca' : '');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $area = str_in($_POST, 'area');
    $way = str_in($_POST, 'modo');
    $r = $db->transaction(function ($db) use ($id, $kind, $area, $way) {
        $p = $db->row('select * from `players` where `id`=? for update', [$id]);
        $d = today($db, $id);
        if (!isset(AREAS[$area], WAYS[$way]) || AREAS[$area]['tipo'] !== $kind) return 'Escolha um lugar da lista.';
        if ($m = busy($db, $id)) return $m;
        if ($db->getone('select 1 from `monster_battles` where `player_id`=?', [$id])) return 'Termine antes a sua luta contra o monstro.';
        if ($p['level'] < AREAS[$area]['nivel']) return 'Esse lugar pede nível ' . AREAS[$area]['nivel'] . '.';
        if ($d[$kind] >= TRIES_DAY) return 'Você já saiu ' . TRIES_DAY . ' vezes hoje. Volte amanhã.';
        if ($p['hp'] * 10 <= $p['maxhp']) return 'Você está ferido demais para sair. Passe no <a href="hospital.php">hospital</a>.';
        $d[$kind]++;
        save_today($db, $d);
        if (mt_rand(1, 100) <= catch_chance(buffed($db, $p), $kind, $way)) {
            $n = mt_rand(1, 100);
            $rare = 1;
            foreach (WAYS[$way]['raro'] as $k => $c) { if ($n <= $c) { $rare = $k; break; } $n -= $c; }
            // Sem animal dessa raridade no lugar, vale o mais próximo abaixo dela.
            $b = $db->row("select *, `id` as `bid` from `blueprint_items` where `type`='goods' and `effect`=? order by `effectiveness`<=? desc, abs(`effectiveness`-?), rand() limit 1", [$area, $rare, $rare]);
            if ($b) {
                $db->autoexecute('items', ['player_id' => $id, 'item_id' => (int)$b['id']]);
                track($db, $id, $kind === 'pesca' ? 'pescar' : 'cacar');
                return ['img' => item_img($b), 'msg' => 'Você conseguiu: <b>' . e($b['name']) . '</b>, ' . RARITY[max(1, min(3, (int)$b['effectiveness']))] . '. Hoje a feira paga <b>' . fair_price($b) . '</b>.', 'area' => $area];
            }
        }
        if ($way === 'arriscar') {
            $v = min((int)$p['hp'] - 1, max(1, (int)round($p['maxhp'] * RISK_WOUND / 100)));
            $db->execute('update `players` set `hp`=greatest(1,`hp`-?) where `id`=?', [$v, $id]);
            return ['msg' => ($kind === 'pesca' ? 'A linha puxou você contra as pedras.' : 'O animal reagiu e escapou.') . " Você perdeu <b>$v</b> de vida.", 'area' => $area];
        }
        return ['msg' => $kind === 'pesca' ? 'O peixe levou a isca e foi embora.' : 'O animal percebeu você e fugiu.', 'area' => $area];
    });
    if (is_string($r)) flash($r, false);
    else $_SESSION['caught'] = $r;
    go($url);
}

$r = $_SESSION['caught'] ?? null;
unset($_SESSION['caught']);
$d = today($db, $id);
$left = max(0, TRIES_DAY - $d[$kind]);
$work = busy($db, $id);
$p = buffed($db, (array)$player);
$all = [];
foreach ($db->execute("select *, `id` as `bid` from `blueprint_items` where `type`='goods' order by `effectiveness`,`price`")->all() as $x) $all[$x['effect']][] = $x;
page_top();
$place = $r['area'] ?? ($kind === 'pesca' ? 'lago' : 'campo');
echo scene(equipped($db, $id), $kind === 'pesca' ? 'pesca' : ($r ? 'anda' : 'parado'), $place, $r && $kind === 'caca' ? 2000 : 0);
?>
<div class="abas"><a class="btn<?= $kind === 'caca' ? '' : ' claro' ?>" href="hunt.php"><?= icon('hunt') ?>Caça</a><a class="btn<?= $kind === 'pesca' ? '' : ' claro' ?>" href="hunt.php?tipo=pesca"><?= icon('fish') ?>Pesca</a><a class="btn claro" href="fair.php"><?= icon('fair') ?>Vender na feira</a></div>
<section class="painel"><p class="suave">Saídas restantes hoje: <b><?= $left ?></b> de <?= TRIES_DAY ?></p>
<div class="achado<?= $r ? ' surge' : '' ?>" role="status"><?= isset($r['img']) ? '<img src="' . $r['img'] . '" alt="">' : icon($kind === 'pesca' ? 'fish' : 'hunt') ?><span><?= $work ?: ($r['msg'] ?? ($left ? ($kind === 'pesca' ? 'Onde você vai jogar a linha?' : 'Onde você vai caçar?') : 'Você já saiu tudo o que podia hoje. Volte amanhã.')) ?></span></div>
<ul class="modos"><?php foreach (WAYS as $k => $w) echo '<li><b>' . $w['nome'] . ':</b> ' . catch_chance($p, $kind, $k) . '% de chance. ' . ($k === 'calma' ? 'Quase sempre traz algo comum.' : 'Traz mais raros, mas se falhar você perde ' . RISK_WOUND . '% da vida.') . '</li>'; ?></ul>
<p class="suave"><?= $kind === 'pesca' ? 'Vitalidade' : 'Agilidade' ?> aumenta a chance em até 15%.</p></section>
<div class="regioes">
<?php foreach (AREAS as $k => $a): if ($a['tipo'] !== $kind) continue; $open = $player->level >= $a['nivel']; ?>
<section class="painel regiao <?= $k ?>"><h2><?= $a['nome'] ?></h2><ul><?php foreach ($all[$k] ?? [] as $x) echo '<li><span class="quadro t' . item_tier($x) . '"><img src="' . item_img($x) . '" alt=""></span><span>' . e($x['name']) . '<small class="ouro">' . icon('coin') . ' ' . fair_price($x) . '</small></span></li>'; ?></ul>
<?php if ($open): ?><form method="post" action="<?= $url ?>"><input type="hidden" name="area" value="<?= $k ?>"><?php foreach (WAYS as $m => $w) echo '<button class="btn cheio' . ($m === 'calma' ? '' : ' claro') . '" name="modo" value="' . $m . '"' . ($left && !$work ? '' : ' disabled') . '>' . $w['nome'] . '</button>'; ?></form>
<?php else: ?><p class="suave">Abre no nível <?= $a['nivel'] ?>.</p><?php endif; ?></section>
<?php endforeach; ?></div>
<?php page_bottom();
