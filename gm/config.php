<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy.
/** Nome e idioma do jogo. Os dados do banco só mudam direto no config.local.php. */
include './lib.php';
require_once __DIR__ . '/../lib/mailer.php';
require_once __DIR__ . '/../lib/cron_tasks.php';
define('PAGENAME', 'Nome, idioma e e-mail');
need_rank(90);
$file = __DIR__ . '/../config.local.php';
$langs = array_map(function ($f) { return basename($f, '.php'); }, glob(__DIR__ . '/../lib/languages/*.php'));

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $do = str_in($_POST, 'acao');
    if ($do === 'email') {
        $f = str_in($_POST, 'mail_from');
        $u = rtrim(str_in($_POST, 'site_url'), '/');
        if ($f !== '' && !filter_var($f, FILTER_VALIDATE_EMAIL)) flash('Esse remetente não é um e-mail válido.', false);
        elseif (!preg_match('#^https?://[^\s<>"]+$#', $u)) flash('O endereço do jogo precisa começar com http:// ou https://.', false);
        else {
            cron_setting($db, 'mail_from', $f);
            cron_setting($db, 'site_url', $u);
            flash('E-mail salvo.');
        }
        go('config.php');
    }
    if ($do === 'testar') {
        send_mail($player->email, 'Teste de e-mail', "Se você está lendo isto, o envio de e-mails do $config_name funciona.\n") ? flash('A hospedagem aceitou o e-mail de teste para <b>' . e($player->email) . '</b>. Confira se chegou, olhando também no spam.') : flash('O e-mail não saiu. Confira o remetente, ou se a hospedagem permite a função mail() do PHP.', false);
        go('config.php');
    }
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
<section class="caixa"><h2>E-mail</h2><p>Usado em <b>Esqueci minha senha</b>. Use um endereço do seu próprio domínio, que exista na hospedagem, para não cair no spam. Sem remetente, a recuperação fica desligada.</p><form method="post" action="config.php"><div class="campos">
<?= field('mail_from', 'Remetente', $setting->mail_from ?? '', ['type' => 'email', 'attr' => 'maxlength="190"']) ?>
<?= field('site_url', 'Endereço do jogo', ($setting->site_url ?? '') ?: game_url(), ['attr' => 'maxlength="190" required', 'help' => 'Vai nos links enviados por e-mail.']) ?>
</div><div class="acoes"><button class="btn" name="acao" value="email">Salvar e-mail</button><?php if (mail_ready()) echo ' <button class="btn claro" name="acao" value="testar">Enviar um teste para mim</button>'; ?></div></form></section>
<?php include './footer.php';
