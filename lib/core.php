<?php
/** Base comum do jogo (lib.php) e do painel (gm/lib.php). */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/database.php';

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL & ~E_DEPRECATED);
date_default_timezone_set('America/Sao_Paulo');
if (!defined('BASE')) define('BASE', '');

set_exception_handler(function ($e) {
    error_log('[RPG] ' . $e->getMessage() . ' em ' . $e->getFile() . ':' . $e->getLine());
    while (ob_get_level() > 0) ob_end_clean();
    http_response_code(500);
    echo '<meta charset="utf-8"><div style="font-family:sans-serif;max-width:520px;margin:60px auto">'
       . '<h2>Algo deu errado</h2><p>O erro foi registrado. Tente de novo em instantes.</p><p><a href="'
       . BASE . 'index.php">Voltar ao início</a></p></div>';
});

if ($config_database === '') {
    header('Location: ' . BASE . 'install.php');
    exit;
}

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'path'     => '/',
]);
session_start();
if (!headers_sent()) {
    header('Content-Type: text/html; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
}

$db = new GameDB($config_server, $config_username, $config_password, $config_database);

// Idioma: o inglês é a base; a tradução cobre por cima.
require __DIR__ . '/languages/en.php';
require_once __DIR__ . '/potions.php';
require_once __DIR__ . '/equipment.php';
require_once __DIR__ . '/work.php';
require_once __DIR__ . '/forge.php';
require_once __DIR__ . '/quests.php';
$__lang = __DIR__ . '/languages/' . basename($config_language) . '.php';
if ($config_language !== 'en' && is_file($__lang)) require $__lang;

// IP real da conexão. X-Forwarded-For pode ser forjado pelo visitante, então não é usado.
$ip = $_SERVER['REMOTE_ADDR'] ?? '';

/** Escapa texto para HTML. */
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function getSettings($db)
{
    $s = new stdClass();
    foreach ($db->execute('select `name`, `value` from `settings`')->all() as $r) $s->{$r['name']} = $r['value'];
    return $s;
}
$setting = getSettings($db);
if ((int)($setting->db_version ?? 0) < 58) {
    require_once __DIR__ . '/upgrade.php';
    upgrade_db($db);
    $setting->db_version = DB_VERSION;
}
if (!isset($setting->ui_version)) { // primeira visita depois de atualizar: liga o visual novo uma única vez
    $db->execute("insert ignore into `settings` (`name`,`value`) values ('ui_version','5')");
    $db->execute("update `settings` set `value`='Dynamax' where `name`='theme'");
    $setting->theme = 'Dynamax';
}

/* ---------- Proteção contra requisições forjadas (CSRF) ---------- */

function csrf_token()
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}

/** Links antigos que alteram dados por GET. Recebem o código automaticamente. */
const CSRF_LINKS = '(?:act=(?:delete|unban|clear)|[?&]delete=|page=(?:sticky_th|lock_th|delete_th|delete_rep)\b)';

function csrf_guard()
{
    $sent = null;
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $sent = $_POST['csrf'] ?? '';
        unset($_POST['csrf']);
    } elseif (preg_match('/' . CSRF_LINKS . '/', '?' . ($_SERVER['QUERY_STRING'] ?? ''))) {
        $sent = $_GET['csrf'] ?? '';
    }
    if ($sent !== null && (!is_string($sent) || !hash_equals(csrf_token(), $sent))) {
        http_response_code(403);
        exit('<meta charset="utf-8">Página expirada. <a href="' . BASE . 'index.php">Voltar</a> e tentar de novo.');
    }
}
csrf_guard();

/** Coloca o código de segurança em todo formulário POST e nos links acima. */
ob_start(function ($html) {
    $t = csrf_token();
    $html = preg_replace('/<form\b(?=[^>]*\bmethod\s*=\s*["\']?post)[^>]*>/i', '$0<input type="hidden" name="csrf" value="' . $t . '">', $html);
    return preg_replace('/((?:href=["\']|location\.href=\'|confirmPostDelete\(\')[^"\'#]*' . CSRF_LINKS . '[^"\'#]*)/i', '$1&csrf=' . $t, $html);
});

/* ---------- Sessão ---------- */

