<?php
/** Transforma os acontecimentos de um turno em texto. 'a' é sempre quem está lendo. */
function battle_text(array $events, string $a, string $b): string
{
    $o = '';
    foreach ($events as $x) {
        $mine = $x['who'] === 'a';
        $w = '<b>' . e($mine ? $a : $b) . '</b>';
        $t = '<b>' . e($mine ? $b : $a) . '</b>';
        $g = mb_strtolower(Battle::LABELS[$x['act']] ?? 'golpe');
        switch ($x['type']) {
            case 'acerto':   $s = "$w acertou um $g em $t: <b>{$x['value']}</b> de dano"; break;
            case 'bloqueio': $s = "$t bloqueou o $g de $w: só <b>{$x['value']}</b> de dano"; break;
            case 'contra':   $s = "$w contra-atacou: <b>{$x['value']}</b> de dano em $t"; break;
            case 'erro':     $s = "$w errou o $g"; break;
            case 'cura':     $s = "$w recuperou <b>{$x['value']}</b> de vida"; break;
            default:         $s = "$w ficou em guarda";
        }
        $neutral = in_array($x['type'], ['erro', 'guarda'], true);
        $o .= '<li class="' . ($neutral ? 'neutro' : ($mine ? 'bom' : 'ruim')) . '">' . $s . "</li>\n";
    }
    return '<ul class="relato">' . $o . '</ul>';
}

/** Cartão de um lutador. */
function fighter_card(array $f, string $img, string $extra = '', array $last = [], string $side = ''): string
{
    $hurt = $heal = 0; // o que este lutador sofreu e recuperou no último turno
    foreach ($last as $x) {
        if ($x['type'] === 'cura' && $x['who'] === $side) $heal += $x['value'];
        elseif (in_array($x['type'], ['acerto', 'bloqueio', 'contra'], true) && $x['who'] !== $side) $hurt += $x['value'];
    }
    $tag = ($hurt ? '<span class="golpe-recebido">-' . $hurt . '</span>' : '') . ($heal && !$hurt ? '<span class="golpe-recebido cura">+' . $heal . '</span>' : '');
    return '<div class="lutador"><div class="retrato"><img src="' . e($img) . '" alt="">' . $tag . '</div><h3>' . e($f['name'])
        . '</h3><small>Nível ' . $f['level'] . '</small>' . bar($f['hp'], $f['maxhp'], 'vida') . $extra . '</div>';
}

/* ---------- Palco animado (lib/palco.js) ---------- */

const MONSTER_BODIES = [
    'morto_vivo' => 'Morto-vivo', 'lobisomem' => 'Lobisomem', 'guardiao' => 'Árvore viva', 'minotauro' => 'Minotauro', 'fera_neve' => 'Fera das neves', 'aguia' => 'Ave de fogo',
    'caveira' => 'Esqueleto', 'unicornio' => 'Unicórnio', 'carneiro' => 'Carneiro', 'senhor_cristal' => 'Feiticeiro com esfera', 'rei_cinzas' => 'Cavaleiro de cinzas',
];

/** Corpo do monstro na luta: o escolhido no painel ou, no automático, o que combina com a imagem. */
function monster_body($m): string
{
    if (!$m) return 'morto_vivo';
    if (isset(MONSTER_BODIES[$m['body'] ?? ''])) return $m['body'];
    return ['LobMan' => 'lobisomem', 'Tree_Monster' => 'guardiao', 'Horn_boi' => 'minotauro', 'Hair_Snow' => 'fera_neve', 'aguia_fire' => 'aguia', 'Skull_veira' => 'caveira', 'Uni_Horse' => 'unicornio',
        'EyeLight_Horn' => 'carneiro', 'Crystal_lord' => 'senhor_cristal', 'Rei_das_Cinzas' => 'rei_cinzas'][pathinfo((string)$m['image_path'], PATHINFO_FILENAME)] ?? 'morto_vivo';
}

/** Aparência do jogador: a faixa (1 a 3) de cada peça em uso. */
function hero_look($db, int $player): string
{
    $on = equipped($db, $player);
    $o = array_map('item_tier', $on);
    if (isset($on['arma'])) $o += ['tipo' => mb_stripos($on['arma']['name'], 'machado') !== false ? 'machado' : 'espada', 'mais' => (int)$on['arma']['plus']];
    return json_encode((object)$o);
}

/** Turnos para animar, a partir da posição $from do diário: [eventos, vida dos dois antes deles]. */
function stage_events(array $log, int $from): array
{
    $ev = [];
    $hp = null;
    foreach (array_slice($log, $from) as $l) {
        if (!isset($l['ev'])) continue;
        $hp = $hp ?? ($l['hp'] ?? null);
        $ev[] = ['novo' => 1];
        foreach ($l['ev'] as $x) $ev[] = $x;
    }
    return [count($ev) > 1 ? $ev : [], $hp];
}

/** Atributos que o palco lê. Em $d: heroi, monstro ou rival, eventos, vida, caiu. */
function stage_data(array $d): string
{
    $o = '';
    foreach ($d as $k => $v) $o .= ' data-' . $k . '="' . e(is_string($v) ? $v : json_encode($v)) . '"';
    return $o;
}

function stage_script(): string { return '<script src="lib/palco.js?v=' . filemtime(__DIR__ . '/palco.js') . '" defer></script>'; }
