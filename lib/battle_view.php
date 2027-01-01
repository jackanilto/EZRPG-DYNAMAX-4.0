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
