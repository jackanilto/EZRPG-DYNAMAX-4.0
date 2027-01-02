<?php
/**
 * Motor de batalha do RPG Dynamax.
 *
 * Não acessa banco nem sessão: recebe dois lutadores (arrays) e duas ações,
 * e devolve o que aconteceu. Assim pode ser testado sozinho (tests/ia.php).
 *
 * Golpes (cada um vence um e perde para outro):
 *   pesado   vence rapido    (dano alto, erra mais)
 *   rapido   vence defender  (fura a guarda)
 *   defender vence pesado    (bloqueia e contra-ataca)
 *   atacar   golpe equilibrado
 *   curar    recupera vida, com usos limitados
 */
final class Battle
{
    const ACTIONS = ['atacar', 'pesado', 'rapido', 'defender', 'curar'];

    const LABELS = [
        'atacar'   => 'Ataque',
        'pesado'   => 'Golpe pesado',
        'rapido'   => 'Golpe rápido',
        'defender' => 'Defesa',
        'curar'    => 'Recuperar',
    ];

    /** Multiplicador de dano quando o alvo NÃO está defendendo. */
    const POWER = ['atacar' => 1.0, 'pesado' => 1.7, 'rapido' => 0.7, 'defender' => 0.0, 'curar' => 0.0];

    /** Multiplicador de dano quando o alvo está defendendo. */
    const POWER_VS_GUARD = ['atacar' => 0.4, 'pesado' => 0.3, 'rapido' => 0.9, 'defender' => 0.0, 'curar' => 0.0];

    const COUNTER = 0.8;    // contra-ataque de quem defende um golpe pesado
    const HEAL_RATE = 0.25; // parte da vida máxima recuperada

    public static function fighter(array $d): array
    {
        $hp = max(1, (int)($d['maxhp'] ?? $d['hp'] ?? 50));
        return [
            'name'  => (string)($d['username'] ?? 'Lutador'),
            'level' => max(1, (int)($d['level'] ?? 1)),
            'hp'    => max(0, min($hp, (int)($d['hp'] ?? $hp))),
            'maxhp' => $hp,
            'str'   => max(1, (int)($d['strength'] ?? 1)),
            'vit'   => max(1, (int)($d['vitality'] ?? 1)),
            'agi'   => max(1, (int)($d['agility'] ?? 1)),
            'atk'   => max(0, (float)($d['atk'] ?? 0)),
            'def'   => max(0, (float)($d['def'] ?? 0)),
            'dano'  => max(0, min(50, (float)($d['dano'] ?? 0))), // % a mais de dano causado
            'prot'  => max(0, min(50, (float)($d['prot'] ?? 0))), // % a menos de dano recebido
            'heals' => max(0, (int)($d['heals'] ?? 2)),
        ];
    }

    /** Faixa de dano [mín, máx] de um ataque normal. Mesma fórmula do jogo original. */
    public static function range(array $a, array $b): array
    {
        $max = $a['str'] * 2 + $a['atk'] - $b['def'];
        $vit = max(0, $b['vit'] - $a['vit']);
        $max = max(2, $max - (int)($max * $vit / ($a['vit'] + $b['vit'])));
        // Luvas, anel, elmo etc. Lutas salvas antes da 5.3 não têm esses campos.
        $max = max(2, (int)round($max * (1 + ($a['dano'] ?? 0) / 100) * (1 - ($b['prot'] ?? 0) / 100)));
        return [max(1, $max - 4), $max];
    }

    /** Chance de acertar, de 0 a 1. Diferença de agilidade pesa como no original (5% a 20% de erro). */
    public static function hit(array $a, array $b, string $act): float
    {
        $diff = max(0, $b['agi'] - $a['agi']) / ($a['agi'] + $b['agi']);
        $miss = max(0.05, min(0.20, $diff));
        if ($act === 'pesado') $miss += 0.20;
        if ($act === 'rapido') $miss = 0.03;
        return 1 - $miss;
    }

    /** Chance de dar um segundo golpe por ser mais ágil (0 a 50%). */
    public static function double(array $a, array $b): float
    {
        return max(0.0, min(0.5, ($a['agi'] / $b['agi'] - 1) * 0.4));
    }

