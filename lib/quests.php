<?php
/**
 * Missões do dia e história de Arthan.
 *
 * As páginas do jogo avisam o que aconteceu com track(); daqui sai o progresso.
 * As missões do dia nascem na primeira visita, de acordo com o nível do jogador.
 */

// Cada capítulo pede um acontecimento (evento + meta) ou um estado (nivel, arma).
const STORY = [
    1 => ['As cinzas da vila', 'forja', 'parado', 'Há muitos anos, Arthan acendeu a Brasa no alto da vila. Enquanto ela ardia, as feras ficavam longe. Um dia ele partiu para o norte e não voltou, e agora a chama está morrendo. O ferreiro olha para você: "Se vai ajudar, não vá de mãos vazias."',
        'arma', 1, 'Compre ou crie uma arma e equipe no inventário', 'shop.php', ['ouro' => 60, 'exp' => 5]],
    2 => ['Uivos no portão', 'floresta', 'anda', 'Com a Brasa fraca, as criaturas já rondam o portão. Os guardas são poucos e estão cansados. Alguém precisa mostrar a elas que a vila ainda tem quem lute.',
        'vencer', 1, 'Vença um monstro', 'monster.php', ['ouro' => 80, 'exp' => 15, 'essencia' => 1]],
    3 => ['O caderno de Arthan', 'campo', 'anda', 'Na casa vazia de Arthan há um caderno chamuscado. Na primeira página está escrito: "As feras não são burras. Elas aprendem. Cresça mais depressa do que elas."',
        'nivel', 3, 'Chegue ao nível 3', 'monster.php', ['ouro' => 120, 'exp' => 10]],
    4 => ['Pão para o inverno', 'campo', 'anda', 'Sem caravanas, o celeiro está quase vazio. A dona da feira não pede heróis, pede comida. Campo ou lago, tanto faz, desde que você volte com alguma coisa.',
        'coleta', 3, 'Consiga 3 caças ou peixes', 'hunt.php', ['ouro' => 120, 'exp' => 20]],
    5 => ['Dia de feira', 'lago', 'parado', 'A feira abre de novo, pela primeira vez em semanas. Vender também é defender a vila: gente que come e conversa não foge de noite.',
        'vender', 3, 'Venda 3 produtos na feira', 'fair.php', ['ouro' => 150, 'exp' => 20]],
    6 => ['Debaixo da montanha', 'mina', 'minera', 'O caderno fala de um carvão que não faz fumaça, tirado por Arthan com as próprias mãos. Os mineiros garantem que ainda existe, mais fundo. É serviço de horas, não de minutos.',
        'mina', 2, 'Trabalhe 2 horas na mina', 'mine.php', ['ouro' => 200, 'exp' => 25, 'ferro' => 6]],
    7 => ['Ferro quente', 'forja', 'forja', 'O ferreiro joga o carvão novo no fogo, e a chama fica branca. "Foi assim que ele fez a espada dele", diz em voz baixa. "Traga a sua."',
        'melhorar', 1, 'Tente melhorar uma peça na forja', 'forge.php', ['ouro' => 250, 'exp' => 30, 'essencia' => 3]],
    8 => ['Elas se lembram', 'floresta', 'anda', 'As feras voltaram em bando e lutam como se já conhecessem você. Conhecem mesmo. Na última página do caderno, uma frase: "Alguém no norte ensina cada uma delas."',
        'vencer', 5, 'Vença 5 monstros', 'monster.php', ['ouro' => 400, 'exp' => 60, 'prata' => 4]],
    9 => ['A estrada do norte', 'montanha', 'anda', 'O caminho sobe entre pedras queimadas. Quem volta de lá conta a mesma história: um rei de armadura negra, sentado em um trono de cinzas, com uma coroa que todos na vila conhecem.',
        'nivel', 10, 'Chegue ao nível 10', 'monster.php', ['ouro' => 700, 'exp' => 80, 'prata' => 8]],
    10 => ['O Rei das Cinzas', 'montanha', 'parado', 'A coroa é a de Arthan. Ele levou a Brasa dentro do peito para proteger a vila, e ela o queimou por dentro até sobrar só a raiva. Não há como salvar o homem. Ainda dá para libertar o rei.',
        'chefe', 1, 'Vença o Rei das Cinzas', 'monster.php', ['ouro' => 2000, 'exp' => 200, 'cristal' => 3]],
];
const STORY_TITLE = 'Herói de Arthan';
const STORY_END = 'A armadura cai vazia e, dentro dela, a Brasa ainda acesa. Você a leva de volta para a vila. Naquela noite, pela primeira vez em anos, ninguém ouve uivos. Na porta da casa de Arthan alguém deixou uma vela, e ao lado dela, o seu nome.';

