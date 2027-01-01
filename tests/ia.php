<?php
/**
 * Mede a inteligência dos monstros em lutas simuladas.
 * Uso: php tests/ia.php [lutas]
 * Os dois lados têm exatamente os mesmos atributos: só a cabeça muda.
 */
if (PHP_SAPI !== 'cli') exit('Somente pela linha de comando.');
require __DIR__ . '/../lib/monster_ai.php';
mt_srand(2027);
$n = (int)($argv[1] ?? 2000);

function lutador(): array
{
    return Battle::fighter(['username' => 'x', 'level' => 8, 'maxhp' => 260, 'hp' => 260,
        'strength' => 12, 'vitality' => 9, 'agility' => 9, 'heals' => 1]);
}

/** Jogadores de mentira, cada um com um vício. */
$estilos = [
    'só Ataque'            => function ($t) { return 'atacar'; },
    'só Golpe pesado'      => function ($t) { return 'pesado'; },
    'só Golpe rápido'      => function ($t) { return 'rapido'; },
    'pesado, defesa, ...'  => function ($t) { return ['pesado', 'defender'][$t % 2]; },
    'ciclo de 3 golpes'    => function ($t) { return ['pesado', 'rapido', 'defender'][$t % 3]; },
    'sorteia o golpe'      => function ($t) { return ['atacar', 'pesado', 'rapido', 'defender'][mt_rand(0, 3)]; },
];

function serie(callable $estilo, int $int, int $n, bool $sorteio = false): float
{
    $v = 0;
    $mem = MonsterAI::emptyMemory();
    for ($i = 0; $i < $n; $i++) {
        $j = lutador();
        $m = lutador();
        if ($i % 5 === 0) $mem = MonsterAI::emptyMemory(); // adversário novo a cada 5 lutas
        else $mem = MonsterAI::fade($mem);
        for ($t = 0; $t < 200 && $j['hp'] > 0 && $m['hp'] > 0; $t++) {
            $am = $sorteio ? 'atacar' : MonsterAI::choose($m, $j, $mem, $int);
            $aj = $estilo($t);
            Battle::turn($j, $m, $aj, $am);
            $mem = MonsterAI::observe($mem, $aj);
        }
        if ($m['hp'] > 0) $v++;
    }
    return 100 * $v / $n;
}

$ints = [1, 3, 5, 7, 10];
echo "Vitórias do monstro (%), $n lutas por célula\n\n";
echo str_pad('Estilo do jogador', 24) . str_pad('v3 (antigo)', 13);
foreach ($ints as $i) echo str_pad("int $i", 8);
echo "\n";
$ok = true;
foreach ($estilos as $nome => $fn) {
    echo $nome . str_repeat(' ', max(1, 24 - mb_strlen($nome))) . str_pad(sprintf('%.0f', serie($fn, 1, $n, true)), 13);
    $r = [];
    foreach ($ints as $i) {
        $r[] = $x = serie($fn, $i, $n);
        echo str_pad(sprintf('%.0f', $x), 8);
    }
    // Contra golpes sorteados não há padrão para aprender, então não entra na conta.
    if ($nome !== 'sorteia o golpe' && end($r) <= $r[0]) $ok = false;
    echo "\n";
}
echo "\n" . ($ok ? 'OK: inteligência 10 vence mais que inteligência 1 contra todo jogador que repete um padrão.' : 'FALHOU: a IA não melhora com a inteligência.') . "\n";
exit($ok ? 0 : 1);
