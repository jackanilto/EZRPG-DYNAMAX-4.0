<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy.
/** Página inicial e login. */
require_once("lib.php");
define("PAGENAME", $lang['page_index']);

$error = 0;
$errormsg = "";
$username = str_in($_POST, 'username');
if (isset($_POST['login'])) {
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    // No máximo 8 senhas erradas a cada 10 minutos por IP.
    $fails = (int)$db->getone("select count(*) from `log_errors` where `time`>? and `msg` like ?", [time() - 600, 'Login recusado de ' . $ip . ' %']);
    $row = $username !== '' ? $db->row("select * from `players` where `username`=?", [$username]) : false;
    if ($username === '') $errormsg = $lang['error_enter_username'];
    elseif ($password === '') $errormsg = $lang['error_enter_password'];
    elseif ($fails >= 8) $errormsg = 'Muitas tentativas. Aguarde 10 minutos.';
    elseif (!$row || !password_ok($password, $row['password'])) {
        $errormsg = $lang['error_login'];
        errorlog('Login recusado de ' . $ip . ' para ' . e(mb_substr($username, 0, 40)), $db);
    }
    elseif ($row['ban'] >= time()) $errormsg = $lang['error_banned_username'];
    elseif ($setting->general_close_game === 'yes' && $row['gm_rank'] <= 20) $errormsg = $lang['error_game_closed'];
    else {
        if (password_needs_rehash($row['password'], PASSWORD_DEFAULT)) { // senha antiga: guarda no formato seguro
            $row['password'] = password_hash($password, PASSWORD_DEFAULT);
            $db->execute("update `players` set `password`=? where `id`=?", [$row['password'], (int)$row['id']]);
        }
        if ($setting->index_log_ip === 'yes') {
            $same = $db->execute("select `username` from `players` where (`ip`=? or `last_ip`=?) and `id`<>?", [$ip, $ip, (int)$row['id']])->all();
            if ($same) gmlog('Mesmo IP (' . e($ip) . ') que ' . e($row['username']) . ': ' . e(implode(', ', array_column($same, 'username'))), $db);
        }
        $db->execute("update `players` set `last_active`=?, `last_ip`=? where `id`=?", [time(), $ip, (int)$row['id']]);
        login_player($row);
        go('home.php');
    }
    $error = 1;
}
require_once("templates/themes/" . $setting->theme . "/header.php");
?>
<div class="entrada">
<section class="capa"><div class="fotos" aria-hidden="true"><img src="images/monsters/LobMan.jpg" alt=""><img src="images/monsters/aguia_fire.jpg" alt=""><img src="images/monsters/Crystal_lord.jpg" alt=""></div>
<div class="texto"><h1><?= brand('Bem-vindo(a) ao ') ?></h1>
<p>Prepare-se para uma jornada de batalhas, conquistas e glória. Cuidado: aqui os monstros aprendem como você luta.</p></div></section>
<section class="painel"><h2><?=$lang['keyword_login']?></h2><?php show_flash(); ?>
<?php if ($error) echo '<div class="aviso erro" role="alert">' . $errormsg . '</div>'; ?>
<form method="post" action="index.php" class="formulario">
<label><?=$lang['keyword_username']?><input type="text" name="username" autocomplete="username" required value="<?=e($username)?>"></label>
<label><?=$lang['keyword_password']?><input type="password" name="password" autocomplete="current-password" required></label>
<button class="btn cheio" name="login" value="1"><?=$lang['keyword_login']?></button>
</form>
<p><a href="forgot.php">Esqueci minha senha</a></p>
<p>Ainda não joga? <a href="register.php">Crie sua conta</a> e comece agora.</p></section>
</div>
<?php
require_once("templates/themes/" . $setting->theme . "/footer.php");
