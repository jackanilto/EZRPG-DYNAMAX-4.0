<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?=e($config_name)?>: <?=PAGENAME?></title>
<link rel="stylesheet" type="text/css" href="./templates/main.php" />
<script language="JavaScript" src="./lib/script.js">
</script>
<link rel="stylesheet" type="text/css" href="templates/game.css" />
</head>
<body>
<div id="wrapper">
	<div id="header">
		<div id="header-text">
			<?=e($config_name)?>
		</div>
	</div>
<?php insert_addins(1, $player, $setting, $lang, $db); ?>
<?php require_once($current_wrap);?>