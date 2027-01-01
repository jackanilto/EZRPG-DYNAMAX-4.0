<?php
/** Como jogar. */
require_once 'lib.php';
require_once 'lib/monster_ai.php';
define('PAGENAME', 'Como jogar');
$player = check_user($secret_key, $db);
page_top();
?>
<h2>Os golpes</h2>
<table id="forum-list" width="100%">
<tr><th align="left">Golpe</th><th align="left">O que faz</th><th align="left">Bom contra</th><th align="left">Ruim contra</th></tr>
<tr><td><b>Ataque</b></td><td>Dano normal</td><td>Golpe rápido</td><td>Defesa</td></tr>
<tr><td><b>Golpe pesado</b></td><td>70% a mais de dano, mas erra mais</td><td>Golpe rápido e ataque</td><td>Defesa, que ainda contra-ataca</td></tr>
<tr><td><b>Golpe rápido</b></td><td>30% a menos de dano, quase nunca erra</td><td>Defesa</td><td>Golpe pesado</td></tr>
<tr><td><b>Defesa</b></td><td>Corta o dano e contra-ataca o golpe pesado</td><td>Golpe pesado</td><td>Golpe rápido</td></tr>
<tr><td><b>Recuperar</b></td><td>Recupera 25% da vida, 2 vezes por luta</td><td></td><td>Golpe pesado</td></tr>
</table>
<h2>Como os monstros pensam</h2>
<p>A cada turno o monstro tenta prever o seu próximo golpe e escolhe a melhor resposta. Ele decide antes de você e não vê a sua escolha.</p>
<ul>
<li><b>Inteligência 1 e 2:</b> age quase por instinto e esquece você depois da luta.</li>
<li><b>Inteligência 3 ou mais:</b> lembra do seu jeito de lutar na próxima vez. Repetir golpes fica perigoso.</li>
<li><b>Inteligência 4 ou mais:</b> sabe se curar.</li>
<li><b>Inteligência 8 ou mais:</b> se cura duas vezes e às vezes blefa.</li>
</ul>
<p>Antes de cada turno aparece um <b>sinal</b> do que o monstro pretende. Os menos inteligentes se entregam quase sempre; os mais inteligentes disfarçam.</p>
<h2>Atributos</h2>
<p><b>Força</b> aumenta o dano. <b>Vitalidade</b> dá 20 de vida máxima e reduz o dano recebido. <b>Agilidade</b> faz agir primeiro, errar menos e às vezes bater duas vezes. Cada nível dá 3 pontos para distribuir.</p>
<h2>Energia e vida</h2>
<p>Cada luta custa 1 de energia. Energia, vida, juros do banco e buscas voltam na virada do dia. Derrotado, você perde um pouco de ouro e experiência: guarde o ouro no <a href="bank.php">banco</a>.</p>
<?php page_bottom();
