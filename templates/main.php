<?php
require_once '../lib.php';
session_write_close();
header('Content-Type: text/css; charset=utf-8'); // depois do lib.php, que define text/html
?>
@import url('../templates/layouts/width/<?= rawurlencode($setting->width) ?>.css');
@import url('../templates/layouts/<?= rawurlencode($setting->layout) ?>');
@import url('../templates/themes/<?= rawurlencode($setting->theme) ?>/style.css');