/** Missões possíveis em cada um dos três lugares do quadro. */
function quest_pool(int $slot, int $level): array
{
    return [
        ['alvo', 'vencer'],
        ['cacar', 'pescar', 'mina', 'explorar'],
        $level >= 3 ? ['melhorar', 'vender', 'desmanchar', 'pocao'] : ['vender', 'pocao'],
    ][$slot];
}

const QUEST_GOAL = ['alvo' => 2, 'vencer' => 3, 'cacar' => 4, 'pescar' => 4, 'mina' => 4, 'explorar' => 25, 'melhorar' => 1, 'vender' => 5, 'desmanchar' => 3, 'pocao' => 1];

/** [o que fazer, aonde ir, ícone] */
function quest_text(array $q, string $target = ''): array
{
    $n = (int)$q['goal'];
    return [
        'alvo' => ["Vença $n vezes: " . $target, 'battlem.php?m=' . (int)$q['target'], 'monster'],
        'vencer' => ["Vença $n monstros", 'monster.php', 'monster'],
        'cacar' => ["Consiga $n caças", 'hunt.php', 'hunt'],
        'pescar' => ["Consiga $n peixes", 'hunt.php?tipo=pesca', 'fish'],
        'mina' => ["Trabalhe $n horas na mina", 'mine.php', 'mine'],
        'explorar' => ["Explore $n vezes", 'search.php', 'explore'],
        'melhorar' => ['Tente melhorar uma peça na forja', 'forge.php', 'forge'],
        'vender' => ["Venda $n produtos na feira", 'fair.php', 'fair'],
        'desmanchar' => ["Desmanche $n caças ou peixes", 'forge.php?aba=materiais', 'forge'],
        'pocao' => ['Use uma poção', 'inventory.php', 'heart'],
    ][$q['event']] ?? ['Missão', 'city.php', 'star'];
}

/** As três missões de hoje. Cria se ainda não existem. */
function daily_quests($db, int $player): array
{
    $day = date('Y-m-d');
    $get = function () use ($db, $player, $day) { return $db->execute('select * from `player_quests` where `player_id`=? and `day`=? order by `slot`', [$player, $day])->all(); };
    $q = $get();
    if (count($q) === 3) return $q;
    $lv = (int)$db->getone('select `level` from `players` where `id`=?', [$player]);
    for ($s = 0; $s < 3; $s++) {
        $pool = quest_pool($s, $lv);
        $ev = $pool[array_rand($pool)];
        $target = 0;
        if ($ev === 'alvo') {
            $target = (int)$db->getone('select `id` from `monsters` where `story`=0 and `level` between ? and ? order by rand() limit 1', [$lv - 4, $lv + 1]);
            if (!$target) $ev = 'vencer'; // nível alto demais para os monstros que existem
        }
        $mat = [['essencia', 1], ['carvao', 4], [METAL[$lv >= 8 ? 2 : 1], 3]][$s];
        $v = [$day, $ev, $target, QUEST_GOAL[$ev], 40 + 25 * $lv, 5 * $lv, $mat[0], $mat[1]];
        // A condição no dia protege o progresso se duas abas criarem ao mesmo tempo.
        $db->execute('insert ignore into `player_quests` (`player_id`,`slot`,`day`,`event`) values (?,?,?,?)', [$player, $s, '', '']);
        $db->execute('update `player_quests` set `day`=?,`event`=?,`target`=?,`goal`=?,`gold`=?,`exp`=?,`material`=?,`qty`=?,`done`=0,`claimed`=0 where `player_id`=? and `slot`=? and `day`<>?', array_merge($v, [$player, $s, $day]));
    }
    return $get();
}

