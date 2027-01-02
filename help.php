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
<h2>Fugir e voltar</h2>
<p>O dano que você causa em um monstro <b>continua valendo</b> se você fugir, empatar ou for derrotado. Cure-se no <a href="hospital.php">hospital</a> e volte para terminar o serviço. Ele se recupera o tempo todo, mas devagar, e cada monstro tem o seu ritmo: o Lobisomem fica inteiro em 3 horas, e a Caveira Ancestral em 12. A ficha mostra com quanta vida você o deixou e quanto ele já recuperou.</p>
<ul><li>Em uma luta deixada parada por mais de 2 minutos, ele também se recupera, no mesmo ritmo.</li><li>Só volta inteiro na hora se você vencer.</li><li>Cada jogador tem os seus próprios ferimentos: os golpes dos outros não contam para você.</li></ul>
<h2>Poções e bufs</h2>
<p>Compre na <a href="shop.php?act=potion">loja</a> ou no <a href="market.php">mercado</a>, ou ache explorando. Use pelo <a href="inventory.php">inventário</a>.</p>
<ul><li><b>Vida:</b> age na hora. Durante a luta, use o botão da própria luta: gasta o turno, até <?= BATTLE_POTIONS ?> por luta.</li><li><b>Energia:</b> age na hora, até <?= ENERGY_POTIONS_DAY ?> por dia.</li><li><b>Força, agilidade e vigor:</b> são bufs. Aparecem acima do seu avatar com o tempo que falta. Tome antes de começar a luta.</li></ul>
<h2>Equipamento</h2>
<p>No <a href="inventory.php">inventário</a> o seu personagem tem dez espaços, com uma peça em cada. Toque em um item para ver os detalhes. No computador, dois cliques equipam ou usam, e dá para arrastar.</p>
<ul><li><b>Arma:</b> soma ao ataque.</li><li><b>Armadura:</b> soma à defesa.</li><li><b>Elmo, pernas, botas, escudo e capa:</b> proteção, uma porcentagem a menos no dano que você recebe.</li><li><b>Luvas, colar e anel:</b> uma porcentagem a mais no dano que você causa.</li></ul>
<h2>Cidade, mina, caça e pesca</h2>
<p>A <a href="city.php">cidade</a> reúne os lugares do jogo.</p>
<ul><li><b>Mina:</b> um turno vai de 1 a <?= SHIFT ?> horas, em tempo real, até <?= SHIFT ?> horas por dia. O turno completo paga o dia inteiro; nos menores, cada hora vale menos. Durante o turno não dá para lutar, explorar, caçar nem pescar.</li><li><b>Caça e pesca:</b> <?= TRIES_DAY ?> saídas de cada por dia. Ir com calma é mais seguro; arriscar traz animais mais raros, mas pode ferir você.</li><li><b>Feira:</b> compra o que você trouxe. Os preços mudam todo dia.</li></ul>
<h2>Forja e materiais</h2>
<p>Na <a href="forge.php">forja</a> você cria peças e melhora as que já tem, até +<?= PLUS_MAX ?>.</p>
<ul><?php foreach (MATERIALS as $m) echo '<li><b>' . $m['nome'] . ':</b> ' . $m['de'] . '.</li>'; ?></ul>
<p>Até +<?= PLUS_SAFE ?> nunca falha. Depois a chance cai aos poucos, de <?= PLUS_CHANCE[4] ?>% em +4 até <?= PLUS_CHANCE[10] ?>% em +10. De +5 em diante, uma falha tira um nível, a menos que você use um cristal. A peça nunca quebra.</p>
<h2>Missões</h2>
<p>A <a href="quests.php">história de Arthan</a> tem <?= count(STORY) ?> capítulos e mostra cada parte do jogo. No quadro da taverna há três missões novas por dia. Quem completa as três em dias seguidos ganha cada vez mais, e um cristal a cada sétimo dia.</p>
<h2>Atributos</h2>
<p><b>Força</b> aumenta o dano. <b>Vitalidade</b> dá 20 de vida máxima e reduz o dano recebido. <b>Agilidade</b> faz agir primeiro, errar menos e às vezes bater duas vezes. Cada nível dá 3 pontos para distribuir.</p>
<h2>Energia e vida</h2>
<p>Cada luta custa 1 de energia. Energia, vida, juros do banco e buscas voltam na virada do dia. Derrotado, você perde um pouco de ouro e experiência: guarde o ouro no <a href="bank.php">banco</a>.</p>
<?php page_bottom();
