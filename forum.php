<?php
/*************************************/
/*       ezRPG DynaMax script        */
/*      Written by Bogatabeav        */
/*     http://www.sunofloki.com      */
/*************************************/
require_once("lib.php");
define("PAGENAME", $lang['page_forum']);
$player = check_user($secret_key, $db);
require_once('lib/forum_functions.php');
foreach (array('c_id', 'th_id', 'id', 'p', 'sticky', 'lock') as $k) if (isset($_GET[$k])) $_GET[$k] = posint(str_in($_GET, $k));
foreach (array('c_id', 'th_id', 'id', 'p', 'cat_id', 'new_cat', 'max_id', 'access') as $k) if (isset($_POST[$k])) $_POST[$k] = posint(str_in($_POST, $k));
foreach (array('name', 'descript', 'title', 'detail', 'rep_detail', 'reply') as $k) $_POST[$k] = str_in($_POST, $k);
$no_cat = array('id' => 0, 'name' => '', 'access' => PHP_INT_MAX);
$catname = $no_cat;
$rows = array('id' => 0, 'name' => 0, 'locked' => 1, 'sticky' => 0, 'title' => '', 'detail' => '', 'cat_id' => 0, 'reply' => 0, 'datetime' => '');

// $db->debug = true; //Debug

// Keep out the Riffraff
if ($player->forum_ban > 0) {
	include_once("templates/themes/" . $setting->theme . "/private_header.php");
	echo "Você está suspenso do fórum por " . $player->forum_ban . " dia(s).<br />";
	echo '<a href="home.php">Voltar ao início</a>';
	include_once("templates/themes/" . $setting->theme . "/private_footer.php");
	exit;
}

// Get Category and/or Thread info
if (isset($_GET['c_id'])) {
$cat_name = $db->execute("select * from forum_category where id=?", array($_GET['c_id'] ?? 0));
$catname = $cat_name->fetchrow() ?: $no_cat;
} elseif (isset($_GET['th_id'])) {
$id = $_GET['th_id'];
$query = $db->execute("SELECT * FROM `forum_thread` WHERE `id`=?", array($id));
$rows = $query->fetchrow() ?: $rows;
$cat_name = $db->execute("select * from forum_category where id=?", array($rows['cat_id']));
$catname = $cat_name->fetchrow() ?: $no_cat;
}