function session_seal($id, $password)
{
    global $secret_key;
    return hash_hmac('sha256', $id . '|' . $password, $secret_key);
}

function login_player($row)
{
    session_regenerate_id(true);
    $_SESSION['userid'] = (int)$row['id'];
    $_SESSION['hash'] = session_seal($row['id'], $row['password']);
}

function kick()
{
    session_unset();
    session_destroy();
    header('Location: ' . BASE . 'index.php');
    exit;
}

/** Devolve o jogador logado, ou manda para o login. */
function check_user($secret_key, $db, $unused = null)
{
    global $setting;
    if ((int)($setting->cron_last_diario ?? 0) < strtotime('today')) {
        require_once __DIR__ . '/cron_tasks.php';
        daily_if_due($db);
        $setting->cron_last_diario = time();
    }
    expire_buffs($db);
    if (!isset($_SESSION['userid'], $_SESSION['hash'])) {
        header('Location: ' . BASE . 'index.php');
        exit;
    }
    $row = $db->row('select * from `players` where `id`=?', [(int)$_SESSION['userid']]);
    if (!$row || !hash_equals(session_seal($row['id'], $row['password']), (string)$_SESSION['hash'])) kick();
    $user = (object)$row;
    if ($user->ban >= time()) kick();
    if (($setting->general_close_game ?? 'no') === 'yes' && $user->gm_rank <= 20) kick();
    $db->execute('update `players` set `last_active`=? where `id`=?', [time(), (int)$user->id]);
    return $user;
}

/** Aceita a senha nova (bcrypt) ou a antiga (sha1). */
function password_ok($typed, $stored)
{
    if (preg_match('/^[0-9a-f]{40}$/', $stored)) return hash_equals($stored, sha1($typed));
    return password_verify($typed, $stored);
}

/* ---------- Registros ---------- */

function addlog($id, $msg, $full = '')
{
    global $db;
    $db->autoexecute('user_log', ['player_id' => (int)$id, 'msg' => $msg, 'full_msg' => is_string($full) ? $full : '', 'time' => time()]);
}
function errorlog($msg, $db) { $db->autoexecute('log_errors', ['msg' => $msg, 'time' => time()]); }
function gmlog($msg, $db) { $db->autoexecute('log_gm', ['msg' => $msg, 'time' => time()]); }

/* ---------- Avisos entre páginas ---------- */

function flash($msg, $ok = true) { $_SESSION['flash'][] = [$ok, $msg]; }
function go($url) { header('Location: ' . $url); exit; }
function show_flash()
{
    foreach ($_SESSION['flash'] ?? [] as $f) echo '<div class="aviso ' . ($f[0] ? 'ok' : 'erro') . '">' . $f[1] . "</div>\n";
    unset($_SESSION['flash']);
}

/** Lê um inteiro positivo de um formulário; qualquer outra coisa vira 0. */
function posint($v) { return is_string($v) && preg_match('/^\d{1,9}$/', trim($v)) ? (int)trim($v) : 0; }

/** Lê um texto de $_GET/$_POST com segurança. */
function str_in($arr, $key) { return isset($arr[$key]) && is_string($arr[$key]) ? trim($arr[$key]) : ''; }

/** Experiência necessária para passar do nível informado. */
function exp_needed($level) { return $level <= 1 ? 50 : $level * 70 - 20; }

/** Soma experiência e sobe de nível quantas vezes for preciso. */
function gain_exp($db, $id, $exp)
{
    $p = $db->row('select `level`,`exp`,`maxexp`,`maxhp`,`stat_points` from `players` where `id`=? for update', [(int)$id]);
    $up = 0;
    $p['exp'] += $exp;
    while ($p['exp'] >= $p['maxexp']) {
        $p['exp'] -= $p['maxexp'];
        $p['level']++;
        $p['maxexp'] = exp_needed($p['level']);
        $p['maxhp'] += 30;
        $p['stat_points'] += 3;
        $up++;
    }
    $db->execute('update `players` set `level`=?,`exp`=?,`maxexp`=?,`maxhp`=?,`stat_points`=?' . ($up ? ',`hp`=`maxhp`' : '') . ' where `id`=?',
        [$p['level'], $p['exp'], $p['maxexp'], $p['maxhp'], $p['stat_points'], (int)$id]);
    return $up;
}

