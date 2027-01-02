<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy.
/** Lista de monstros. */
require_once 'lib.php';
require_once 'lib/monster_ai.php';
require_once 'lib/wounds.php';
define('PAGENAME', $lang['page_monsters']);
$player = check_user($secret_key, $db);

$limit = 12;
$boss = story_monster_ok($db, (int)$player->id, ['story' => 1]) ? 1 : 0;
$total = (int)$db->getone('select count(*) from `monsters` where `story`<=?', [$boss]);
$pages = max(1, (int)ceil($total / $limit));
$page = max(1, min($pages, posint(str_in($_GET, 'p')) ?: 1));
$list = $db->execute('select m.*, k.`fights`, k.`wins` from `monsters` m left join `monster_memory` k on k.`monster_id`=m.`id` and k.`player_id`=? where m.`story`<=? order by m.`level`, m.`id` limit ?,?',
    [(int)$player->id, $boss, ($page - 1) * $limit, $limit])->all();

$hurt = wounds($db, (int)$player->id);
page_top();
if ($db->getone('select 1 from `monster_battles` where `player_id`=?', [(int)$player->id])) {
    echo '<div class="aviso erro">Você está no meio de uma luta. <a href="battlem.php"><b>Voltar para ela</b></a></div>';
}
echo '<p>As barras mostram a inteligência: quanto maior, melhor o monstro prevê seus golpes. <a href="help.php">Veja como lutar</a>.</p>';
echo pager('monster.php?', $page, $pages);
if (!$list) echo '<p>Ainda não há monstros cadastrados.</p>';
echo '<div class="monstros">';
foreach ($list as $m) {
    $d = $m['level'] - $player->level;
    $risk = $d <= -2 ? ['Fácil', 'facil'] : ($d <= 1 ? ['Justo', 'justo'] : ($d <= 4 ? ['Difícil', 'dificil'] : ['Mortal', 'mortal']));
    echo '<a class="monstro" href="battlem.php?m=' . (int)$m['id'] . '"><img loading="lazy" src="' . e(monster_img($m['image_path'])) . '" alt=""><span class="risco ' . $risk[1] . '">' . $risk[0] . '</span>'
        . '<b>' . e($m['username']) . '</b>' . (isset($hurt[(int)$m['id']]) ? '<div class="vida-ferida">' . bar($hurt[(int)$m['id']], $m['maxhp'], 'vida') . '<small class="ferido">Ferido, inteiro em ' . span(regen_left($hurt[(int)$m['id']], (int)$m['maxhp'], (int)$m['regen_min'])) . '</small></div>' : '') . '<small>Nível ' . (int)$m['level'] . '<br>' . dots($m['intelligence']) . '<br>' . e(MonsterAI::PERSONALITIES[$m['personality']]['label'] ?? 'Equilibrado')
        . ($m['fights'] ? '<br>Lutas com você: ' . (int)$m['fights'] : '') . '</small></a>';
}
echo '</div>';
page_bottom();
