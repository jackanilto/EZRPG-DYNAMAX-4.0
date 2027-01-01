<div id="addin">
	<div id="addin-top-left">
	</div>
	<div id="addin-top-right">
	</div>
<?php
echo "<h2>Tópicos recentes<br/></h2>";
$result = $db->execute("SELECT t.* FROM `forum_thread` t JOIN `forum_category` c ON c.`id`=t.`cat_id` AND c.`access`<=" . (int)$player->gm_rank . " ORDER BY datetime desc LIMIT 5");
if ($result!=NULL) {
	echo "<table style=\"{font-size:10px;border:0px;}\">";
	while ($row = $result->fetchrow()) {
		$newtime = date('g:i a',strtotime($row['datetime']));
		$newdate = date('j M y',strtotime($row['datetime']));
		$playername = player_name($row['name'], $db);
		echo "<tr>";
		echo "<td><a href=\"forum.php?page=th&th_id=" . $row['id'] . "\">" . $row['title'] . "</a></td>";
		echo "</tr>";
		echo "<tr>";
		echo "<td>por <a href=\"profile.php?id=" . $playername . "\">" . $playername . "</a></td>";
		echo "</tr>";
		echo "<tr>";
		echo "<td colspan=\"2\">" . date('d/m/Y H:i', strtotime($row['datetime']))  . "</td>";
		echo "</tr>";
	}
	echo "</table>";

} else {
	echo "Nenhum tópico ainda.";	
}
?>
	<div id="addin-bottom-left">
	</div>
	<div id="addin-bottom-right">
	</div>
</div>