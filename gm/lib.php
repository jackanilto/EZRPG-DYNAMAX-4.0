<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy.
/** Base do painel. Só entra quem tem gm_rank acima de 20. */
define('BASE', '../');
require_once __DIR__ . '/../lib/core.php';
require_once __DIR__ . '/../lib/functions.php';
chdir(__DIR__);

function check_permissions($player, $rank)
{
    return $player->gm_rank < $rank ? 0 : 1;
}

/** Interrompe a página se o administrador não tiver nível suficiente. */
function need_rank($rank)
{
    global $player, $lang, $db, $setting, $config_name;
    if (check_permissions($player, $rank)) return;
    include './header.php';
    echo 'Seu nível de administrador não permite abrir esta página.';
    include './footer.php';
    exit;
}

$player = check_user($secret_key, $db);
if (!check_permissions($player, 21)) {
    header('Location: ../home.php');
    exit;
}

/* ---------- Peças das páginas ---------- */

/** Campo de formulário com rótulo e explicação. $o: type, help, options, min, max, attr */
function field($name, $label, $value, array $o = [])
{
    $id = 'f_' . preg_replace('/\W/', '_', $name) . ($o['id'] ?? '');
    $type = $o['type'] ?? 'text';
    $attr = ' id="' . $id . '" name="' . e($name) . '"' . (isset($o['attr']) ? ' ' . $o['attr'] : '');
    $h = '<div class="campo' . (!empty($o['wide']) ? ' largo' : '') . '"><label for="' . $id . '">' . $label . '</label>';
    if ($type === 'select') {
        $h .= "<select$attr>";
        foreach ($o['options'] as $k => $t) $h .= '<option value="' . e($k) . '"' . ((string)$k === (string)$value ? ' selected' : '') . '>' . e($t) . '</option>';
        $h .= '</select>';
    } elseif ($type === 'textarea') {
        $h .= "<textarea rows=\"3\"$attr>" . e($value) . '</textarea>';
    } else {
        foreach (['min', 'max'] as $k) if (isset($o[$k])) $attr .= " $k=\"{$o[$k]}\"";
        $h .= "<input type=\"$type\"$attr value=\"" . e($value) . '">';
    }
    return $h . (isset($o['help']) ? '<small>' . $o['help'] . '</small>' : '') . '</div>';
}

/** Informação que só pode ser lida. */
function info($label, $value)
{
    return '<div class="campo"><span class="rotulo">' . $label . '</span><output>' . ($value === '' ? '&ndash;' : $value) . '</output></div>';
}

function when($t) { return $t > 0 ? date('d/m/Y H:i', (int)$t) : 'Nunca'; }

/** Dias que faltam de uma suspensão (0 = livre). */
function days_left($until) { return $until > time() ? (int)ceil(($until - time()) / 86400) : 0; }

/** Endereço da raiz do jogo, como o navegador o vê agora. */
function game_url()
{
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $host = preg_match('/^[a-z0-9.\-]+(:\d+)?$|^\[[0-9a-f:]+\](:\d+)?$/i', $_SERVER['HTTP_HOST'] ?? '') ? $_SERVER['HTTP_HOST'] : 'localhost';
    $dir = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME']))), '/');
    return ($https ? 'https://' : 'http://') . $host . implode('/', array_map('rawurlencode', explode('/', $dir)));
}
