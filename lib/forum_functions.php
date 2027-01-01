<?php
// Prepara o texto para gravar: o HTML fica sempre escapado
function Clean($str) {
	return htmlspecialchars(trim((string)$str), ENT_QUOTES, 'UTF-8');
}

// Mostra o texto do fórum. Arruma as barras dos textos antigos e escapa de novo
// qualquer HTML que tenha sido gravado sem proteção em versões anteriores.
function showClean($str) {
	$str = str_replace(array('\r\n', '\n', "\\'", '\\"'), array("\n", "\n", "'", '"'), (string)$str);
	$str = preg_replace('#<br\s*/?>\r?\n?#i', "\n", $str);
	return htmlspecialchars($str, ENT_QUOTES, 'UTF-8', false);
}

// Convert bbcode tags to html
function bbCode($str)
{
	$str = str_replace("<BR>", "<br />", $str); //Valid xHTML
	$str = str_replace("grrr", "<img src=\"images/angry.png\" />", $str);
 	$str = str_replace("zzz", "<img src=\"images/sleepy.png\" />", $str);
	$str = str_replace("rofl", "<img src=\"images/rofl.png\" />", $str);
	$str = str_replace("8)", "<img src=\"images/cool.png\" />", $str);
	$str = str_replace(":&#039;(", "<img src=\"images/cry.png\" />", $str);
	$str = str_replace(":S", "<img src=\"images/embarrassed.png\" />", $str);
	$str = str_replace(":D", "<img src=\"images/laugh.png\" />", $str);
	$str = str_replace(":(", "<img src=\"images/sad.png\" />", $str);
	$str = str_replace(":*)", "<img src=\"images/shy.png\" />", $str);
	$str = str_replace(":)", "<img src=\"images/smile.png\" />", $str);
	$str = str_replace(":O", "<img src=\"images/surprised.png\" />", $str);
	$str = str_replace(":P", "<img src=\"images/tongue.png\" />", $str);
	$str = str_replace(";)", "<img src=\"images/wink.png\" />", $str);
	$str = str_replace("^_^", "<img src=\"images/cute.png\" />", $str);
	$str = str_replace("@_@", "<img src=\"images/hypnotized.png\" />", $str);
	$str = preg_replace("#\n#i", '<br />', $str);
	$str = preg_replace("#\[(left|right|center)\](.+?)\[/\\1\]#is", "<div align=\"\\1\">\\2</div>", $str); 
	$str = preg_replace("#\[(b|i|u|s)\](.+?)\[/\\1\]#is", "<\\1>\\2</\\1>", $str);
	$str = preg_replace("#\[(url)\=(https?://[^\s\]<>]+?)\](.*?)\[/\\1\]#is", "<a href=\"\\2\">\\3</a>", $str); 
	$str = preg_replace("#\[(url)\](https?://[^\s\[<>]+?)\[/\\1\]#is", "<a href=\"\\2\">\\2</a>", $str); 
	$str = preg_replace("~\[(color)\=([a-z0-9\#]+?)\](.*?)\[/\\1\]~is", "<font color=\"\\2\">\\3</font>", $str); 
	$str = preg_replace("#\[(img)\](https?://[^\s\[<>]+?)\[/\\1\]#is", "<img src=\"\\2\" style='max-width:280px' alt=''/>", $str); 
	$str = preg_replace("#\\[youtube\\](?:https?://\\S*?(?:v=|youtu\\.be/|/v/))?([\\w-]{11})[^\\[]*\\[/youtube\\]#i", "<iframe width=\"320\" height=\"180\" src=\"https://www.youtube-nocookie.com/embed/\\1\" allowfullscreen title=\"YouTube\"></iframe>", $str);
    $str = preg_replace("/\[quote](.*)\[\/quote\]/Uis", "<div>Citação:</div><div style=\"border:solid 1px;\"><br />\\1<br /><br /></div>", $str);
    $str = preg_replace("/\[quote=(.*)](.*)\[\/quote\]/Uis", "<div>Citação de: \\1</div><div style=\"border:solid 1px;\"><br />\\2<br /><br /></div>", $str);
$str = preg_replace("/\[quote=(.*)](.*)\[\/quote\]/Uis", "<div>Citação de: \\1</div><div style=\"border:solid 1px;\"><br />\\2<br /><br /></div>", $str);
    return $str;
}
// Validation test functions (named to be self-explanatory)
function is_number($str)
{
	if(!preg_match("/^\-?\+?[0-9e1-9]+$/",$str))
		return false;
	return true;
}

function is_alpha_numeric($str)
{
	if(!preg_match("/^[A-Za-z0-9]+$/",$str))
		return false;
	return true;
}

function is_date($str)
{
	if(!preg_match("/^(\d){1,2}[-\/](\d){1,2}[-\/]\d{4}$/",$str,$matches))
		return -1;//Bad Date Format
	$T = preg_split("#[-/]#",$str);
	$MON=array(0,31,28,31,30,31,30,31,31,30,31,30,31);
	$M = $T[0];
	$D = $T[1];
	$Y = $T[2];
	return $D>0 && ($D<=$MON[$M] ||	$D==29 && $Y%4==0 && ($Y%100!=0 || $Y%400==0)); 
}

function is_text($str)
{
	if(!preg_match("/^[A-Za-z0-9-\s]+$/",$str))
		return false;
	return true;
}

function is_empty($str)
{
	if(!empty($str)) 
		return true;
	return false;
}
/** Avatar do jogador, pelo id */
function player_avatar($playerid, $db) {
	return basename(avatar_url($db->getone("select `avatar` from `players` where id=?", array((int)$playerid))));
}
