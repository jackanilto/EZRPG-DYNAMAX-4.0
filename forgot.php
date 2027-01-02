<?php
/** Esqueci minha senha: pede o link por e-mail e, com ele, cria a senha nova. */
require_once 'lib.php';
require_once 'lib/mailer.php';
define('PAGENAME', 'Recuperar senha');
header('Referrer-Policy: no-referrer'); // o código do link não pode vazar para outros sites
$token = isset($_REQUEST['t']) && is_string($_REQUEST['t']) && preg_match('/^[0-9a-f]{64}$/', $_REQUEST['t']) ? $_REQUEST['t'] : '';
// O banco guarda só o resumo do código: quem ler a tabela não consegue usar os links.
$valid = function ($lock = '') use ($db, $token) { return $token ? $db->row('select r.*, p.`username` from `password_resets` r join `players` p on p.`id`=r.`player_id` where r.`token`=? and r.`used`=0 and r.`created`>?' . $lock, [hash('sha256', $token), time() - 3600]) : false; };
$err = '';
$sent = false;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if ($token) {
        $a = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        if (strlen($a) < 8) $err = $lang['error_short_password'];
        elseif ($a !== ($_POST['password2'] ?? null)) $err = $lang['error_verify_password'];
        else {
            $ok = $db->transaction(function ($db) use ($valid, $a) {
                if (!$r = $valid(' for update')) return false;
                $db->execute('update `players` set `password`=? where `id`=?', [password_hash($a, PASSWORD_DEFAULT), (int)$r['player_id']]);
                $db->execute('update `password_resets` set `used`=1 where `player_id`=?', [(int)$r['player_id']]);
                return true;
            });
            if ($ok) {
                flash('Senha trocada. Entre com a senha nova.');
                go('index.php');
            }
        }
    } else {
        $m = str_in($_POST, 'email');
        if (!filter_var($m, FILTER_VALIDATE_EMAIL)) $err = $lang['error_email_format'];
        else {
            $sent = true; // a resposta é a mesma, exista a conta ou não
            $db->execute('delete from `password_resets` where `created`<?', [time() - 86400]);
            $p = $db->row('select `id`,`username`,`email` from `players` where `email`=? and `ban`<?', [$m, time()]);
            $few = (int)$db->getone('select count(*) from `password_resets` where `ip`=? and `created`>?', [$ip, time() - 3600]) < 5;
            if ($p && $few && mail_ready() && !$db->getone('select 1 from `password_resets` where `player_id`=? and `created`>?', [(int)$p['id'], time() - 300])) {
                $t = bin2hex(random_bytes(32));
                $db->autoexecute('password_resets', ['player_id' => (int)$p['id'], 'token' => hash('sha256', $t), 'ip' => $ip, 'created' => time()]);
                $url = rtrim($setting->site_url, '/') . '/forgot.php?t=' . $t;
                if (!send_mail($p['email'], 'Criar uma nova senha', "Olá, {$p['username']}!\n\nPara criar uma senha nova no $config_name, abra este endereço em até 1 hora:\n\n$url\n\nSe não foi você que pediu, ignore este e-mail. Sua senha continua a mesma.\n")) errorlog('O e-mail de recuperação de senha não saiu. Confira o envio em Painel > Nome, idioma e e-mail.', $db);
            }
        }
    }
}
require_once "templates/themes/{$setting->theme}/header.php";
echo '<section class="painel"><h2>Recuperar senha</h2>' . ($err ? '<div class="aviso erro">' . $err . '</div>' : '');
if ($token && ($r = $valid())) { ?>
<p>Criando uma senha nova para <b><?= e($r['username']) ?></b>.</p>
<form method="post" action="forgot.php" class="formulario"><input type="hidden" name="t" value="<?= $token ?>">
<label>Senha nova<input type="password" name="password" autocomplete="new-password" minlength="8" required><small>Mínimo de 8 caracteres</small></label>
<label>Repita a senha<input type="password" name="password2" autocomplete="new-password" required></label>
<button class="btn cheio">Trocar a senha</button></form>
<?php } elseif ($token) { ?>
<p>Esse link já foi usado ou passou de 1 hora.</p><p><a class="btn" href="forgot.php">Pedir outro link</a></p>
<?php } elseif (!mail_ready()) { ?>
<p>A recuperação por e-mail ainda não foi ligada neste jogo. Peça uma senha nova ao administrador.</p>
<?php } elseif ($sent) { ?>
<p>Se existe uma conta com esse e-mail, o link chega em alguns minutos. Olhe também no spam.</p>
<?php } else { ?>
<form method="post" action="forgot.php" class="formulario"><label>E-mail da sua conta<input type="email" name="email" autocomplete="email" required></label><button class="btn cheio">Enviar o link</button></form>
<?php }
echo '<p><a href="index.php">Voltar para a entrada</a></p></section>';
require_once "templates/themes/{$setting->theme}/footer.php";
