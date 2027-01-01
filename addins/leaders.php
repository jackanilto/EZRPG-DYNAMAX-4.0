<div id="addin"><div id="addin-top-left"></div><div id="addin-top-right"></div>
<?php
$__tops = ['level' => 'Maior nível', 'bank' => 'Mais ricos', 'strength' => 'Mais fortes', 'vitality' => 'Mais vitalidade', 'agility' => 'Mais ágeis', 'kills' => 'Mais vitórias', 'hide' => 'Ocultar'];
if (isset($_POST['leader'], $__tops[$_POST['leader']])) {
    $player->top_ten = $_POST['leader'];
    $db->execute('update `players` set `top_ten`=? where `id`=?', [$player->top_ten, (int)$player->id]);
}
$__by = isset($__tops[$player->top_ten]) ? $player->top_ten : 'level';
if ($__by !== 'hide') {
    echo '<h2>' . $__tops[$__by] . '</h2><table width="100%">';
    foreach ($db->execute("select `username`, `$__by` as `v` from `players` order by `$__by` desc limit 10")->all() as $__r) {
        echo '<tr><td><a href="profile.php?id=' . e(rawurlencode($__r['username'])) . '">' . e($__r['username']) . '</a></td><td align="right">' . (int)$__r['v'] . '</td></tr>';
    }
    echo '</table>';
}
?>
<form method="post" action="home.php">
<select name="leader" aria-label="Ranking por"><?php foreach ($__tops as $__k => $__t) echo '<option value="' . $__k . '"' . ($__k === $__by ? ' selected' : '') . '>' . $__t . '</option>'; ?></select>
<input type="submit" value="Ver">
</form>
<div id="addin-bottom-left"></div><div id="addin-bottom-right"></div></div>
