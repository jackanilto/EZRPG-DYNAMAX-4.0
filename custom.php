<?php
/** Minha conta: avatar, nome, senha, e-mail, assinatura e gênero. */
require_once 'lib.php';
define('PAGENAME', $lang['page_custom']);
$player = check_user($secret_key, $db);
$id = (int)$player->id;

/** Recria a imagem do zero em 200x200: descarta qualquer código escondido no arquivo. */
function save_avatar(array $f, int $id): array
{
    if (($f['error'] ?? 4) !== UPLOAD_ERR_OK) return [false, 'O envio da imagem falhou.'];
    if ($f['size'] > 2 * 1024 * 1024) return [false, 'A imagem deve ter no máximo 2 MB.'];
    $i = @getimagesize($f['tmp_name']);
    if (!$i || !in_array($i[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF], true) || $i[0] * $i[1] > 25000000) return [false, 'Envie uma imagem JPG, PNG ou GIF.'];
    if (!function_exists('imagecreatefromstring')) return [false, 'O servidor está sem a extensão GD do PHP.'];
    $src = @imagecreatefromstring(file_get_contents($f['tmp_name']));
    if (!$src) return [false, 'Não consegui ler essa imagem.'];
    $s = min($i[0], $i[1]);
    $dst = imagecreatetruecolor(200, 200);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    imagecopyresampled($dst, $src, 0, 0, intdiv($i[0] - $s, 2), intdiv($i[1] - $s, 2), 200, 200, $s, $s);
    $name = 'u' . $id . '_' . time() . '.jpg';
    return imagejpeg($dst, __DIR__ . '/images/avatars/' . $name, 88) ? [true, $name] : [false, 'A pasta images/avatars não permite gravação.'];
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $what = str_in($_POST, 'campo');
    $pw = isset($_POST['atual']) && is_string($_POST['atual']) ? $_POST['atual'] : '';
    $set = function ($col, $v) use ($db, $id) { $db->execute("update `players` set `$col`=? where `id`=?", [$v, $id]); };
    $err = '';
    if (in_array($what, ['nome', 'email', 'senha'], true) && !password_ok($pw, $player->password)) $err = 'A senha atual está errada.';
    elseif ($what === 'avatar') {
        [$ok, $r] = save_avatar($_FILES['userfile'] ?? [], $id);
        if ($ok) {
            if (preg_match('/^u' . $id . '_\d+\.jpg$/', $player->avatar)) @unlink(__DIR__ . '/images/avatars/' . $player->avatar);
            $set('avatar', $r);
        } else $err = $r;
    } elseif ($what === 'nome') {
        $v = str_in($_POST, 'valor');
        if (!preg_match('/^[-_a-zA-Z0-9]{3,30}$/', $v)) $err = $lang['error_char_username'];
        elseif ($db->getone('select `id` from `players` where `username`=? and `id`<>?', [$v, $id])) $err = $lang['error_username_taken'];
        else {
            $set('username', $v);
            $db->execute("update `market` set `seller`=? where `seller_id`=? and `sold`='f'", [$v, $id]);
        }
    } elseif ($what === 'email') {
        $v = str_in($_POST, 'valor');
        if (!filter_var($v, FILTER_VALIDATE_EMAIL) || strlen($v) > 190) $err = $lang['error_email_format'];
        elseif ($db->getone('select `id` from `players` where `email`=? and `id`<>?', [$v, $id])) $err = $lang['error_email_taken'];
        else $set('email', $v);
    } elseif ($what === 'senha') {
        $v = isset($_POST['valor']) && is_string($_POST['valor']) ? $_POST['valor'] : '';
        if (strlen($v) < 8) $err = $lang['error_short_password'];
        elseif ($v !== ($_POST['valor2'] ?? null)) $err = $lang['error_verify_password'];
        else {
            $h = password_hash($v, PASSWORD_DEFAULT);
            $set('password', $h);
            login_player(['id' => $id, 'password' => $h]); // as outras sessões abertas caem
        }
    } elseif ($what === 'perfil') {
        $set('sig', mb_substr(str_in($_POST, 'sig'), 0, 200));
        $set('gender', in_array(str_in($_POST, 'gender'), ['Male', 'Female', '?'], true) ? str_in($_POST, 'gender') : '?');
    }
    $err ? flash($err, false) : flash('Alteração salva.');
    go('custom.php');
}
$pass = '<p><label>Senha atual<br><input type="password" name="atual" autocomplete="current-password"></label></p>';
page_top();
?>
<div class="linha">
<fieldset><legend><b>Avatar</b></legend><img src="<?= avatar_url($player->avatar) ?>" width="80" height="80" alt="">
<form method="post" action="custom.php" enctype="multipart/form-data"><input type="hidden" name="campo" value="avatar"><p><label>JPG, PNG ou GIF de até 2 MB<br><input type="file" name="userfile" accept="image/jpeg,image/png,image/gif"></label></p><button class="btn">Enviar</button></form></fieldset>
<fieldset><legend><b>Perfil</b></legend><form method="post" action="custom.php"><input type="hidden" name="campo" value="perfil"><p><label>Assinatura<br><textarea name="sig" rows="3" maxlength="200" style="width:95%"><?= e($player->sig) ?></textarea></label></p><p><label>Gênero <select name="gender"><?php foreach (['?' => 'Não informar', 'Male' => 'Masculino', 'Female' => 'Feminino'] as $k => $t) echo "<option value=\"$k\"" . ($player->gender === $k ? ' selected' : '') . ">$t</option>"; ?></select></label></p><button class="btn">Salvar</button></form></fieldset>
</div><div class="linha">
<fieldset><legend><b>Nome</b></legend><form method="post" action="custom.php"><input type="hidden" name="campo" value="nome"><p><label>Novo nome<br><input type="text" name="valor" maxlength="30" value="<?= e($player->username) ?>"></label></p><?= $pass ?><button class="btn">Mudar nome</button></form></fieldset>
<fieldset><legend><b>E-mail</b></legend><form method="post" action="custom.php"><input type="hidden" name="campo" value="email"><p><label>Novo e-mail<br><input type="email" name="valor" value="<?= e($player->email) ?>"></label></p><?= $pass ?><button class="btn">Mudar e-mail</button></form></fieldset>
<fieldset><legend><b>Senha</b></legend><form method="post" action="custom.php"><input type="hidden" name="campo" value="senha"><p><label>Nova senha<br><input type="password" name="valor" autocomplete="new-password"></label></p><p><label>Repita a nova senha<br><input type="password" name="valor2" autocomplete="new-password"></label></p><?= $pass ?><button class="btn">Mudar senha</button></form></fieldset>
</div>
<?php page_bottom();