    public static function power(string $act, string $foeAct): float
    {
        return $foeAct === 'defender' ? self::POWER_VS_GUARD[$act] : self::POWER[$act];
    }

    /** Dano médio que $a causa em $b num turno, sabendo as duas ações. */
    public static function expected(array $a, array $b, string $act, string $foeAct): float
    {
        [$min, $max] = self::range($a, $b);
        $avg = ($min + $max) / 2;
        if ($act === 'defender') {
            return $foeAct === 'pesado' ? $avg * self::COUNTER : 0.0;
        }
        return $avg * self::power($act, $foeAct) * self::hit($a, $b, $act) * (1 + self::double($a, $b));
    }

    public static function healAmount(array $f): int
    {
        return min($f['maxhp'] - $f['hp'], (int)ceil($f['maxhp'] * ($f['brew'] ?? self::HEAL_RATE)));
    }

    public static function allowed(array $f): array
    {
        return array_values(array_filter(self::ACTIONS, function ($x) use ($f) {
            return $x !== 'curar' || ($f['heals'] > 0 && $f['hp'] < $f['maxhp']);
        }));
    }

    /**
     * Executa um turno. Altera $a e $b e devolve a lista de acontecimentos:
     * ['who' => 'a'|'b', 'type' => acerto|erro|bloqueio|contra|cura|guarda, 'value' => int, 'act' => string]
     */
    public static function turn(array &$a, array &$b, string $actA, string $actB): array
    {
        $ev = [];
        $f = ['a' => &$a, 'b' => &$b];
        $act = ['a' => $actA, 'b' => $actB];

        foreach (['a', 'b'] as $w) {
            if (!in_array($act[$w], self::allowed($f[$w]), true)) $act[$w] = 'atacar';
            if ($act[$w] === 'defender') $ev[] = ['who' => $w, 'type' => 'guarda', 'value' => 0, 'act' => 'defender'];
        }

        // O mais ágil age primeiro; empate é sorteado.
        $first = $a['agi'] === $b['agi'] ? (mt_rand(0, 1) ? 'a' : 'b') : ($a['agi'] > $b['agi'] ? 'a' : 'b');
        foreach ([$first, $first === 'a' ? 'b' : 'a'] as $w) {
            $o = $w === 'a' ? 'b' : 'a';
            if ($f[$w]['hp'] <= 0 || $f[$o]['hp'] <= 0) break;
            $x = $act[$w];
            if ($x === 'defender') continue;
            if ($x === 'curar') {
                $v = self::healAmount($f[$w]);
                $f[$w]['hp'] += $v;
                $f[$w]['heals']--;
                $ev[] = ['who' => $w, 'type' => 'cura', 'value' => $v, 'act' => $x];
                continue;
            }
            $times = self::chance(self::double($f[$w], $f[$o])) ? 2 : 1;
            for ($i = 0; $i < $times && $f[$o]['hp'] > 0 && $f[$w]['hp'] > 0; $i++) {
                if (!self::chance(self::hit($f[$w], $f[$o], $x))) {
                    $ev[] = ['who' => $w, 'type' => 'erro', 'value' => 0, 'act' => $x];
                    continue;
                }
                [$min, $max] = self::range($f[$w], $f[$o]);
                $v = max(1, (int)round(mt_rand($min, $max) * self::power($x, $act[$o])));
                $f[$o]['hp'] = max(0, $f[$o]['hp'] - $v);
                $guard = $act[$o] === 'defender' && $x !== 'rapido';
                $ev[] = ['who' => $w, 'type' => $guard ? 'bloqueio' : 'acerto', 'value' => $v, 'act' => $x];
            }
            if ($x === 'pesado' && $act[$o] === 'defender' && $f[$o]['hp'] > 0) {
                [$min, $max] = self::range($f[$o], $f[$w]);
                $v = max(1, (int)round(mt_rand($min, $max) * self::COUNTER));
                $f[$w]['hp'] = max(0, $f[$w]['hp'] - $v);
                $ev[] = ['who' => $o, 'type' => 'contra', 'value' => $v, 'act' => 'defender'];
            }
        }
        return $ev;
    }

    private static function chance(float $p): bool
    {
        return mt_rand() / mt_getrandmax() < $p;
    }
}
