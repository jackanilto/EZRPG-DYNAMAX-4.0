<?php
/** Tema, largura e colunas do jogo. */
include './lib.php';
define('PAGENAME', 'Tema e colunas');
need_rank(75);
$themes = array_map('basename', glob(__DIR__ . '/../templates/themes/*', GLOB_ONLYDIR));
$widths = ['1024x960' => 'Fixa, 1024 px', '800x600' => 'Fixa, 800 px', '100' => 'Tela inteira', '80' => '80% da tela', '60' => '60% da tela'];
$cols = ['3col-lsb' => '3 colunas, menu à esquerda', '3col-rsb' => '3 colunas, menu à direita', '2col-lsb' => '2 colunas, menu à esquerda', '2col-rsb' => '2 colunas, menu à direita', '1col-nsb' => '1 coluna, só o menu do topo'];
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $t = str_in($_POST, 'theme');
    $w = str_in($_POST, 'width');
    $c = str_in($_POST, 'cols');
    $av = str_in($_POST, 'avatar_side') === 'direita' ? 'direita' : 'esquerda';
    if (!in_array($t, $themes, true) || !isset($widths[$w], $cols[$c])) flash('Opção inválida.', false);
    else {
        foreach (['theme' => $t, 'width' => $w, 'layout' => $c . '-wohor.css', 'avatar_side' => $av] as $k => $v) $db->execute('update `settings` set `value`=? where `name`=?', [$v, $k]);
        flash('Aparência salva. <a href="../home.php">Ver o jogo</a>');
    }
    go('appearance.php');
}
$shot = function ($t) { return is_file(__DIR__ . "/../templates/themes/$t/images/screenshot.jpg") ? '../templates/themes/' . rawurlencode($t) . '/images/screenshot.jpg' : ''; };
include './header.php';
?>
<section class="caixa"><form method="post" action="appearance.php"><div class="campos" style="margin-top:0">
<?= field('theme', 'Tema', $setting->theme, ['type' => 'select', 'options' => array_combine($themes, $themes)]) ?>
<?= field('width', 'Largura', $setting->width, ['type' => 'select', 'options' => $widths, 'help' => 'Só nos temas clássicos. O Dynamax se ajusta sozinho.']) ?>
<?= field('cols', 'Colunas', substr($setting->layout, 0, 8), ['type' => 'select', 'options' => $cols]) ?>
<?= field('avatar_side', 'Lugar do avatar', $setting->avatar_side ?? 'esquerda', ['type' => 'select', 'options' => ['esquerda' => 'Acima do menu', 'direita' => 'Topo da coluna da direita'], 'help' => 'Com as poções em uso logo acima. Vale para o tema Dynamax.']) ?>
</div><div class="acoes"><button class="btn">Salvar aparência</button></div></form></section>
<?php if ($shot($setting->theme)): ?><section class="caixa"><h2>Tema atual: <?= e($setting->theme) ?></h2><p><img class="amostra" src="<?= e($shot($setting->theme)) ?>" alt="Imagem do tema <?= e($setting->theme) ?>"></p></section>
<?php endif; include './footer.php';
