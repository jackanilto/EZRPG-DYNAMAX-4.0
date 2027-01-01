<?php
require_once __DIR__ . '/battle_engine.php';

/**
 * Inteligência dos monstros.
 *
 * A cada turno o monstro:
 *   1. PREVÊ o que o jogador vai fazer, pelo histórico de golpes dele;
 *   2. CALCULA o resultado esperado de cada golpe seu contra essa previsão;
 *   3. ESCOLHE o melhor, com uma dose de erro que diminui com a inteligência (1 a 10).
 *
 * A "memória" guarda a frequência dos golpes do jogador e o que ele costuma
 * fazer depois de cada golpe. O monstro decide ANTES do jogador e nunca vê a
 * escolha do turno atual: ele adivinha, não trapaceia.
 */
final class MonsterAI
{
    /** ataque = peso do dano causado; defesa = peso do dano sofrido; aprende = velocidade de aprendizado */
    const PERSONALITIES = [
        'equilibrado' => ['label' => 'Equilibrado', 'ataque' => 1.0, 'defesa' => 1.0, 'aprende' => 1.0],
        'agressivo'   => ['label' => 'Agressivo',   'ataque' => 1.3, 'defesa' => 0.8, 'aprende' => 1.0],
        'cauteloso'   => ['label' => 'Cauteloso',   'ataque' => 0.9, 'defesa' => 1.2, 'aprende' => 1.0],
        'astuto'      => ['label' => 'Astuto',      'ataque' => 1.0, 'defesa' => 1.0, 'aprende' => 2.0],
        'furioso'     => ['label' => 'Furioso',     'ataque' => 1.1, 'defesa' => 0.9, 'aprende' => 0.8],
    ];

    /** Sinais que o monstro dá antes de agir. */
    const TELLS = [
        'atacar'   => 'avança na sua direção.',
        'pesado'   => 'recua e junta forças para um golpe enorme.',
        'rapido'   => 'se agita, pronto para dar o bote.',
        'defender' => 'fecha a guarda e observa você.',
        'curar'    => 'respira fundo e lambe as feridas.',
    ];

    public static function emptyMemory(): array
    {
        return ['freq' => [], 'seq' => [], 'last' => null, 'seen' => 0];
    }

    /** Quantas curas um monstro carrega, conforme a inteligência. */
    public static function heals(int $int): int
    {
        return $int >= 8 ? 2 : ($int >= 4 ? 1 : 0);
    }

    /** Registra o golpe que o jogador acabou de usar. Golpes antigos vão perdendo peso. */
    public static function observe(array $mem, string $act): array
    {
        foreach ($mem['freq'] as $k => $v) $mem['freq'][$k] = round($v * 0.93, 4);
        $mem['freq'][$act] = ($mem['freq'][$act] ?? 0) + 1;
        $last = $mem['last'];
        if ($last !== null) {
            foreach ($mem['seq'][$last] ?? [] as $k => $v) $mem['seq'][$last][$k] = round($v * 0.85, 4);
            $mem['seq'][$last][$act] = ($mem['seq'][$last][$act] ?? 0) + 1;
        }
        $mem['last'] = $act;
        $mem['seen']++;
        return $mem;
    }

    /** Entre uma luta e outra a lembrança enfraquece um pouco, mas não some. */
    public static function fade(array $mem): array
    {
        foreach ($mem['freq'] as $k => $v) $mem['freq'][$k] = round($v * 0.7, 4);
        foreach ($mem['seq'] as $l => $row) foreach ($row as $k => $v) $mem['seq'][$l][$k] = round($v * 0.7, 4);
        $mem['last'] = null;
        return $mem;
    }