switch ($_GET['page'] ?? '') {
	
case 'cat': // View Category
include_once("templates/themes/" . $setting->theme . "/private_header.php");
//Access Test
if ($catname['access'] > $player->gm_rank) {
	echo 'Você não tem permissão para ver esta página.<br />';
	echo '<a href="forum.php">Voltar ao fórum</a>';
} else {
	echo "<a href=\"forum.php\">Fórum</a> / " . showClean($catname['name']) . "<br />";
	// Pagination variables
	$limit = 20; // Set the amount per page
	$page_max = 10; // max amount of pagination pages shown
	$page = (intval($_GET['p'] ?? 0) == 0)?1:intval($_GET['p'] ?? 0); //Start on page 1 or $_GET['p']
	$begin = ($limit * $page) - $limit; //Starting point for query
	$total_threads = $db->getone("select count(ID) as `count` from `forum_thread` where `cat_id`=?", array($catname['id']));
	$numpages = ceil($total_threads / $limit);

	echo '<table id="forum-list-b">';
	echo '<tr>';
	echo "<td align=\"right\"><a href=\"forum.php?page=create_th&c_id=" . $catname['id'] . "\">Criar tópico</a></td>";
	echo '</tr>';
	echo '</table>';
	echo '<table id="forum-list">';
	echo '<tr>';
	echo '<th align="left">Título</th>';
	echo '<th width="10%" align="center">Respostas</th>';
	echo '<th width="10%" align="center">Visitas</th>';
	echo '<th width="20%" align="center">Autor</th>';
	echo '<th width="20%" align="center">Última resposta</th>';
	echo '</tr>';
	// Post Listing
	$result = $db->execute("SELECT * FROM `forum_thread` where cat_id =? ORDER BY sticky DESC, recent DESC LIMIT ?,?", array($catname['id'], $begin, $limit));
	while($rows = $result->fetchrow()){ // Start looping table row 
		$result2 = $db->execute("SELECT rep_id, rep_name, rep_datetime FROM `forum_reply` where th_id=? order by rep_id DESC", array($rows['id']));
		$rows2 = $result2->fetchrow() ?: array('rep_id' => NULL, 'rep_name' => 0);
		$newtime = date('d/m/Y H:i',strtotime($rows['datetime']));
		if ($rows2['rep_id'] == NULL) {
			$newtime2 = "Sem respostas.";
		} else {
			$newtime2 = date('d/m/Y H:i',strtotime($rows2['rep_datetime']));
		}
		echo '<tr>';
		if ($rows['sticky'] == 1) {
			if ($rows['locked'] == 0) {
				echo "<td align=\"left\"><a href=\"forum.php?page=th&th_id=" . $rows['id'] . "\">* " . $rows['title'] . " *</a><BR></td>";
			} else {
				echo "<td align=\"left\"><a href=\"forum.php?page=th&th_id=" . $rows['id'] . "\">* " . $rows['title'] . " (Trancado) *</a><BR></td>";
			}	
		} else {
			if ($rows['locked'] == 0) {
				echo "<td align=\"left\"><a href=\"forum.php?page=th&th_id=" . $rows['id'] . "\">" . $rows['title'] . "</a><BR></td>";
			} else {
				echo "<td align=\"left\"><a href=\"forum.php?page=th&th_id=" . $rows['id'] . "\">" . $rows['title'] . " (Trancado)</a><BR></td>";
			}	
		}
		echo "<td align=\"center\">" . $rows['reply'] . "</td>";
		echo "<td align=\"center\">" . $rows['view'] . "</td>";
		echo '<td align="center">';
		echo "<a href=\"profile.php?id=" . player_name($rows['name'], $db) . "\">" . player_name($rows['name'], $db) . "</a>";
		echo "<br />" . $newtime . "</td>";
		echo '<td align="center">';
		echo "<a href=\"profile.php?id=" . player_name($rows2['rep_name'], $db) . "\">" . player_name($rows2['rep_name'], $db) . "</a>";
		echo "<br />" . $newtime2 . "</td>";
		echo '</tr>';
	}
	echo '</table><br />';
		//Start of Pagination
	echo '<table width="100%">';
	echo '<tr>';
	echo '<td align="right">';
	echo '<div class="pagination">';
	//Display 'Previous' link
	echo ($page > 1 && $numpages > 1)?"<a href=\"forum.php?page=cat&c_id=" . $catname['id'] . "&p=" . ($page-1) . "\">&#9668;</a> ":"";
	//Display page numbers
	if ($numpages != 1) {
		if ($numpages <= $page_max){
			for ($i = 1; $i <= $numpages; $i++) {
				echo ($i == $page)?"<span class=\"current\">" . $i . "</span>" . " ":"<a href=\"forum.php?page=cat&c_id=" . $catname['id'] . "&p=" . $i . "\">" . $i . "</a> ";
			}
		} else {
			if ($page <= 4) {
				echo ($page == 1)?"<span class=\"current\">1</span>" . " ":"<a href=\"forum.php?page=cat&c_id=" . $catname['id'] . "&p=1\">1</a> ";
				echo ($page == 2)?"<span class=\"current\">2</span>" . " ":"<a href=\"forum.php?page=cat&c_id=" . $catname['id'] . "&p=2\">2</a> ";
				echo ($page == 3)?"<span class=\"current\">3</span>" . " ":"<a href=\"forum.php?page=cat&c_id=" . $catname['id'] . "&p=3\">3</a> ";
				echo ($page == 4)?"<span class=\"current\">4</span>" . " ":"<a href=\"forum.php?page=cat&c_id=" . $catname['id'] . "&p=4\">4</a> ";
				echo "<a href=\"forum.php?page=cat&c_id=" . $catname['id'] . "&p=5\">5</a> ";
				echo '... ';
				echo "<a href=\"forum.php?page=cat&c_id=" . $catname['id'] . "&p=" . ($numpages - 1) . "\">" . ($numpages - 1) . "</a> ";
				echo "<a href=\"forum.php?page=cat&c_id=" . $catname['id'] . "&p=" . $numpages . "\">" . $numpages . "</a> ";	
			} elseif ($page >= ($numpages - 3)) {
				echo "<a href=\"forum.php?page=cat&c_id=" . $catname['id'] . "&p=1\">1</a> ";
				echo "<a href=\"forum.php?page=cat&c_id=" . $catname['id'] . "&p=2\">2</a> ";
				echo '... ';
				echo "<a href=\"forum.php?page=cat&c_id=" . $catname['id'] . "&p=" . ($numpages - 4) . "\">" . ($numpages - 4) . "</a> ";
				echo ($page == $numpages - 3)?"<span class=\"current\">" . ($numpages - 3) . "</span>" . " ":"<a href=\"forum.php?page=cat&c_id=" . $catname['id'] . "&p=" . ($numpages - 3) . "\">" . ($numpages - 3) . "</a> ";
				echo ($page == $numpages - 2)?"<span class=\"current\">" . ($numpages - 2) . "</span>" . " ":"<a href=\"forum.php?page=cat&c_id=" . $catname['id'] . "&p=" . ($numpages - 2) . "\">" . ($numpages - 2) . "</a> ";
				echo ($page == $numpages - 1)?"<span class=\"current\">" . ($numpages - 1) . "</span>" . " ":"<a href=\"forum.php?page=cat&c_id=" . $catname['id'] . "&p=" . ($numpages - 1) . "\">" . ($numpages - 1) . "</a> ";
				echo ($page == $numpages)?"<span class=\"current\">" . $numpages . "</span>" . " ":"<a href=\"forum.php?page=cat&c_id=" . $catname['id'] . "&p=" . $numpages . "\">" . $numpages . "</a> ";
			} else {	
				echo "<a href=\"forum.php?page=cat&c_id=" . $catname['id'] . "&p=1\">1</a> ";
				echo "<a href=\"forum.php?page=cat&c_id=" . $catname['id'] . "&p=2\">2</a> ";
				echo '... ';	
				for ($i = ($page - 1); $i <= ($page + 1); $i++) {
					echo ($i == $page)?"<span class=\"current\">" . $i . "</span>" . " ":"<a href=\"forum.php?page=cat&c_id=" . $catname['id'] . "&p=" . $i . "\">" . $i . "</a> ";
				}				
				echo '... ';
				echo "<a href=\"forum.php?page=cat&c_id=" . $catname['id'] . "&p=" . ($numpages - 1) . "\">" . ($numpages - 1) . "</a> ";
				echo "<a href=\"forum.php?page=cat&c_id=" . $catname['id'] . "&p=" . $numpages . "\">" . $numpages . "</a> ";	
			}
		}
	}
	//Display the 'Next' link
	echo ($page != $numpages && $numpages > 1)?"<a href=\"forum.php?page=cat&c_id=" . $catname['id'] . "&p=" . ($page+1) . "\">&#9658;</a> ":"";
	echo '</div>';
	echo '</td></tr>';
	echo '</table>';
	// End of Pagination
}
break;

case 'create_cat':  //Create Category Form
include_once("templates/themes/" . $setting->theme . "/private_header.php");
if ($player->gm_rank >= 75) {
	// Find highest reply number. 
	$query = $db->execute("SELECT max(`id`) AS Max_id FROM `forum_category`");
	$rows = $query->fetchrow();
	// add + 1 to highest reply number and keep it in variable name "$Max_id". if there no reply yet set it = 1 
	if ($rows) {
		$Max_id = $rows['Max_id']+1;
	} else {
		$Max_id = 1;
	}
	echo '<a href="forum.php">Voltar ao fórum</a>';
	echo '<br /><br />';
	echo '<table id="forum-list">';
	echo '<form method="post" action="forum.php?page=wcreate_cat">';
	echo "<input type=hidden name=\"max_id\" value=\"" . $Max_id . "\">";
	echo '<tr>';
	echo '<th colspan="2">Nova categoria</th>';
	echo '</tr>';
	echo '<tr>';
	echo '<td>Nome da categoria</td>';
	echo '<td><input type="text" name="name" size="50"></td>';
	echo '</tr>';
	echo '<tr>';
	echo '<td>Descrição</td>';
	echo '<td><textarea cols="40" rows="5" name="descript"></textarea></td>';
	echo '</tr>';
	echo '<tr>';
	echo '<td>Acesso</td>';
	echo '<td><select name="access">';
	echo '<option value="1">Todos</option>';
	echo '<option value="75">Só administradores</option>';
	echo '</select></td>';
	echo '</tr>';
	echo '<tr>';
	echo '<td>&nbsp;</td>';
	echo '<td><input type="submit" value="Salvar"></td>';
	echo '</tr>';
	echo '</form>';
	echo '</table>';
} else {
	echo 'Você não tem permissão para ver esta página.<br />';
}	
break;

case 'wcreate_cat':  //Create Category (write to table)
include_once("templates/themes/" . $setting->theme . "/private_header.php");
if ($player->gm_rank >= 75) {
	if(is_number($_POST['max_id'])) {
	} else {
		echo "Código inválido. <br />";
		echo '<a href="forum.php">Voltar ao fórum</a>';
		include_once("templates/themes/" . $setting->theme . "/private_footer.php");
		exit;
	}
	if(is_empty($_POST['name'])) {
	} else {
		echo "Preencha o nome da categoria. <br />";
		echo '<a href="forum.php">Voltar ao fórum</a>';
		include_once("templates/themes/" . $setting->theme . "/private_footer.php");
		exit;
	}
	if(is_empty($_POST['descript'])) {
	} else {
		echo "Preencha a descrição da categoria. <br />";
		echo '<a href="forum.php">Voltar ao fórum</a>';
		include_once("templates/themes/" . $setting->theme . "/private_footer.php");
		exit;
	}
	if(is_number($_POST['access'])) {
	} else {
		echo "Acesso inválido. <br />";
		echo '<a href="forum.php">Voltar ao fórum</a>';
		include_once("templates/themes/" . $setting->theme . "/private_footer.php");
		exit;
	}
	$name = Clean($_POST['name']);
	$descript = Clean($_POST['descript']);
	$query = $db->execute("INSERT INTO `forum_category` (`id`, `name`, `descript`, `access`) VALUES (?, ?, ?, ?)", array($_POST['max_id'], $name, $descript, $_POST['access']));
	echo "Categoria criada: " . Clean($_POST['name']) . "<br />";
	echo '<a href="forum.php">Voltar ao fórum</a>';	
} else {
	echo 'Você não tem permissão para ver esta página.<br />';
	echo '<a href="forum.php">Voltar ao fórum</a>';
}	
break;

case 'edit_cat': //Editar categoria Form
include_once("templates/themes/" . $setting->theme . "/private_header.php");
if ($player->gm_rank >= 75) {
	$query = $db->execute("SELECT * FROM `forum_category` WHERE id=?", array($_GET['c_id'] ?? 0));
	$row = $query->fetchrow();
	echo '<a href="forum.php">Voltar ao fórum</a>';
	echo '<br /><br />';
	echo '<table id="forum-list">';
	echo '<form method="post" action="forum.php?page=wedit_cat">';
	echo "<input type=hidden name=\"c_id\" value=\"" . $row['id'] . "\">";
	echo '<tr>';
	echo '<th colspan="2">Editar categoria</th>';
	echo '</tr>';
	echo '<tr>';
	echo '<td>Nome da categoria</td>';
	echo "<td><input type=\"text\" name=\"name\" size=\"50\" value=\"" . showClean($row['name']) . "\" ></td>";
	echo '</tr>';
	echo '<tr>';
	echo '<td>Descrição</td>';
	echo "<td><textarea cols=\"40\" rows=\"5\" name=\"descript\" >" . showClean($row['descript']) . "</textarea></td>";
	echo '</tr>';
	echo '<tr>';
	echo '<td>Acesso</td>';
	echo '<td><select name="access">';
	echo "<option value=\"1\" " . (($row['access']=="1") ? "selected=\"selected\"":"") . ">Todos</option>";
	echo "<option value=\"75\" " . (($row['access']=="75") ? "selected=\"selected\"":"") . ">Só administradores</option>";
	echo '</select></td>';
	echo '</tr>';
	echo '<tr>';
	echo '<td>&nbsp;</td>';
	echo '<td><input type="submit" value="Salvar"></td>';
	echo '</tr>';
	echo '</form>';
	echo '</table>';
} else {
	echo 'Você não tem permissão para ver esta página.<br />';
	echo '<a href="forum.php">Voltar ao fórum</a>';
}
break;

case 'wedit_cat':  //Editar categoria (write to table)
include_once("templates/themes/" . $setting->theme . "/private_header.php");
$name = Clean($_POST['name']);
$descript = Clean($_POST['descript']);
if ($player->gm_rank >= 75) {
	$query = $db->execute("UPDATE `forum_category` SET `name`=?, `descript`=?, `access`=? WHERE `id`=?", array($name, $descript, $_POST['access'], $_POST['c_id']));
	echo "Categoria alterada: " . Clean($_POST['name']) . "<br />";
	echo '<a href="forum.php">Voltar ao fórum</a>';	
} else {
	echo 'Você não tem permissão para ver esta página.<br />';
	echo '<a href="forum.php">Voltar ao fórum</a>';
}
break;

case 'delete_cat':  // Delete category Form
include_once("templates/themes/" . $setting->theme . "/private_header.php");
if ($player->gm_rank >= 75) {
	$query = $db->execute("SELECT `id`, `name` FROM `forum_category`");
	echo '<a href="forum.php">Voltar ao fórum</a>';
	echo '<br /><br />';
	echo '<table id="forum-list">';
	echo '<form method="post" action="forum.php?page=wdelete_cat">';
	echo '<tr>';
	echo '<th colspan="2">Escolha a categoria para apagar</th>';
	echo '</tr>';
	echo '<tr>';
	echo '<td>Categoria</td>';
	echo '<td><select name="c_id">';
	while ($cats = $query->fetchrow()) {
		echo "<option value=\"" . $cats['id'] . "\">" . $cats['name'] . "</option>";
	}
	echo '</select>';
	echo '</tr>';
	echo '<tr>';
	echo '<td>&nbsp;</td>';
	echo '<td>';
	?>
	<input type="button" onclick="if (confirm('Apagar a categoria e TODOS os tópicos dela? Não dá para desfazer.')) submit();" value="Apagar">
    <?php
	echo '</td>';
	echo '</tr>';
	echo '</form>';
	echo '</table>';
} else {
	echo 'Você não tem permissão para ver esta página.<br />';
	echo '<a href="forum.php">Voltar ao fórum</a>';
}
break;

case 'wdelete_cat': // Delete category (remove from table)
include_once("templates/themes/" . $setting->theme . "/private_header.php");
if ($player->gm_rank >= 75) {
	$query = $db->execute("DELETE FROM forum_category WHERE id=?", array($_POST['c_id']));
	$query = $db->execute("DELETE FROM forum_thread WHERE cat_id=?", array($_POST['c_id']));
	$query = $db->execute("DELETE FROM forum_reply WHERE cat_id=?", array($_POST['c_id']));
	echo "Categoria apagada.<br />";
	echo '<a href="forum.php">Voltar ao fórum</a>';
} else {
	echo 'Você não tem permissão para ver esta página.<br />';
	echo '<a href="forum.php">Voltar ao fórum</a>';
}
break;

case 'th':  // View Thread
// Access Test
include_once("templates/themes/" . $setting->theme . "/private_header.php");
if ($catname['access'] > $player->gm_rank) {
	echo 'Você não tem permissão para ver esta página.<br />';
	echo '<a href="forum.php">Voltar ao fórum</a>';
	require_once("templates/themes/" . $setting->theme . "/private_footer.php");
	exit;
}
// GM Nav variables
if ($rows['locked'] == 0) {
	$lock_name = "Trancar ";
	$lock_link = "1";
} else {
	$lock_name = "Destrancar ";
	$lock_link = "0";
}
if ($rows['sticky'] == 0) {
	$sticky_name = "Fixar ";
	$sticky_link = "1";
} else {
	$sticky_name = "Desafixar ";
	$sticky_link = "0";
} 
	echo '<table width="100%">';
	echo '<tr>';
	echo "<td><a href=\"forum.php\">Fórum</a>  <a href=\"forum.php?page=cat&c_id=" . $catname['id'] . "\"> / " . $catname['name'] . "</a>
 / " . $rows['title'] . "<br /></td>";
 	echo '</tr><tr>';
	echo '<td align="right">';
	//Start of Pagination
	// Pagination variables
	$limit = 15; // Set the amount per page
	$page_max = 10; // max amount of pagination pages shown
	$page = (intval($_GET['p'] ?? 0) == 0)?1:intval($_GET['p'] ?? 0); //Start on page 1 or $_GET['p']
	$begin = ($limit * $page) - $limit; //Starting point for query
	$total_threads = $db->getone("select count(rep_id) as `count` from `forum_reply` WHERE `th_id`=?", array($id));
	$numpages = ceil($total_threads / $limit);
	echo '<div class="pagination">';
	//Display 'Previous' link
	echo ($page > 1 && $numpages > 1)?"<a href=\"forum.php?page=th&th_id=" . $id . "&p=" . ($page-1) . "\">&#9668;</a> ":"";
	//Display page numbers
	if ($numpages != 1) {
		if ($numpages <= $page_max){
			for ($i = 1; $i <= $numpages; $i++) {
				echo ($i == $page)?"<span class=\"current\">" . $i . "</span>" . " ":"<a href=\"forum.php?page=th&th_id=" . $id . "&p=" . $i . "\">" . $i . "</a> ";
			}
		} else {
			if ($page <= 4) {
				echo ($page == 1)?"<span class=\"current\">1</span>" . " ":"<a href=\"forum.php?page=th&th_id=" . $id . "&p=1\">1</a> ";
				echo ($page == 2)?"<span class=\"current\">2</span>" . " ":"<a href=\"forum.php?page=th&th_id=" . $id . "&p=2\">2</a> ";
				echo ($page == 3)?"<span class=\"current\">3</span>" . " ":"<a href=\"forum.php?page=th&th_id=" . $id . "&p=3\">3</a> ";
				echo ($page == 4)?"<span class=\"current\">4</span>" . " ":"<a href=\"forum.php?page=th&th_id=" . $id . "&p=4\">4</a> ";
				echo "<a href=\"forum.php?page=th&th_id=" . $id . "&p=5\">5</a> ";
				echo '... ';
				echo "<a href=\"forum.php?page=th&th_id=" . $id . "&p=" . ($numpages - 1) . "\">" . ($numpages - 1) . "</a> ";
				echo "<a href=\"forum.php?page=th&th_id=" . $id . "&p=" . $numpages . "\">" . $numpages . "</a> ";	
			} elseif ($page >= ($numpages - 3)) {
				echo "<a href=\"forum.php?page=th&th_id=" . $id . "&p=1\">1</a> ";
				echo "<a href=\"forum.php?page=th&th_id=" . $id . "&p=2\">2</a> ";
				echo '... ';
				echo "<a href=\"forum.php?page=th&th_id=" . $id . "&p=" . ($numpages - 4) . "\">" . ($numpages - 4) . "</a> ";
				echo ($page == $numpages - 3)?"<span class=\"current\">" . ($numpages - 3) . "</span>" . " ":"<a href=\"forum.php?page=th&th_id=" . $id . "&p=" . ($numpages - 3) . "\">" . ($numpages - 3) . "</a> ";
				echo ($page == $numpages - 2)?"<span class=\"current\">" . ($numpages - 2) . "</span>" . " ":"<a href=\"forum.php?page=th&th_id=" . $id . "&p=" . ($numpages - 2) . "\">" . ($numpages - 2) . "</a> ";
				echo ($page == $numpages - 1)?"<span class=\"current\">" . ($numpages - 1) . "</span>" . " ":"<a href=\"forum.php?page=th&th_id=" . $id . "&p=" . ($numpages - 1) . "\">" . ($numpages - 1) . "</a> ";
				echo ($page == $numpages)?"<span class=\"current\">" . $numpages . "</span>" . " ":"<a href=\"forum.php?page=th&th_id=" . $id . "&p=" . $numpages . "\">" . $numpages . "</a> ";
			} else {	
				echo "<a href=\"forum.php?page=th&th_id=" . $id . "&p=1\">1</a> ";
				echo "<a href=\"forum.php?page=th&th_id=" . $id . "&p=2\">2</a> ";
				echo '... ';	
				for ($i = ($page - 1); $i <= ($page + 1); $i++) {
					echo ($i == $page)?"<span class=\"current\">" . $i . "</span>" . " ":"<a href=\"forum.php?page=th&th_id=" . $id . "&p=" . $i . "\">" . $i . "</a> ";
				}				
				echo '... ';
				echo "<a href=\"forum.php?page=th&th_id=" . $id . "&p=" . ($numpages - 1) . "\">" . ($numpages - 1) . "</a> ";
				echo "<a href=\"forum.php?page=th&th_id=" . $id . "&p=" . $numpages . "\">" . $numpages . "</a> ";	
			}
		}
	}
//Display the 'Next' link
echo ($page != $numpages && $numpages > 1)?"<a href=\"forum.php?page=th&th_id=" . $id . "&p=" . ($page+1) . "\">&#9658;</a> ":"";
echo '</div>';
echo '</td></tr>';
echo '</table>';
// End of Pagination
// GM Editing
if ($player->gm_rank >= 75) {
	echo '<table id="forum-list-b">';
	echo '<tr>';
	echo "<td><a href=\"forum.php?page=sticky_th&th_id=" . $id . "&sticky=" . $sticky_link . "\">" . $sticky_name . " </a>/  ";
	echo "<a href=\"forum.php?page=lock_th&th_id=" . $id . "&lock=" . $lock_link . "\">" . $lock_name . " </a>/ ";
	echo "<a href=\"forum.php?page=move_th&th_id=" . $id . "\">Mover </a>/ ";
	echo "<a href=\"javascript:confirmPostDelete('forum.php?page=delete_th&th_id=" . $id . "')\">Apagar tópico inteiro</a></td>";
	echo '</tr>';
	echo '</table>';
}
echo '<table id="forum-list">';
echo '<tr>';
echo '<th align="left" width="25%">Autor</th><th align="left" width="75%">Mensagem</th>';
echo '</tr>';
// Initial Posting
if ($page == 1) {
	$content = showClean($rows['detail']);
	$content = bbCode($content);
		echo '<tr>';
	echo "<td valign=\"top\" align=\"center\"><a href=\"profile.php?id=" . player_name($rows['name'], $db) . "\">" . player_name($rows['name'], $db) . "</a><br />";
	echo "<center><img src=\"./images/avatars/" . player_avatar($rows['name'], $db)  . "\"  width=\"80\" height=\"80\" /></center></td>";
	echo "<td>Postado em " . date('d/m/Y H:i',strtotime($rows['datetime'])) . "<br /><br />" . $content . "<br /><br />";
	if (($rows['name'] == $player->id || $player->gm_rank >= 75) && $rows['locked'] == 0) {
		echo "<a href=\"forum.php?page=edit_th&th_id=" . $id . "\">Editar</a> / ";
		echo "<a href=\"javascript:confirmPostDelete('forum.php?page=delete_th&th_id=" . $id . "')\">Apagar</a>";	
	} elseif ($player->gm_rank >= 75 && $rows['locked'] == 1) {
		echo "<a href=\"forum.php?page=edit_th&th_id=" . $id . "\">Editar</a> / ";
		echo "<a href=\"javascript:confirmPostDelete('forum.php?page=delete_th&th_id=" . $id . "')\">Apagar</a>";	
	}
	echo '</td>';
	echo '</tr>';
}
// Reply section of table
$result2 = $db->execute("SELECT * FROM `forum_reply` WHERE `th_id`=? ORDER BY rep_id ASC LIMIT ?,?", array($id, $begin, $limit));
while($rows2 = $result2->fetchrow()){
	$reply_content = showClean($rows2['rep_detail']);
	$reply_content = bbCode($reply_content);
	$reply_content = $reply_content;
	echo '<tr>';
	echo "<td valign=\"top\" align=\"center\"><a href=\"profile.php?id=" . player_name($rows2['rep_name'], $db) . "\">" . player_name($rows2['rep_name'], $db) . "</a><br />";
	echo "<center><img src=\"./images/avatars/" . player_avatar($rows2['rep_name'], $db)  . "\"  width=\"80\" height=\"80\" /></center></td>";
	echo "<td>";
	echo "Postado em " . date('d/m/Y H:i',strtotime($rows2['rep_datetime'])) . "<br /><br />" . $reply_content . "<br /><br />";
	if (($player->gm_rank >= 75 || $rows2['rep_name'] == $player->id) && $rows['locked'] == 0) {
		echo "<a href=\"forum.php?page=edit_rep&th_id=" . $id . "&id=" . $rows2['rep_id'] . "\">Editar</a> / ";
		echo "<a href=\"javascript:confirmPostDelete('forum.php?page=delete_rep&th_id=" . $id . "&id=" . $rows2['rep_id'] . "')\">Apagar</a>";
	} elseif ($player->gm_rank >= 75 && $rows['locked'] == 1) {
		echo "<a href=\"forum.php?page=edit_rep&th_id=" . $id . "&id=" . $rows2['rep_id'] . "\">Editar</a> / ";
		echo "<a href=\"javascript:confirmPostDelete('forum.php?page=delete_rep&th_id=" . $id . "&id=" . $rows2['rep_id'] . "')\">Apagar</a>";
	}
	echo '</td>';
	echo '</tr>';
}
echo "</table><br>";
	//Start of Pagination
	echo '<table width="100%">';
	echo '<tr>';
	echo '<td align="right">';
	// Pagination variables
	echo '<div class="pagination">';
	//Display 'Previous' link
	echo ($page > 1 && $numpages > 1)?"<a href=\"forum.php?page=th&th_id=" . $id . "&p=" . ($page-1) . "\">&#9668;</a> ":"";
	//Display page numbers
	if ($numpages != 1) {
		if ($numpages <= $page_max){
			for ($i = 1; $i <= $numpages; $i++) {
				echo ($i == $page)?"<span class=\"current\">" . $i . "</span>" . " ":"<a href=\"forum.php?page=th&th_id=" . $id . "&p=" . $i . "\">" . $i . "</a> ";
			}
		} else {
			if ($page <= 4) {
				echo ($page == 1)?"<span class=\"current\">1</span>" . " ":"<a href=\"forum.php?page=th&th_id=" . $id . "&p=1\">1</a> ";
				echo ($page == 2)?"<span class=\"current\">2</span>" . " ":"<a href=\"forum.php?page=th&th_id=" . $id . "&p=2\">2</a> ";
				echo ($page == 3)?"<span class=\"current\">3</span>" . " ":"<a href=\"forum.php?page=th&th_id=" . $id . "&p=3\">3</a> ";
				echo ($page == 4)?"<span class=\"current\">4</span>" . " ":"<a href=\"forum.php?page=th&th_id=" . $id . "&p=4\">4</a> ";
				echo "<a href=\"forum.php?page=th&th_id=" . $id . "&p=5\">5</a> ";
				echo '... ';
				echo "<a href=\"forum.php?page=th&th_id=" . $id . "&p=" . ($numpages - 1) . "\">" . ($numpages - 1) . "</a> ";
				echo "<a href=\"forum.php?page=th&th_id=" . $id . "&p=" . $numpages . "\">" . $numpages . "</a> ";	
			} elseif ($page >= ($numpages - 3)) {
				echo "<a href=\"forum.php?page=th&th_id=" . $id . "&p=1\">1</a> ";
				echo "<a href=\"forum.php?page=th&th_id=" . $id . "&p=2\">2</a> ";
				echo '... ';
				echo "<a href=\"forum.php?page=th&th_id=" . $id . "&p=" . ($numpages - 4) . "\">" . ($numpages - 4) . "</a> ";
				echo ($page == $numpages - 3)?"<span class=\"current\">" . ($numpages - 3) . "</span>" . " ":"<a href=\"forum.php?page=th&th_id=" . $id . "&p=" . ($numpages - 3) . "\">" . ($numpages - 3) . "</a> ";
				echo ($page == $numpages - 2)?"<span class=\"current\">" . ($numpages - 2) . "</span>" . " ":"<a href=\"forum.php?page=th&th_id=" . $id . "&p=" . ($numpages - 2) . "\">" . ($numpages - 2) . "</a> ";
				echo ($page == $numpages - 1)?"<span class=\"current\">" . ($numpages - 1) . "</span>" . " ":"<a href=\"forum.php?page=th&th_id=" . $id . "&p=" . ($numpages - 1) . "\">" . ($numpages - 1) . "</a> ";
				echo ($page == $numpages)?"<span class=\"current\">" . $numpages . "</span>" . " ":"<a href=\"forum.php?page=th&th_id=" . $id . "&p=" . $numpages . "\">" . $numpages . "</a> ";
			} else {	
				echo "<a href=\"forum.php?page=th&th_id=" . $id . "&p=1\">1</a> ";
				echo "<a href=\"forum.php?page=th&th_id=" . $id . "&p=2\">2</a> ";
				echo '... ';	
				for ($i = ($page - 1); $i <= ($page + 1); $i++) {
					echo ($i == $page)?"<span class=\"current\">" . $i . "</span>" . " ":"<a href=\"forum.php?page=th&th_id=" . $id . "&p=" . $i . "\">" . $i . "</a> ";
				}				
				echo '... ';
				echo "<a href=\"forum.php?page=th&th_id=" . $id . "&p=" . ($numpages - 1) . "\">" . ($numpages - 1) . "</a> ";
				echo "<a href=\"forum.php?page=th&th_id=" . $id . "&p=" . $numpages . "\">" . $numpages . "</a> ";	
			}
		}
	}
	//Display the 'Next' link
	echo ($page != $numpages && $numpages > 1)?"<a href=\"forum.php?page=th&th_id=" . $id . "&p=" . ($page+1) . "\">&#9658;</a> ":"";
	echo '</div>';
	echo '</td></tr>';
	echo '</table>';
	// End of Pagination
$db->execute("update `forum_thread` set `view`=`view`+1 WHERE `id`=?", array($id));
// Comment Form
if ($rows['locked'] == 0) {
echo '<table id="forum-list">';
echo '<form name="form1" method="post" action="forum.php?page=wcreate_rep">';
echo "<input name=\"name\" type=\"hidden\" value=\"" . $player->id . "\">";
echo "<input name=\"id\" type=\"hidden\" value=\"" . $id . "\">";
echo "<input name=\"p\" type=\"hidden\" value=\"" . ($_GET['p'] ?? 1) . "\">";
echo "<input name=\"cat_id\" type=\"hidden\" value=\"" . $rows['id'] . "\">";
echo '<tr>';
echo '<th align="left"><b>Responder</b></th>';
echo '</tr>';
echo '<tr>';
echo '<td style="border-bottom:0"><br />Texto<br />';
echo '<textarea name="rep_detail" cols="51" rows="8" id="rep_detail"></textarea></td>';
echo '</tr>';
echo '<tr>';
echo '<td style="border-top:0">';
echo '<input type="submit" name="submit" value="Enviar"> <input type="reset" name="Submit2" value="Limpar"></td>';
echo '</tr>';
echo '</form>';
echo '</table>';
} else {
	echo "Este tópico está trancado.";
}
break;

case 'create_th':  // Create Thread Form
require_once("templates/themes/" . $setting->theme . "/private_header.php");
if(is_number($catname['id'])) {
} else {
	echo "Categoria inválida. <br />";
	echo '<a href="forum.php">Voltar ao fórum</a>';
	require_once("templates/themes/" . $setting->theme . "/private_footer.php");
	exit;
}
echo "<a href=\"forum.php?page=cat&c_id=" . $catname['id'] . "\">Voltar à categoria</a>";
echo '<br /><br />';
echo '<table id="forum-list">';
echo '<form id="form1" name="form1" method="post" action="forum.php?page=wcreate_th">';
echo "<input name=\"name\" type=\"hidden\" value=\"" . $player->id . "\">";
echo "<input name=\"cat_id\" type=\"hidden\" value=\"" . $catname['id'] . "\">";
echo '<tr>';
echo '<th align="left" colspan="3">Criar tópico</th>';
echo '</tr>';
echo '<tr>';
echo '<td style="border-bottom:0">';
echo 'Título<br />';
echo '<input name="title" type="text" id="title" size="60" /><br />';
echo 'Texto<br />';
echo '<textarea name="detail" cols="51" rows="8" id="detail"></textarea><br />';
echo '</td>';
echo '</tr>';
echo '<tr>';
echo '<td style="border-top:0"><input type="submit" name="Submit" value="Enviar" /> <input type="reset" name="Submit2" value="Limpar" /></td>';
echo '</tr>';
echo '</form>';
echo '</table>';
break;

case 'wcreate_th':  // Create Thread (write to table)
if ((strlen($_POST['title'])) < 3 ||  (strlen($_POST['title']) > 50)) {
	require_once("templates/themes/" . $setting->theme . "/private_header.php");
	echo "O título deve ter de 3 a 50 letras. <br />";
	echo "<a href=forum.php?page=cat&c_id=" . $_POST['cat_id'] . ">Voltar à categoria</a>";
	require_once("templates/themes/" . $setting->theme . "/private_footer.php");
	exit;
}
if((strlen($_POST['detail'])) < 3) {
	require_once("templates/themes/" . $setting->theme . "/private_header.php");
	echo "O texto é curto demais. <br />";
	echo "<a href=forum.php?page=cat&c_id=" . $_POST['cat_id'] . ">Voltar à categoria</a>";
	require_once("templates/themes/" . $setting->theme . "/private_footer.php");
	exit;
}
$title=Clean($_POST['title']);
$detail=Clean($_POST['detail']);
$name=$player->id;
$cat_id=$_POST['cat_id'];
if ((int)$db->getone('select count(*) from forum_category where id=? and access<=?', array($cat_id, $player->gm_rank)) == 0) { header('Location: forum.php'); exit; }
$datetime = date("Y-m-d H:i:s"); // create date and time 
$result = $db->execute("INSERT INTO `forum_thread`(title, detail, name, datetime, recent, cat_id) VALUES (?,?,?,?,?,?)", array($title, $detail, $name, $datetime, $datetime, $cat_id));
header("Location: forum.php?page=cat&c_id=" . $cat_id . "");
exit;
break;

case 'edit_th':  // Editar tópico Form
if (!$rows['id']) { header('Location: forum.php'); exit; }
require_once("templates/themes/" . $setting->theme . "/private_header.php");
if ($player->gm_rank >= 75 || ($rows['name'] == $player->id && $rows['locked'] == 0)) {
	$query = $db->execute("SELECT * FROM `forum_thread` WHERE `id`=?", array($rows['id']));
	$thread = $query->fetchrow();
	require_once("templates/themes/" . $setting->theme . "/private_header.php");
	echo "<a href=\"forum.php?page=th&th_id=" . $thread['id'] . "\">Voltar ao tópico</a>";
	echo '<br /><br />';
	echo '<table id="forum-list">';
	echo "<form method=\"post\" action=\"forum.php?page=wedit_th\">";
	echo "<input type=hidden name=\"id\" value=\"" . $thread['id'] . "\">";
	echo '<tr>';
	echo '<th colspan="2">Editar tópico</th>';
	echo '</tr>';
	echo '<tr>';
	echo '<td width="20%">Título</td>';
	echo "<td>" . $thread['title'] . "</td>";
	echo '</tr>';
	echo '<tr>';
	echo '<td>Texto</td>';
	echo "<td><textarea name=\"detail\" cols=\"45\" rows=\"8\">" . str_replace('<br />', '', showClean($thread['detail'])) . "</textarea></td>";
	echo '</tr>';
	echo '<tr>';
	echo '<td> </td>';
	echo '<td><input type="submit" value="Salvar"></td>';
	echo '</tr>';
	echo '</form>';
	echo '</table>';
}
	break;

case 'wedit_th':  // Editar tópico (write to table)
$rows = $db->row("SELECT * FROM `forum_thread` WHERE `id`=?", array($_POST['id'] ?? 0)) ?: $rows;
if ($player->gm_rank >= 75 || ($rows['name'] == $player->id && $rows['locked'] == 0)) {
	if(is_number($_POST['id'])) {
	} else {
		require_once("templates/themes/" . $setting->theme . "/private_header.php");
		echo "Tópico inválido. <br />";
		echo '<a href="forum.php">Voltar ao fórum</a>';
		require_once("templates/themes/" . $setting->theme . "/private_footer.php");
		exit;
	}
	if((strlen($_POST['detail'])) < 3) {
		require_once("templates/themes/" . $setting->theme . "/private_header.php");
		echo "Texto inválido. <br />";
		echo '<a href="forum.php">Voltar ao fórum</a>';
		require_once("templates/themes/" . $setting->theme . "/private_footer.php");
		exit;
	}
	$query = $db->execute("UPDATE `forum_thread` SET `detail`=? WHERE `id`=?", array(Clean($_POST['detail']), $_POST['id']));
	header("Location: forum.php?page=th&th_id=" . $_POST['id'] . "");
	exit;
}
break;

case 'move_th':  // Mover tópico Form
if ($player->gm_rank >= 75) {	
	require_once("templates/themes/" . $setting->theme . "/private_header.php");
	echo "<a href=\"forum.php?page=th&th_id=" . $rows['id'] . "\">Voltar ao tópico</a>";
	echo '<br /><br />';
	echo '<table id="forum-list">';
	echo "<form method=\"post\" action=\"forum.php?page=wmove_th\">";
	echo "<input type=hidden name=\"id\" value=\"" . $rows['id'] . "\">";
	echo '<tr>';
	echo '<th colspan="2">Mover tópico</th>';
	echo '</tr>';
	echo '<tr>';
	echo '<td width="40%">Título</td>';
	echo "<td>" . $rows['title'] . "</td>";
	echo '</tr>';
	echo '<tr>';
	echo '<td>Texto</td>';
	echo "<td><textarea name=\"detail\" cols=\"35\" rows=\"8\" readonly>" . $rows['detail'] . "</textarea></td>";
	echo '</tr>';
	echo '<tr>';
	echo '<td>Categoria atual</td>';
	echo "<td>" . $catname['name'] . "</td>";
	echo '</tr>';	
	echo '<tr>';
	echo '<td>Mover para</td>';
	echo '<td><select name="new_cat">';
	$query2 = $db->execute("SELECT * FROM `forum_category`");
	while ($cats = $query2->fetchrow()) {
	echo "<option value=\"" . $cats['id'] . "\" >" . $cats['name'] . "</option>";
	}
	echo '</select></td>';
	echo '</tr>';
	echo '<tr>';
	echo '<td> </td>';
	echo '<td><input type="submit" value="Mover"></td>';
	echo '</tr>';	
	echo '</form>';
	echo '</table>';	
}
break;

case 'wmove_th': // Mover tópico (write to table)
if ($player->gm_rank >= 75) {
	if(is_number($_POST['new_cat'])) {
	} else {
		require_once("templates/themes/" . $setting->theme . "/private_header.php");
		echo "Categoria inválida. <br />";
		echo '<a href="forum.php">Voltar ao fórum</a>';
		require_once("templates/themes/" . $setting->theme . "/private_footer.php");
		exit;
	}
	$query = $db->execute("UPDATE `forum_thread` SET `cat_id`=? WHERE `id`=?", array(($_POST['new_cat']), $_POST['id']));
	$query2 = $db->execute("UPDATE `forum_reply` SET `cat_id`=? WHERE `th_id`=?", array(($_POST['new_cat']), $_POST['id']));
	header("Location: forum.php?page=th&th_id=" . $_POST['id'] . "");
}
	break;

case 'sticky_th': // Stick Thread to top of list
if ($player->gm_rank >= 75) {
	$query = $db->execute("UPDATE `forum_thread` SET sticky=? WHERE id=?", array($_GET['sticky'], $id));
	header("Location: forum.php?page=th&th_id=" . $id . "");
	exit;
}
	break;

case 'lock_th': // Close thread to new replies
if ($player->gm_rank >= 75) {
	$query = $db->execute("UPDATE `forum_thread` SET locked=? WHERE id=?", array($_GET['lock'], $id));
	header("Location: forum.php?page=th&th_id=" . $id . "");
	require_once("templates/themes/" . $setting->theme . "/private_footer.php");
	exit;
}
break;

case 'delete_th':  // Delete Thread
if ($player->gm_rank >= 75 || ($rows['name'] == $player->id && $rows['locked'] == 0)) {
	$query = $db->execute("DELETE FROM `forum_thread` WHERE id=?", array($id));
	$query2 = $db->execute("DELETE FROM `forum_reply` WHERE th_id=?", array($id));
	header("Location: forum.php?page=cat&c_id=" . $rows['cat_id']. "");
	exit;
}
break;

case 'wcreate_rep':  // Create Reply (write to table)
$id = $_POST['id'];
$rep_detail = Clean($_POST['rep_detail']); 
$p = $_POST['p'];

if(strlen($rep_detail) < 3) {
	require_once("templates/themes/" . $setting->theme . "/private_header.php");
	echo "A resposta é curta demais. <br />";
	echo "<a href=\"forum.php?page=th&th_id=" . $id . "&p=" . $p ."\">Voltar ao tópico</a>";
	require_once("templates/themes/" . $setting->theme . "/private_footer.php");
	exit;
}
// check if thread is locked (stops ppl from using $_GET to hack into your locked threads)
$lock = $db->row("select t.locked, t.cat_id from forum_thread t join forum_category c on c.id=t.cat_id where t.id=? and c.access<=?", array($id, $player->gm_rank)) ?: array('locked' => 1, 'cat_id' => 0);
$lock_test = $lock['locked'];
$cat_id = $lock['cat_id'];
if ($lock_test == 1) {
header("Location: forum.php?page=th&th_id=" . $id . "");
exit;
}
// Find highest reply number. 
$result = $db->execute("SELECT max(`rep_id`) AS Maxrep_id FROM `forum_reply` WHERE `th_id`=?", array($id));
$rows = $result->fetchrow();
// add + 1 to highest reply number and keep it in variable name "$Max_id". if there no reply yet set it = 1 
if ($rows) {
	$Max_id = $rows['Maxrep_id']+1;
} else {
	$Max_id = 1;
}


$datetime = date("Y-m-d H:i:s"); // create date and time 
// Insert reply 
$result2 = $db->execute("INSERT INTO `forum_reply` (`th_id`, `rep_id`, `rep_name`, `rep_detail`, `rep_datetime`, `cat_id`) VALUES (?,?,?,?,?,?)", array($id, $Max_id, $player->id, $rep_detail, $datetime, $cat_id));
if($result2){
	require_once("templates/themes/" . $setting->theme . "/private_header.php");
	echo "Resposta enviada.<br>";
	echo "<a href='forum.php?page=th&th_id=".$id."'>Ver sua resposta</a>";
	// If added new reply, add value +1 in reply column 
	$datetime = date("Y-m-d H:i:s"); // create date and time 
	$result3 = $db->execute("UPDATE `forum_thread` SET `reply`=?, `recent`=? WHERE `id`=?", array($Max_id, $datetime, $id));
}
break;

case 'edit_rep':  // Editar resposta Form
$query = $db->execute("SELECT * FROM `forum_reply` WHERE `th_id`=? AND `rep_id`=? ", array($_GET['th_id'] ?? 0, $_GET['id'] ?? 0));
$reply = $query->fetchrow() ?: array('rep_name' => 0, 'th_id' => 0, 'rep_id' => 0, 'rep_detail' => '');
if ($player->gm_rank >= 75 || $reply['rep_name'] == $player->id) {
	$query2 = $db->execute("SELECT * FROM `forum_thread` WHERE `id`=?", array($_GET['th_id']));
	$reply2 = $query2->fetchrow();
	if (!$reply2 || !$reply['rep_id']) { header('Location: forum.php'); exit; }
	$rep_detail = showClean($reply['rep_detail']);
	require_once("templates/themes/" . $setting->theme . "/private_header.php");
	echo "<a href=\"forum.php?page=th&th_id=" . $_GET['th_id'] . "\">Voltar ao tópico</a>";
	echo '<br /><br />';
	echo '<table id="forum-list">';
	echo "<form method=\"post\" action=\"forum.php?page=wedit_rep\">";
	echo "<input type=hidden name=\"th_id\" value=\"" . $reply2['id'] . "\">";
	echo "<input type=hidden name=\"id\" value=\"" . $reply['rep_id'] . "\">";
	echo '<tr>';
	echo '<th colspan="2">Editar resposta</th>';
	echo '</tr>';
	echo '<tr>';
	echo '<td width="20%">Título</td>';
	echo "<td>" . $reply2['title'] . "</td>";
	echo '</tr>';
	echo '<tr>';
	echo '<td>Texto</td>';
	echo "<td><textarea name=\"reply\" cols=\"45\" rows=\"8\">" . $rep_detail . "</textarea></td>";
	echo '</tr>';
	echo '<tr>';
	echo '<td> </td>';
	echo '<td><input type="submit" value="Salvar"></td>';
	echo '</tr>';
	echo '</form>';
	echo '</table>';
} else {
	require_once("templates/themes/" . $setting->theme . "/private_header.php");
	echo "Você não pode editar esta resposta.<br /> <a href=\"forum.php?page=th&th_id=" . $_GET['th_id'] . "\">Voltar ao tópico</a>";
	require_once("templates/themes/" . $setting->theme . "/private_footer.php");
	exit;
}
break;

case 'wedit_rep':  // Editar resposta (write to table)
$comment = Clean($_POST['reply']);

if(strlen($comment) < 3) {
	require_once("templates/themes/" . $setting->theme . "/private_header.php");
	echo "Resposta inválida. <br />";
	echo '<a href="forum.php">Voltar ao fórum</a>';
	require_once("templates/themes/" . $setting->theme . "/private_footer.php");
	exit;
}
$query = $db->execute("SELECT * FROM `forum_reply` WHERE `th_id`=? AND `rep_id`=?", array($_POST['th_id'], $_POST['id']));
$reply = $query->fetchrow() ?: array('rep_name' => 0, 'th_id' => 0, 'rep_id' => 0, 'rep_detail' => '');
if ($player->gm_rank >= 75 || $reply['rep_name'] == $player->id) {
	$query = $db->execute("UPDATE `forum_reply` SET `rep_detail`=? WHERE `th_id`=? AND `rep_id`=?", array($comment, $reply['th_id'], $reply['rep_id']));
	header("Location: forum.php?page=th&th_id=" . $reply['th_id'] . "");
	exit;
} else {
	require_once("templates/themes/" . $setting->theme . "/private_header.php");
	echo "Você não pode editar esta resposta.<br /> <a href=\"forum.php?page=th&th_id=" . $reply['th_id'] . "\">Voltar ao tópico</a>";
	require_once("templates/themes/" . $setting->theme . "/private_footer.php");
	exit;
}
break;

case 'delete_rep':  // Delete Reply
$query = $db->execute("SELECT * FROM `forum_reply` WHERE `th_id`=? AND `rep_id`=? ", array($_GET['th_id'] ?? 0, $_GET['id'] ?? 0));
$reply = $query->fetchrow() ?: array('rep_name' => 0, 'th_id' => 0, 'rep_id' => 0, 'rep_detail' => '');
if ($player->gm_rank >= 75 || $reply['rep_name'] == $player->id) {	
	$query = $db->execute("UPDATE `forum_thread` SET `reply`=? WHERE `id`=?", array(max(0, $rows['reply']-1), $reply['th_id']));
	$query2 = $db->execute("DELETE FROM `forum_reply` WHERE th_id=? AND `rep_id`=?", array($reply['th_id'], $reply['rep_id']));
	header("Location: forum.php?page=th&th_id=" . $reply['th_id']. "");
	exit;
} else {
	require_once("templates/themes/" . $setting->theme . "/private_header.php");
	echo "Você não pode apagar esta resposta.<br /> <a href=\"forum.php?page=th&th_id=" . $reply['th_id']. "\">Voltar ao tópico</a>";
	require_once("templates/themes/" . $setting->theme . "/private_footer.php");
	exit;
}
break;

default: //Forum View
include_once("templates/themes/" . $setting->theme . "/private_header.php");
// GM Navigation
if ($player->gm_rank >= 75) {
	echo '<table id="forum-list-b">';
	echo '<tr>';
	echo '<td><a href="forum.php?page=create_cat">Criar categoria</a> / ';
	echo '<a href="forum.php?page=delete_cat">Apagar categoria</a></td>';
	echo '</tr>';
	echo '</table>';
}
// Forum Table start
echo '<table id="forum-list">';
echo '<tr>';
echo '<th width="50%" align="left">Categoria</th>';
echo '<th width="10%" align="center">Tópicos</th>';
echo '<th width="25%" align="center">Tópico mais recente</th>';
echo '</tr>';
// User Threads
$query = $db->execute("SELECT * FROM `forum_category` WHERE `access`=1 ORDER BY id");
while($rows = $query->fetchrow()){ // Start looping table row
	$thread_count = $db->getone("SELECT count(id) as `count` FROM forum_thread WHERE cat_id=?", array($rows['id']));
	$last_thread = $db->execute("SELECT title, name, datetime FROM forum_thread WHERE cat_id=? ORDER BY datetime desc", array($rows['id']));
	$recent_thread = $last_thread->fetchrow() ?: array('title' => NULL);
	echo '<tr>';
	echo "<td align=\"left\"><b><a href=\"forum.php?page=cat&c_id=" . $rows['id'] . "\">" . showClean($rows['name']) . "</a>";
	echo "</b><br />" . showClean($rows['descript']);
	if ($player->gm_rank >= 75) {
		echo "<br /><a href=\"forum.php?page=edit_cat&c_id=" . $rows['id'] . "\">Editar categoria</a>";
	}
	echo '</td>';
	echo "<td align=\"center\">" . $thread_count . "</td>";
	if ($recent_thread['title'] == NULL) {
		echo "<td align=\"center\">Nenhum tópico<br />";
	} else {
		echo "<td align=\"center\">" . $recent_thread['title'] . "<br />";
		echo "por <a href=\"profile.php?id=" . player_name($recent_thread['name'], $db) . "\">" . player_name($recent_thread['name'], $db) . "</a><br />";
		echo date('d/m/Y H:i',strtotime($recent_thread['datetime']));
	}
	echo '</td></tr>';
}
// Admin Threads
if ($player->gm_rank >= 75) {
	$query = $db->execute("SELECT * FROM `forum_category` WHERE `access`>=75 ORDER BY id");
	while($rows = $query->fetchrow()){ // Start looping table row
		$thread_count = $db->getone("SELECT count(id) as `count` FROM forum_thread WHERE cat_id=?", array($rows['id']));
		$last_thread = $db->execute("SELECT title, name, datetime FROM forum_thread WHERE cat_id=? ORDER BY datetime desc", array($rows['id']));
		$recent_thread = $last_thread->fetchrow() ?: array('title' => NULL);
		echo '<tr>';
		echo "<td align=\"left\"><b><a href=\"forum.php?page=cat&c_id=" . $rows['id'] . "\">" . showClean($rows['name']) . "</a>";
		echo "</b><br />" . showClean($rows['descript']);
		if ($player->gm_rank >= 75) {
			echo "<br /><a href=\"forum.php?page=edit_cat&c_id=" . $rows['id'] . "\">Editar categoria</a>";
		}
		echo "</td>";		
		echo "<td align=\"center\">" . $thread_count . "</td>";
		if ($recent_thread['title'] == NULL) {
			echo "<td align=\"center\">Nenhum tópico<br />";
		} else {
			echo "<td align=\"center\">" . $recent_thread['title'] . "<br />";
		echo "por <a href=\"profile.php?id=" . player_name($recent_thread['name'], $db) . "\">" . player_name($recent_thread['name'], $db) . "</a><br />";
			echo date('d/m/Y H:i',strtotime($recent_thread['datetime']));
		}
		echo '</td></tr>';
	}
}
echo '</table>';
break;
}

require_once("templates/themes/" . $setting->theme . "/private_footer.php");
?>