/** História do jogador: capítulo, progresso e sequência de dias. */
function story($db, int $player): array
{
    $s = $db->row('select * from `player_story` where `player_id`=?', [$player]);
    if (!$s) {
        $db->execute('insert ignore into `player_story` (`player_id`) values (?)', [$player]);
        $s = $db->row('select * from `player_story` where `player_id`=?', [$player]);
    }
    return $s;
}

/** Quanto já foi feito do capítulo atual. */
function story_done($db, array $p, array $s): int
{
    $c = STORY[(int)$s['chapter']] ?? null;
    if (!$c) return 0;
    if ($c[4] === 'nivel') return min($c[5], (int)$p['level']);
    if ($c[4] === 'arma') return isset(equipped($db, (int)$p['id'])['arma']) ? 1 : 0;
    return min($c[5], (int)$s['progress']);
}

/** Avisa que algo aconteceu. $target é o monstro, quando houver. */
function track($db, int $player, string $event, int $n = 1, int $target = 0): void
{
    if ($n < 1) return;
    daily_quests($db, $player);
    $db->execute("update `player_quests` set `done`=least(`goal`,`done`+?) where `player_id`=? and `day`=? and (`event`=? or (`event`='alvo' and ?='vencer' and `target`=?))", [$n, $player, date('Y-m-d'), $event, $event, $target]);
    $c = STORY[(int)story($db, $player)['chapter']] ?? null;
    if ($c && ($c[4] === $event || ($c[4] === 'coleta' && ($event === 'cacar' || $event === 'pescar')))) {
        $db->execute('update `player_story` set `progress`=least(?,`progress`+?) where `player_id`=?', [$c[5], $n, $player]);
    }
}

/** Entrega um prêmio: ouro, exp e materiais. Devolve o texto e quantos níveis subiu. */
function give_reward($db, int $player, array $r): array
{
    $o = [];
    $up = 0;
    if (!empty($r['ouro'])) {
        $db->execute('update `players` set `gold`=`gold`+? where `id`=?', [(int)$r['ouro'], $player]);
        $o[] = '<b>' . number_format($r['ouro'], 0, ',', '.') . '</b> de ouro';
    }
    if (!empty($r['exp'])) {
        $up = gain_exp($db, $player, (int)$r['exp']);
        $o[] = '<b>' . (int)$r['exp'] . '</b> de experiência';
    }
    foreach (array_intersect_key($r, MATERIALS) as $k => $n) {
        if ($k === 'ouro') continue; // aqui, ouro é a moeda
        give_material($db, $player, $k, (int)$n);
        $o[] = materials_text([$k => (int)$n]);
    }
    return [implode(', ', $o), $up];
}

/** Lista do prêmio, para mostrar antes de receber. */
function reward_list(array $r): string
{
    $o = '<ul class="premio">';
    foreach ($r as $k => $n) {
        if (!$n) continue;
        $o .= '<li>' . ($k === 'ouro' ? icon('coin') : ($k === 'exp' ? icon('star') : '<img src="' . material_img($k) . '" alt="">')) . '<b>' . number_format($n, 0, ',', '.') . '</b> ' . ($k === 'ouro' ? 'ouro' : ($k === 'exp' ? 'experiência' : mb_strtolower(MATERIALS[$k]['nome']))) . '</li>';
    }
    return $o . '</ul>';
}

/** Prêmio por completar as três do dia, conforme a sequência. */
function streak_reward(int $level, int $days): array
{
    return ['ouro' => 10 * $level * min(7, $days), 'cristal' => $days % 7 === 0 ? 1 : 0];
}

/** Quem pode enfrentar o monstro da história: só quem está no capítulo dele. */
function story_monster_ok($db, int $player, array $m): bool
{
    return !(int)$m['story'] || (STORY[(int)story($db, $player)['chapter']][4] ?? '') === 'chefe';
}
