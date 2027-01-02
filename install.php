<?php
/**
 * Instalador e atualizador do Reino de Arthan. Abra no navegador uma única vez.
 * Depois de concluir ele cria config.local.php e se tranca sozinho.
 */
ini_set('display_errors', '0');
header('Content-Type: text/html; charset=utf-8');
$local = __DIR__ . '/config.local.php';
$h = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
$in = function ($k, $d = '') { return isset($_POST[$k]) && is_string($_POST[$k]) ? trim($_POST[$k]) : $d; };
$err = '';
$done = null;
$locked = is_file($local);

if (!$locked && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    require __DIR__ . '/lib/database.php';
    require __DIR__ . '/lib/migrate.php';
    try {
        if (!is_writable(__DIR__)) throw new RuntimeException('A pasta do jogo não permite gravação. Ajuste a permissão dela e tente de novo.');
        try {
            $db = new GameDB($in('server', 'localhost'), $in('user'), (string)($_POST['pass'] ?? ''), $in('base'));
        } catch (mysqli_sql_exception $e) {
            throw new RuntimeException('Não consegui conectar ao banco. Confira servidor, banco, usuário e senha.');
        }
        $u = $in('admin');
        $p = (string)($_POST['adminpass'] ?? '');
        if ($u !== '' || $p !== '') {
            if (!preg_match('/^[-_a-zA-Z0-9]{3,30}$/', $u)) throw new RuntimeException('O nome do administrador deve ter de 3 a 30 letras, números, - ou _.');
            if (strlen($p) < 8) throw new RuntimeException('A senha do administrador deve ter pelo menos 8 caracteres.');
        }
        $done = migrate($db);
        $gms = (int)$db->getone('select count(*) from `players` where `gm_rank`>=90');
        if ($u !== '') {
            $hash = password_hash($p, PASSWORD_DEFAULT);
            $id = $db->getone('select `id` from `players` where `username`=?', [$u]);
            if ($id) {
                $db->execute('update `players` set `password`=?,`gm_rank`=100,`ban`=0 where `id`=?', [$hash, $id]);
            } else {
                $db->autoexecute('players', ['username' => $u, 'password' => $hash, 'email' => $in('email'), 'gm_rank' => 100, 'registered' => time(), 'last_active' => time()]);
            }
            $done[] = "Administrador $u pronto";
        } elseif (!$gms) {
            throw new RuntimeException('Preencha o nome e a senha do administrador: o banco ainda não tem nenhum.');
        }
        $cfg = "<?php\n// Criado pelo install.php. Não envie este arquivo ao GitHub.\n";
        foreach (['config_server' => $in('server', 'localhost'), 'config_database' => $in('base'), 'config_username' => $in('user'),
                  'config_password' => (string)($_POST['pass'] ?? ''), 'secret_key' => bin2hex(random_bytes(32)),
                  'config_language' => 'pt_br', 'config_name' => $in('game', 'Reino de Arthan')] as $k => $v) {
            $cfg .= "\$$k = " . var_export($v, true) . ";\n";
        }
        if (file_put_contents($local, $cfg, LOCK_EX) === false) throw new RuntimeException('Não consegui gravar config.local.php.');
        @chmod($local, 0640);
    } catch (RuntimeException $e) {
        $err = $e instanceof mysqli_sql_exception ? 'Erro no banco: ' . $e->getMessage() : $e->getMessage();
        $done = null;
    } catch (Throwable $e) {
        $err = 'Erro inesperado: ' . $e->getMessage();
        $done = null;
    }
}
?><!DOCTYPE html>
<html lang="pt-br"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Instalação do Reino de Arthan</title>
<style>
body{font:15px/1.5 Tahoma,Verdana,sans-serif;background:#eff2f3;color:#333;margin:0;padding:24px}
main{max-width:520px;margin:auto;background:#fff;border:1px solid #dfdfdf;border-radius:8px;padding:24px}
h1{font-size:22px;margin:0 0 8px}h2{font-size:16px;margin:24px 0 4px}
label{display:block;margin:12px 0 2px;font-weight:bold}input{width:100%;box-sizing:border-box;padding:9px;border:1px solid #bbb;border-radius:4px;font:inherit}
button{margin-top:20px;padding:11px 20px;border:0;border-radius:4px;background:#2c68a6;color:#fff;font:inherit;font-weight:bold;cursor:pointer}
small{color:#666}.erro{background:#fdecea;color:#8a1f11;padding:10px 12px;border-radius:4px;margin:12px 0}ul{padding-left:20px}
</style></head><body><main>
<?php if ($locked): ?>
<h1>O jogo já está instalado</h1>
<p>Para rodar o instalador de novo, apague o arquivo <b>config.local.php</b> da pasta do jogo.</p><p><a href="index.php">Ir para o jogo</a></p>
<?php elseif ($done !== null): ?>
<h1>Tudo pronto</h1><p>Por segurança, apague o arquivo <b>install.php</b> do servidor.</p>
<p><a href="index.php">Entrar no jogo</a></p><details><summary>O que foi feito (<?= count($done) ?>)</summary><ul><?php foreach ($done as $d) echo '<li>' . $h($d) . '</li>'; ?></ul></details>
<?php else: ?>
<h1>Instalação do Reino de Arthan</h1>
<p>Serve para instalar do zero ou atualizar um jogo existente. <b>Se já tem jogadores, faça um backup do banco antes.</b></p>
<?php if ($err) echo '<div class="erro">' . $h($err) . '</div>'; ?>
<form method="post">
<h2>Banco de dados</h2>
<label for="server">Servidor</label><input id="server" name="server" value="<?= $h($in('server', 'localhost')) ?>">
<label for="base">Nome do banco</label><input id="base" name="base" required value="<?= $h($in('base')) ?>">
<label for="user">Usuário do banco</label><input id="user" name="user" required value="<?= $h($in('user')) ?>">
<label for="pass">Senha do banco</label><input id="pass" name="pass" type="password" autocomplete="off">
<h2>Jogo</h2>
<label for="game">Nome do jogo</label><input id="game" name="game" value="<?= $h($in('game', 'Reino de Arthan')) ?>">
<h2>Administrador</h2>
<small>Ao atualizar um jogo que já tem administrador, pode deixar em branco. Se o nome já existir, a senha dele será trocada.</small>
<label for="admin">Nome</label><input id="admin" name="admin" value="<?= $h($in('admin')) ?>">
<label for="email">E-mail</label><input id="email" name="email" type="email" value="<?= $h($in('email')) ?>">
<label for="adminpass">Senha (mínimo 8 caracteres)</label><input id="adminpass" name="adminpass" type="password" autocomplete="new-password">
<button>Instalar ou atualizar</button>
</form>
<?php endif; ?>
</main></body></html>
