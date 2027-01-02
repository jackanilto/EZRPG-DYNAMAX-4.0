<?php
/** A cidade: reúne os lugares do jogo. */
require_once 'lib.php';
require_once 'lib/scene.php';
define('PAGENAME', e($setting->city_name ?? 'Vila da Brasa'));
$player = check_user($secret_key, $db);
$id = (int)$player->id;
$s = shift($db, $id);
$d = today($db, $id);
$goods = (int)$db->getone("select count(*) from `items` i join `blueprint_items` b on b.`id`=i.`item_id` where i.`player_id`=? and b.`type`='goods'", [$id]);
$left = function ($k) use ($d) { return max(0, TRIES_DAY - $d[$k]); };
$places = [
    'Trabalho' => [
        ['quest', 'quests.php', 'Missões', count(array_filter(daily_quests($db, $id), function ($q) { return !$q['claimed']; })) . ' em aberto hoje'],
        ['mine', 'mine.php', 'Mina', $s ? ($s['end'] > time() ? 'Você está no turno' : 'Seu pagamento está pronto') : 'Trabalhe de 1 a ' . SHIFT . ' horas por ouro'],
        ['forge', 'forge.php', 'Forja', 'Crie e melhore o seu equipamento'],
        ['hunt', 'hunt.php', 'Caça', $left('caca') . ' saídas restantes hoje'],
        ['fish', 'hunt.php?tipo=pesca', 'Pesca', $left('pesca') . ' saídas restantes hoje'],
        ['fair', 'fair.php', 'Feira de caça e pesca', $goods ? "Você tem $goods para vender" : 'Venda o que caçar e pescar'],
    ],
    'Comércio e serviços' => [
        ['shop', 'shop.php', 'Loja', 'Armas, armaduras e poções'], ['market', 'market.php', 'Mercado', 'Compre de outros jogadores'],
        ['bank', 'bank.php', 'Banco', number_format($player->bank, 0, ',', '.') . ' de ouro guardado'],
        ['hospital', 'hospital.php', 'Hospital', $player->hp < $player->maxhp ? 'Você está ferido' : 'Você está bem'],
    ],
    'Aventura' => [
        ['arena', 'battle.php', 'Arena', 'Desafie outros jogadores'], ['monster', 'monster.php', 'Monstros', 'Lutas fora dos muros'],
        ['explore', 'search.php', 'Explorar', (int)$player->search . ' buscas restantes hoje'], ['forum', 'forum.php', 'Taverna', 'Converse no fórum'],
    ],
];
page_top();
echo '<div class="cidade">';
// O personagem passeia pela rua, com o equipamento que estiver usando.
echo str_replace('</svg>', '<g class="passeio"><g class="vira"><g transform="scale(.36)">' . hero(equipped($db, $id), 'anda') . '</g></g></g></svg>', file_get_contents(__DIR__ . '/images/city/cidade.svg'));
echo '</div>';
foreach ($places as $t => $list) {
    echo '<h2>' . $t . '</h2><ul class="lugares">';
    foreach ($list as $p) echo '<li><a href="' . $p[1] . '">' . icon($p[0]) . '<span><b>' . $p[2] . '</b>' . $p[3] . '</span></a></li>';
    echo '</ul>';
}
page_bottom();
