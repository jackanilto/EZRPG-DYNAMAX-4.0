<?php
// Baseado no ezRPG. Autores originais deste arquivo: Zeggy.
/** Carregado por todas as páginas do jogo. */
require_once __DIR__ . '/lib/core.php';
require_once __DIR__ . '/lib/functions.php';

$__l = basename($setting->layout ?? '3col-lsb-wohor.css');
$layout = $db->row('select * from `layouts` where `name`=?', [$__l]) ?: ['sidebar1' => 1, 'sidebar2' => 1];
$current_wrap  = "templates/layouts/$__l-wrap.php";
$current_sid1  = "templates/layouts/$__l-sid1.php";
$current_sid2  = "templates/layouts/$__l-sid2.php";
$current_close = "templates/layouts/$__l-close.php";

/** Topo e rodapé das páginas de quem está logado. */
function page_top()
{
    global $player, $setting, $lang, $db, $config_name, $config_language, $layout, $current_wrap, $current_sid1, $current_sid2, $current_close;
    require_once "templates/themes/{$setting->theme}/private_header.php";
    show_flash();
}
function page_bottom()
{
    global $player, $setting, $lang, $db, $config_name, $config_language, $layout, $current_wrap, $current_sid1, $current_sid2, $current_close;
    require_once "templates/themes/{$setting->theme}/private_footer.php";
}
