<?php
/**
 * Cenas animadas, feitas só com SVG e CSS (em templates/game.css, seção Cenas).
 * O personagem usa as cores do que está equipado: bronze, aço ou ouro.
 */

/** O personagem. $do: anda, parado, minera, forja ou pesca. */
function hero(array $on, string $do): string
{
    $col = [1 => '#a8713f', 2 => '#b4c3cd', 3 => '#e3b341'];
    $t = function ($slot, $none) use ($on, $col) { return isset($on[$slot]) ? $col[item_tier($on[$slot])] : $none; };
    $skin = '#e2b18c';
    $leg = $t('pernas', '#56483f');
    $boot = $t('botas', '#33251c');
    $body = $t('peito', '#7d4f38');
    $glove = $t('luvas', $skin);
    $limb = function ($y, $w, $c) { return '<path d="M0 0V' . $y . '" stroke="' . $c . '" stroke-width="' . $w . '" stroke-linecap="round"/>'; };
    $leg1 = function ($cls) use ($limb, $leg, $boot) {
        return '<g class="coxa ' . $cls . '">' . $limb(24, 15, $leg) . '<g transform="translate(0 25)"><g class="canela ' . $cls . '">' . $limb(20, 12, $boot) . '<path d="M-6 20h13q8 1 9 9H-6z" fill="' . $boot . '"/></g></g></g>';
    };
    $tools = [
        'minera' => '<path d="M0 -8V50" stroke="#8a5a33" stroke-width="6" stroke-linecap="round"/><path d="M-27 55Q0 34 27 55Q0 44 -27 55z" fill="#c3ced5" stroke="#c3ced5" stroke-width="4" stroke-linejoin="round"/>',
        'forja' => '<path d="M0 -6V34" stroke="#8a5a33" stroke-width="6" stroke-linecap="round"/><path d="M-15 32h30v17h-30z" fill="#9aa8b1"/><path d="M-15 32h30v5h-30z" fill="#d3dde3"/>',
        'pesca' => '<path d="M0 -14L4 118" stroke="#b98a52" stroke-width="4" stroke-linecap="round"/>',
    ];
    $blade = isset($on['arma']) ? '<g transform="translate(-13 -40) rotate(-38)">' . (mb_stripos($on['arma']['name'], 'machado') !== false ? '<path d="M-3 -30h6v78h-6z" fill="#7a4d2b"/><path d="M3 -36Q20 -40 22 -22 18 -8 3 -12z" fill="' . $t('arma', '') . '"/>' : '<path d="M-4 -14h8v62l-4 8-4-8z" fill="' . $t('arma', '') . '"/><path d="M-11 -17h22v5h-22z" fill="#5b351c"/><path d="M-2.500 -32h5v16h-5z" fill="#5b351c"/>') . '</g>' : '';
    $arm = function ($cls, $held = '') use ($limb, $body, $glove) {
        return '<g transform="translate(1 -48)"><g class="braco ' . $cls . '">' . $limb(19, 12, $body) . '<g transform="translate(0 20)"><g class="mao ' . $cls . '">' . $limb(17, 10, $body) . '<circle cy="20" r="6" fill="' . $glove . '"/>' . ($held ? '<g transform="translate(0 20)">' . $held . '</g>' : '') . '</g></g></g></g>';
    };
    $shield = isset($on['escudo']) && $do !== 'pesca' && $do !== 'forja' && $do !== 'minera' ? '<path d="M-13 -14h26v16q-2 13-13 19-11-6-13-19z" fill="' . $t('escudo', '') . '" stroke="#3b2a1e" stroke-width="3"/>' : '';
    return '<g class="heroi-svg ' . $do . '"><ellipse class="sombra" cy="57" rx="30" ry="6" fill="#000" opacity=".35"/><g class="corpo">'
        . (isset($on['capa']) ? '<g transform="translate(-4 -56)"><path class="capa" d="M4 -2Q-22 22 -27 72Q-12 64 6 68z" fill="' . ([1 => '#8a5f3b', 2 => '#34608f', 3 => '#9c2f35'][item_tier($on['capa'])]) . '"/></g>' : '')
        . $arm('tras', $shield) . $leg1('tras') . $blade . $leg1('frente')
        . '<path d="M-14 -55Q0 -62 14 -55L12 2Q0 8 -12 2z" fill="' . $body . '"/><path d="M4 -58Q14 -56 14 -55L12 2Q8 5 3 5z" fill="#000" opacity=".15"/><path d="M-13 -8h26v7h-26z" fill="#3b2a1e"/><path d="M-3 -9h7v9h-7z" fill="#e3b341"/>'
        . '<g transform="translate(1 -60)"><g class="cabeca"><path d="M-5 -6h10v10h-10z" fill="' . $skin . '"/><circle cx="1" cy="-18" r="15" fill="' . $skin . '"/><circle cx="9" cy="-18" r="2" fill="#1c1410"/><path d="M15 -18q5 3 0 6z" fill="' . $skin . '"/>'
        . (isset($on['elmo']) ? '<path d="M-16 -8Q-20 -37 2 -37Q17 -36 17 -23L4 -23L4 -12L-4 -4Q-14 -4 -16 -8z" fill="' . $t('elmo', '') . '" stroke="#2c211a" stroke-width="2.5" stroke-linejoin="round"/><path d="M-17 -25H17" stroke="#2c211a" stroke-width="3"/><path d="M10 -37Q2 -54 -14 -48 -30 -42 -27 -18 -21 -32 -8 -37z" fill="#c9443a" stroke="#2c211a" stroke-width="1.5"/>' : '<path d="M-14 -6Q-22 -34 0 -35Q17 -35 16 -24Q6 -28 0 -22Q-4 -14 -6 -5Q-10 -2 -14 -6z" fill="#5f3a22"/>')
        . '</g></g>' . $arm('frente', $tools[$do] ?? '') . '</g></g>';
}