    /** Probabilidade de cada golpe do adversário no próximo turno. */
    public static function predict(array $foe, array $mem, int $int, string $personality): array
    {
        $learn = (self::PERSONALITIES[$personality] ?? self::PERSONALITIES['equilibrado'])['aprende'];
        $learn *= max(0, $int - 1) / 9 * 2;
        $p = [];
        foreach (Battle::allowed($foe) as $x) {
            $base = ['atacar' => 1.2, 'pesado' => 1.0, 'rapido' => 0.8, 'defender' => 0.7, 'curar' => 0.1][$x];
            if ($x === 'curar') $base += 2.5 * max(0, 0.5 - $foe['hp'] / $foe['maxhp']);
            $p[$x] = $base
                + $learn * ($mem['freq'][$x] ?? 0) * 0.5
                + ($mem['last'] !== null ? $learn * ($mem['seq'][$mem['last']][$x] ?? 0) * 1.5 : 0);
        }
        $sum = array_sum($p);
        foreach ($p as $k => $v) $p[$k] = $v / $sum;
        return $p;
    }

    /** Nota esperada de cada golpe do monstro. */
    public static function scores(array $me, array $foe, array $mem, int $int, string $personality): array
    {
        $w = self::PERSONALITIES[$personality] ?? self::PERSONALITIES['equilibrado'];
        $wa = $w['ataque'];
        $wd = $w['defesa'];
        if ($personality === 'furioso' && $me['hp'] < $me['maxhp'] * 0.4) {
            $wa = 1.8;
            $wd = 0.4;
        }
        $pred = self::predict($foe, $mem, $int, $personality);
        $score = [];
        foreach (Battle::allowed($me) as $mine) {
            $s = 0.0;
            foreach ($pred as $his => $p) {
                $deal = Battle::expected($me, $foe, $mine, $his) / max(1, $foe['hp']);
                $take = Battle::expected($foe, $me, $his, $mine) / max(1, $me['hp']);
                $v = $wa * min(1, $deal) - $wd * min(1, $take);
                if ($deal >= 1) $v += 0.6 * Battle::hit($me, $foe, $mine); // pode vencer agora
                if ($take >= 1) $v -= 0.6 * $wd;                          // pode cair agora
                $s += $p * $v;
            }
            if ($mine === 'curar') {
                $s += $wd * min(1.2, Battle::healAmount($me) / max(1, $me['hp']));
            }
            $score[$mine] = $s;
        }
        return $score;
    }

    /** Escolhe o golpe. Monstro burro quase sorteia; monstro inteligente quase sempre acerta a conta. */
    public static function choose(array $me, array $foe, array $mem, int $int, string $personality = 'equilibrado'): string
    {
        $int = max(1, min(10, $int));
        $score = self::scores($me, $foe, $mem, $int, $personality);
        $top = max($score);
        $spread = max(0.01, $top - min($score));
        $temp = $spread * (0.05 + pow((10 - $int) / 9, 1.5) * 1.5);
        $w = [];
        foreach ($score as $k => $s) $w[$k] = exp(($s - $top) / $temp);
        $r = mt_rand() / mt_getrandmax() * array_sum($w);
        foreach ($w as $k => $v) {
            $r -= $v;
            if ($r <= 0) return $k;
        }
        return array_key_last($w);
    }

    /**
     * Sinal do próximo golpe. Monstros burros se entregam quase sempre;
     * os espertos disfarçam e, a partir de inteligência 8, às vezes blefam.
     */
    public static function tell(string $name, string $act, int $int): string
    {
        $r = mt_rand(1, 100);
        if ($r > 95 - 7 * $int) return $name . ' encara você sem revelar nada.';
        if ($int >= 8 && mt_rand(1, 100) <= 35) {
            $others = array_values(array_diff(['atacar', 'pesado', 'rapido', 'defender'], [$act]));
            $act = $others[mt_rand(0, count($others) - 1)];
        }
        return $name . ' ' . self::TELLS[$act];
    }

    public static function intLabel(int $int): string
    {
        if ($int <= 2) return 'Instintivo';
        if ($int <= 4) return 'Esperto';
        if ($int <= 6) return 'Estrategista';
        if ($int <= 8) return 'Mestre';
        return 'Gênio';
    }
}
