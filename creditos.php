<?php
/** Créditos e licença. Página aberta a todos, como pede a licença do projeto. */
require_once 'lib.php';
define('PAGENAME', 'Créditos');
$who = [
    ['Zeggy', 'Criador do ezRPG, o motor que deu origem ao jogo', 'https://sourceforge.net/projects/ezrpg/'],
    ['Bogatabeav', 'Autor do ezRPG DynaMax: fórum, módulos, colunas e menus', 'https://github.com/bogatabeav'],
    ['MasterTester', 'Autor do mercado entre jogadores', ''],
    ['CheapDevotion', 'Coautor do painel de administração original', ''],
    ['Zen', 'Autor do cadastro de monstros original', ''],
    ['Matthew James Taylor', 'Base das colunas dos temas clássicos', 'http://matthewjamestaylor.com'],
    ['Janilto Oliveira (Janiltojack)', 'Autor do Reino de Arthan (antes RPG Dynamax): tradução, personalização e direção do projeto', 'https://github.com/jackanilto'],
    ['Claude, da Anthropic', 'Programação das versões 4.0 a 5.0, a pedido de Janilto', ''],
    ['Huerta Tipográfica', 'Fontes Alegreya e Alegreya Sans', 'https://github.com/huertatipografica/Alegreya'],
    ['Lucide', 'Ícones', 'https://lucide.dev'],
];
require_once "templates/themes/{$setting->theme}/header.php";
echo '<section class="painel" style="max-width:760px"><h2>Quem fez este jogo</h2><dl>';
foreach ($who as $w) echo '<dt><b>' . ($w[2] ? '<a href="' . $w[2] . '" rel="noopener">' . $w[0] . '</a>' : $w[0]) . '</b></dt><dd style="margin:0 0 12px">' . $w[1] . '</dd>';
echo '</dl><h2>Licença</h2><p>O código pode ser usado, copiado e modificado livremente, sem fins comerciais, mantendo estes créditos e a mesma licença: <a rel="license" href="https://creativecommons.org/licenses/by-nc-sa/3.0/">Creative Commons BY-NC-SA 3.0</a>.</p><p><a class="btn" href="' . (isset($_SESSION['userid']) ? 'home.php' : 'index.php') . '">Voltar</a></p></section>';
require_once "templates/themes/{$setting->theme}/footer.php";
