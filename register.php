<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy.
/** Cadastro de jogador. */
require_once 'lib.php';
define('PAGENAME', $lang['page_register']);
$head = "templates/themes/{$setting->theme}/header.php";
$foot = "templates/themes/{$setting->theme}/footer.php";

if ($setting->register_status === 'closed') {
    require_once $head;
    echo 'O cadastro está fechado no momento.';
    require_once $foot;
    exit;
}
$err = [];
$u = str_in($_POST, 'username');
$m = str_in($_POST, 'email');
if (isset($_POST['register'])) {
    $p = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    if ($u === '') $err['u'] = $lang['error_enter_username'];
    elseif (strlen($u) < 3 || strlen($u) > 30) $err['u'] = $lang['error_short_username'];
    elseif (!preg_match('/^[-_a-zA-Z0-9]+$/', $u)) $err['u'] = $lang['error_char_username'];
    elseif ($db->getone('select `id` from `players` where `username`=?', [$u])) $err['u'] = $lang['error_username_taken'];
    if ($p === '') $err['p'] = $lang['error_enter_password'];
    elseif (strlen($p) < 8) $err['p'] = $lang['error_short_password'];
    elseif ($p !== ($_POST['password2'] ?? null)) $err['p'] = $lang['error_verify_password'];
    if (!filter_var($m, FILTER_VALIDATE_EMAIL) || strlen($m) > 190) $err['m'] = $lang['error_email_format'];
    elseif ($db->getone('select `id` from `players` where `email`=?', [$m])) $err['m'] = $lang['error_email_taken'];
    if ($db->getone('select `id` from `players` where `ip`=? and `ban`>=?', [$ip, time()])) $err['ip'] = $lang['error_banned_ip'];
    // Robôs preenchem o campo escondido e enviam rápido demais.
    if (str_in($_POST, 'site') !== '' || time() - (int)($_SESSION['register_at'] ?? time()) < 3) $err['ip'] = 'Não deu para confirmar o cadastro. Espere alguns segundos e tente de novo.';
    elseif (!$err && (int)$db->getone('select count(*) from `players` where `ip`=? and `registered`>?', [$ip, time() - 86400]) >= max(1, (int)($setting->register_ip_day ?? 5))) $err['ip'] = 'Muitas contas foram criadas nesta conexão hoje. Tente de novo amanhã.';
    if (!$err) {
        $db->autoexecute('players', ['username' => $u, 'password' => password_hash($p, PASSWORD_DEFAULT), 'email' => $m, 'registered' => time(), 'last_active' => time(), 'ip' => $ip, 'last_ip' => $ip]);
        require_once $head;
        echo '<div class="aviso ok">' . $lang['msg_registered'] . '</div><p><a class="btn" href="index.php">' . $lang['keyword_login'] . '</a></p>';
        require_once $foot;
        exit;
    }
}
if (!isset($_SESSION['register_at'])) $_SESSION['register_at'] = time();
$show = function ($k) use ($err) { return isset($err[$k]) ? '<div class="aviso erro">' . $err[$k] . '</div>' : ''; };
require_once $head;
?>
<section class="painel"><h2><?= $lang['keyword_register'] ?></h2><?= $show('ip') ?>
<form method="post" action="register.php" class="formulario">
<?= $show('u') ?><label><?= $lang['keyword_username'] ?><input type="text" name="username" maxlength="30" autocomplete="username" required value="<?= e($u) ?>"><small><?= $lang['msg_characters'] ?></small></label>
<?= $show('m') ?><label><?= $lang['keyword_email'] ?><input type="email" name="email" autocomplete="email" required value="<?= e($m) ?>"></label>
<?= $show('p') ?><label><?= $lang['keyword_password'] ?><input type="password" name="password" autocomplete="new-password" required><small>Mínimo de 8 caracteres</small></label>
<label><?= $lang['keyword_verify_pass'] ?><input type="password" name="password2" autocomplete="new-password" required></label>
<div class="fora" aria-hidden="true"><label>Não preencha<input type="text" name="site" tabindex="-1" autocomplete="off"></label></div>
<button class="btn cheio" name="register" value="1"><?= $lang['keyword_register'] ?></button>
</form><p>Já tem conta? <a href="index.php">Entrar</a></p></section>
<?php require_once $foot;
