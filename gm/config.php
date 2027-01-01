<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy.
/** Nome e idioma do jogo. Os dados do banco só mudam direto no config.local.php. */
include './lib.php';
define('PAGENAME', 'Nome e idioma');
need_rank(90);
$file = __DIR__ . '/../config.local.php';
$langs = array_map(function ($f) { return basename($f, '.php'); }, glob(__DIR__ . '/../lib/languages/*.php'));

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $name = mb_substr(str_in($_POST, 'config_name'), 0, 60);
    $lg = str_in($_POST, 'config_language');
    if ($name === '' || !in_array($lg, $langs, true)) flash('Preencha o nome do jogo.', false);
    else {
        $out = "<?php\n// Criado pelo install.php. Não envie este arquivo ao GitHub.\n";
        foreach (['config_server' => $config_server, 'config_database' => $config_database, 'config_username' => $config_username, 'config_password' => $config_password, 'secret_key' => $secret_key, 'config_language' => $lg, 'config_name' => $name] as $k => $v) $out .= "\$$k = " . var_export($v, true) . ";\n";
        @file_put_contents($file, $out, LOCK_EX) ? flash('Configuração salva.') : flash('Não consegui gravar config.local.php. Confira a permissão do arquivo.', false);
        if (function_exists('opcache_invalidate')) @opcache_invalidate($file, true);
    }
    go('config.php');
}
include './header.php';
?>
<section class="caixa"><form method="post" action="config.php"><div class="campos" style="margin-top:0">
<?= field('config_name', 'Nome do jogo', $config_name, ['attr' => 'maxlength="60" required']) ?>
<?= field('config_language', 'Idioma', $config_language, ['type' => 'select', 'options' => array_replace(array_combine($langs, $langs), array_intersect_key(['pt_br' => 'Português', 'en' => 'Inglês'], array_flip($langs)))]) ?>
</div><div class="acoes"><button class="btn">Salvar</button></div></form></section>
<?php include './footer.php';
