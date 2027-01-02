<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy.
/** Funções das páginas do jogo. As de sessão e segurança estão em core.php. */

function unread_messages($id, $db)
{
    return (int)$db->getone("select count(*) from `mail` where `to`=? and `status`='unread'", [(int)$id]);
}

function unread_log($id, $db)
{
    return (int)$db->getone("select count(*) from `user_log` where `player_id`=? and `status`='unread'", [(int)$id]);
}

/** Inclui os módulos (addins) de uma posição da página. */
function insert_addins($position, &$player, &$setting, &$lang, &$db, $skip = [])
{
    foreach ($db->execute('select * from `addins` where `position`=? order by `ord`', [(int)$position])->all() as $addin) {
        if (in_array($addin['link'], $skip, true)) continue;
        $file = __DIR__ . '/../addins/' . basename($addin['link']);
        if (is_file($file) && substr($file, -4) === '.php') include $file;
    }
}

/**
 * Contador ao lado dos links do menu. Antes o texto do banco era executado
 * como PHP (eval); agora só estes dois contadores são reconhecidos.
 */
function link_badge($addin, $player, $db)
{
    if (strpos($addin, 'unread_log') !== false) return '[' . unread_log($player->id, $db) . ']';
    if (strpos($addin, 'unread_messages') !== false) return '[' . unread_messages($player->id, $db) . ']';
    return strpos($addin, '<?') === false ? e($addin) : '';
}

function player_name($id, $db)
{
    return (string)$db->getone('select `username` from `players` where `id`=?', [(int)$id]);
}

function avatar_url($avatar)
{
    $f = basename((string)$avatar);
    return 'images/avatars/' . ($f !== '' && is_file(__DIR__ . '/../images/avatars/' . $f) ? rawurlencode($f) : 'default.jpg');
}

function monster_img($path)
{
    $path = (string)$path;
    if ($path !== '' && strpos($path, '/') === false) $path = 'images/monsters/' . $path;
    if (!is_file(__DIR__ . '/../' . $path)) $path = 'images/monsters/' . basename($path); // pasta antiga images/monster
    return basename($path) !== '' && is_file(__DIR__ . '/../' . $path) ? $path : 'images/monsters/Unded_Man.jpg';
}

/** Barra de vida/energia. */
function bar($now, $max, $class)
{
    $pct = $max > 0 ? max(0, min(100, round($now / $max * 100))) : 0;
    return '<div class="barra ' . $class . '"><i style="width:' . $pct . '%"></i><span>' . (int)$now . ' / ' . (int)$max . '</span></div>';
}

/** Números de página. */
function pager($url, $page, $pages)
{
    if ($pages <= 1) return '';
    $o = '<div class="pagination">';
    for ($i = 1; $i <= $pages; $i++) {
        if ($i > 2 && $i < $pages - 1 && abs($i - $page) > 2) {
            if ($i === 3 || $i === $pages - 2) $o .= '... ';
            continue;
        }
        $o .= $i === $page ? "<span class=\"current\">$i</span> " : '<a href="' . e($url) . 'p=' . $i . "\">$i</a> ";
    }
    return $o . '</div>';
}

/** Ícone em SVG. Com $label, o leitor de tela anuncia o nome; sem, é só decoração. */
function icon($name, $label = '')
{
    static $set = null;
    if ($set === null) $set = require __DIR__ . '/icons.php';
    return '<svg class="ico" viewBox="0 0 24 24"' . ($label !== '' ? ' role="img" aria-label="' . e($label) . '"' : ' aria-hidden="true"') . '>' . ($set[$name] ?? $set['link']) . '</svg>';
}

/** Nome do jogo com o logo. Se o nome for trocado no painel, aparece o texto no lugar. */
function brand($before = '')
{
    global $config_name;
    if ($config_name !== 'Reino de Arthan') return $before . e($config_name);
    return ($before !== '' ? '<span>' . $before . '</span>' : '') . '<img class="logo" src="images/logo.svg" alt="Reino de Arthan">';
}

/** Medidor de 10 pontos, usado para a inteligência. */
function dots($n)
{
    $n = max(0, min(10, (int)$n));
    return '<span class="pontos" role="img" aria-label="' . $n . ' de 10">' . str_repeat('<i class="on"></i>', $n) . str_repeat('<i></i>', 10 - $n) . '</span>';
}