/** Cena completa. $ms: depois desse tempo o personagem para de andar (0 = não para). */
function scene(array $on, string $do, string $place = 'floresta', int $ms = 0): string
{
    // céu de cima, céu de baixo, morros, árvores, chão
    $c = ['floresta' => ['#16303a', '#8f6a4c', '#28413f', '#1f3a31', '#3d4a30'], 'campo' => ['#3a6378', '#eebd7c', '#6a7d55', '#48663c', '#708342'], 'montanha' => ['#2b3d52', '#b9a9a8', '#5c6a78', '#3c4955', '#8b939a'],
        'mina' => ['#120e0d', '#2b211d', '#1d1715', '#18120f', '#3a2d26'], 'forja' => ['#1a1210', '#45281b', '#2a1c17', '#211612', '#3b2a21'],
        'lago' => ['#28536a', '#f0b271', '#4b6a62', '#35564a', '#56683a'], 'rio' => ['#234a5c', '#c8a67a', '#3d5c50', '#2a4a3c', '#4c5d38'], 'mar' => ['#1b3c58', '#f2a263', '#456078', '#2b4a62', '#a58e62']][$place] ?? null;
    if (!$c) return '';
    $id = 'c' . $place;
    $walk = $do === 'anda';
    $far = $near = $front = $extra = '';
    $inside = $place === 'mina' || $place === 'forja';
    if (!$inside) {
        for ($i = 0; $i < 2; $i++) {
            $x = $i * 800;
            $far .= '<path transform="translate(' . $x . ')" d="' . ($place === 'montanha' ? 'M0 190L90 80 170 160 290 50 400 160 510 90 620 170 720 70 800 190z' : 'M0 190Q100 110 210 150T420 130T620 150T800 190z') . '" fill="' . $c[2] . '"/>';
            foreach ([40, 150, 235, 390, 470, 610, 735] as $k => $tx) {
                $s = 0.8 + ($k % 3) * 0.2;
                $near .= '<g transform="translate(' . ($x + $tx) . ' 206) scale(' . $s . ')">' . ($place === 'campo' ? '<path d="M-4 0h8v-26h-8z" fill="#4a3324"/><circle cy="-44" r="27" fill="' . $c[3] . '"/><circle cx="17" cy="-32" r="17" fill="' . $c[3] . '"/>' : ($place === 'montanha' ? '<path d="M-34 0L-18 -34 4 -46 30 -16 36 0z" fill="' . $c[3] . '"/>' : '<path d="M-4 0h8v-18h-8z" fill="#3a271b"/><path d="M-29 -12L0 -66 29 -12zM-22 -42L0 -92 22 -42z" fill="' . $c[3] . '"/>')) . '</g>';
            }
            if ($do !== 'pesca') for ($k = 0; $k < 9; $k++) $front .= '<path d="M' . ($x + $k * 89 + 20) . ' 244q-3 -13 -9 -16M' . ($x + $k * 89 + 20) . ' 244q0 -12 3 -20M' . ($x + $k * 89 + 20) . ' 244q5 -10 11 -12" stroke="' . $c[3] . '" stroke-width="4" fill="none" stroke-linecap="round"/>';
        }
    }
    if ($do === 'pesca') $extra = '<path d="M400 206H800V260H372z" fill="#2c6b80"/><g class="ondas"><path d="M430 222h46M540 236h60M660 220h40M730 244h44M480 250h40" stroke="#fff" stroke-opacity=".4" stroke-width="3" stroke-linecap="round"/></g><path d="M468 56Q508 110 494 214" stroke="#fff" stroke-opacity=".7" stroke-width="1.500" fill="none"/><g class="boia"><circle cx="494" cy="216" r="6" fill="#e2493b"/><path d="M488 216a6 6 0 0 0 12 0z" fill="#fff"/></g><g class="peixe"><path d="M600 224q16-17 34 0-18 15-34 0zm31 0l13-10v20z" fill="#dfe8ea"/></g>';
    if ($place === 'mina') $extra = '<path d="M0 0h800v34q-60 26-130 8t-150 12-150-14-170 16-200-14z" fill="#0c0908"/><path d="M110 34V206M330 30V206M96 40H346" stroke="#6b4528" stroke-width="15"/><path d="M800 20V210H452Q440 170 470 140 452 96 500 66 520 30 580 20z" fill="#4c3e37"/><path d="M800 60V210H540Q520 150 580 110 590 70 660 60z" fill="#3d312b"/><path d="M482 146l11-9 9 9-8 11zM520 92l9-8 9 9-9 9zM604 138l10-9 11 9-10 11zM690 102l9-8 9 9-9 8zM556 180l9-8 9 9-9 8z" fill="#ffc65e"/><path d="M0 206H800" stroke="#241a15" stroke-width="4"/><g class="chama"><circle cx="222" cy="74" r="44" fill="#ffb24a" opacity=".16"/><path d="M215 62h14l4 22h-22z" fill="#ffd27a"/></g><g class="faiscas" transform="translate(466 150)">' . sparks() . '</g>';
    if ($place === 'forja') $extra = '<path d="M40 206V70Q110 20 180 70V206z" fill="#5a4a43"/><path d="M90 0h40v44h-40z" fill="#4a3c36"/><path d="M68 200V128Q110 84 152 128V200z" fill="#160c08"/><g class="chama"><path d="M76 200Q72 158 96 146 96 166 108 160 104 132 122 124 120 150 134 152 130 164 142 166 148 184 144 200z" fill="#f07b2c"/><path d="M92 200Q90 176 106 172 110 158 118 154 118 172 128 180 130 192 128 200z" fill="#ffd27a"/></g><path d="M540 60v46M590 60v58M640 60v40M510 60h170" stroke="#8d9aa3" stroke-width="7" stroke-linecap="round"/><path d="M395 158h86q14 0 26-9v17q-20 9-34 11l-6 15h16v14h-72v-14h15l-5-15q-21-3-26-19z" fill="#77858e"/><path d="M395 158h86q14 0 26-9v5q-16 10-30 10h-82z" fill="#a9b7bf"/><path class="brasa" d="M406 152h66l12 4-12 3h-66z" fill="#ff9a3d"/><g class="faiscas" transform="translate(432 152)">' . sparks() . '</g>';
    return '<div class="cena-viva" aria-hidden="true"' . ($ms ? ' data-dura="' . $ms . '"' : '') . '><svg viewBox="0 0 800 260" preserveAspectRatio="xMidYMax slice"><defs><linearGradient id="' . $id . '" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="' . $c[0] . '"/><stop offset=".8" stop-color="' . $c[1] . '"/></linearGradient></defs><rect width="800" height="260" fill="url(#' . $id . ')"/>'
        . ($inside ? '' : '<circle cx="610" cy="78" r="28" fill="#ffe0a3" opacity=".85"/>')
        . '<g class="' . ($walk ? 'longe' : '') . '">' . $far . '</g><g class="' . ($walk ? 'perto' : '') . '">' . $near . '</g><path d="M0 200H800V260H0z" fill="' . $c[4] . '"/>' . $extra
        . '<g transform="translate(' . ['anda' => 400, 'parado' => 400, 'minera' => 380, 'forja' => 352, 'pesca' => 330][$do] - ($do === 'parado' && $place === 'forja' ? 60 : 0) . ' 168)">' . hero($on, $do) . '</g>'
        . '<g class="' . ($walk ? 'frente-chao' : '') . '">' . $front . '</g></svg></div>';
}

function sparks(): string
{
    $o = '';
    foreach ([[-26, -30], [-12, -42], [6, -46], [22, -34], [32, -16], [-34, -12]] as $i => $p) $o .= '<circle r="' . (2.5 + $i % 2) . '" fill="' . ($i % 2 ? '#ffd27a' : '#ff9a3d') . '" style="--x:' . $p[0] . 'px;--y:' . $p[1] . 'px"/>';
    return $o;
}
