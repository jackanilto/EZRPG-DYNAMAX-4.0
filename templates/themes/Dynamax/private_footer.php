</main>
<?php if ($layout['sidebar2']): ?><aside class="lado" aria-label="Destaques"><?php if (($setting->avatar_side ?? '') === 'direita') echo avatar_card($db, $player); insert_addins(3, $player, $setting, $lang, $db); ?></aside><?php endif; ?>
</div>
<footer class="rodape"><?= e($config_name) ?>, baseado no ezRPG DynaMax. <a href="creditos.php">Créditos e licença</a></footer>
<nav class="atalho-celular" aria-label="Atalhos">
<?php foreach ([['home.php', 'home', 'Início'], ['monster.php', 'monster', 'Monstros'], ['search.php', 'explore', 'Explorar'], ['city.php', 'city', 'Cidade']] as $__a): ?>
<a href="<?= $__a[0] ?>"<?= $__a[0] === ($__now ?? '') ? ' aria-current="page"' : '' ?>><?= icon($__a[1]) . $__a[2] ?></a>
<?php endforeach; ?>
<button type="button" id="abrir-menu" aria-expanded="false" aria-controls="menu"><?= icon('menu') ?>Menu</button>
</nav>
</body>
</html>
