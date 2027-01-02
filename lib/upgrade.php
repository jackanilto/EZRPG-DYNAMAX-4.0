<?php
/**
 * Ajustes do banco entre versões. core.php chama sozinho quando os arquivos são
 * atualizados, então não é preciso rodar o instalador. Pode repetir sem estragar nada.
 */
const DB_VERSION = 58;

function upgrade_db(GameDB $db): void
{
    if (!$db->getone("select get_lock('rpg_dynamax_upgrade', 15)")) return; // outra visita está cuidando disso
    try {
        // 5.1: ferimentos e recuperação dos monstros
        $db->raw('create table if not exists `monster_wounds` (`player_id` int not null, `monster_id` int not null, `hp` int not null, `time` int not null, primary key (`player_id`,`monster_id`)) engine=InnoDB default charset=utf8mb4');
        if (!$db->getone("select 1 from information_schema.columns where `table_schema`=database() and `table_name`='monsters' and `column_name`='regen_min'")) {
            $db->raw('alter table `monsters` add `regen_min` int not null default 0');
        }
        // Sempre mais devagar que o jogador, que leva cerca de 1 h 40 min para se curar pelo cron.
        $known = ['Unded_Man.jpg' => 540, 'LobMan.jpg' => 180, 'Tree_Monster.jpg' => 270, 'Horn_boi.jpg' => 450, 'Hair_Snow.jpg' => 360,
            'aguia_fire.jpg' => 225, 'Skull_veira.jpg' => 720, 'Uni_Horse.jpg' => 270, 'EyeLight_Horn.jpg' => 405, 'Crystal_lord.jpg' => 315, 'Rei_das_Cinzas.svg' => 540];
        $style = ['equilibrado' => 360, 'agressivo' => 420, 'cauteloso' => 270, 'astuto' => 315, 'furioso' => 480];
        // 5.7.1: até a 5.7 o ritmo era três vezes mais rápido. Troca só quem ainda usa o valor antigo.
        $was = (int)$db->getone("select `value` from `settings` where `name`='db_version'");
        if ($was > 0 && $was < 58) foreach ($db->execute('select `id`,`image_path`,`personality`,`regen_min` from `monsters`')->all() as $m) {
            $v = $known[basename($m['image_path'])] ?? $style[$m['personality']] ?? 360;
            if ((int)$m['regen_min'] * 3 === $v) $db->execute('update `monsters` set `regen_min`=? where `id`=?', [$v, (int)$m['id']]);
        }
        foreach ($db->execute('select `id`,`image_path`,`personality` from `monsters` where `regen_min`<1')->all() as $m) {
            $db->execute('update `monsters` set `regen_min`=? where `id`=?', [$known[basename($m['image_path'])] ?? $style[$m['personality']] ?? 360, (int)$m['id']]);
        }
        // 5.2: poções e bufs
        $db->raw('create table if not exists `player_buffs` (`player_id` int not null, `effect` varchar(20) not null, `amount` int not null, `item_id` int not null, `started` int not null, `until` int not null, primary key (`player_id`,`effect`), key `until` (`until`)) engine=InnoDB default charset=utf8mb4');
        $has = function ($t, $c) use ($db) { return (bool)$db->getone('select 1 from information_schema.columns where `table_schema`=database() and `table_name`=? and `column_name`=?', [$t, $c]); };
        if (!$has('players', 'energy_potions')) $db->raw('alter table `players` add `energy_potions` int not null default 0');
        if (!$has('blueprint_items', 'effect')) {
            $db->raw("alter table `blueprint_items` modify `type` enum('weapon','armour','potion') not null, add `effect` varchar(20) not null default '', add `duration` int not null default 0");
            foreach ([
                ['Poção de vida pequena', 'Um gole e as feridas menores fecham.', 'vida', 25, 0, 60],
                ['Poção de vida grande', 'Para quando a situação ficou feia.', 'vida', 50, 0, 160],
                ['Poção de energia pequena', 'Amarga, mas acorda qualquer um.', 'energia', 3, 0, 180],
                ['Poção de energia grande', 'Fôlego de sobra para mais lutas.', 'energia', 6, 0, 340],
                ['Elixir de força', 'Os braços pesam menos, a espada também.', 'forca', 15, 20, 200],
                ['Elixir de agilidade', 'O mundo parece andar mais devagar.', 'agilidade', 15, 20, 180],
                ['Elixir de vigor', 'O corpo aguenta bem mais pancada.', 'vigor', 15, 30, 190],
            ] as $i) {
                $db->autoexecute('blueprint_items', array_combine(['name', 'description', 'effect', 'effectiveness', 'duration', 'price'], $i) + ['type' => 'potion']);
            }
        }
        // 5.3: cada peça no seu espaço
        if (!$has('blueprint_items', 'slot')) {
            $db->raw("alter table `blueprint_items` add `slot` varchar(12) not null default ''");
            foreach ([
                ['escudo', ['Escudo de madeira', 'Tábuas firmes com borda de ferro.', 2, 140], ['Escudo de aço', 'Aguenta pancada de minotauro.', 3, 620], ['Escudo do sol', 'Brilha mesmo na escuridão.', 4, 2000]],
                ['elmo', ['Capuz de couro', 'Simples, mas protege a cabeça.', 1, 90], ['Elmo de aço', 'Com viseira que não atrapalha a visão.', 2, 480], ['Elmo do dragão', 'Tem uma crista vermelha como fogo.', 3, 1700]],
                ['pernas', ['Calça de couro', 'Resistente e fácil de correr.', 1, 90], ['Perneiras de aço', 'Joelhos bem guardados.', 2, 480], ['Perneiras reais', 'Feitas para a guarda do rei.', 3, 1700]],
                ['botas', ['Botas de viagem', 'Já andaram muito.', 1, 80], ['Botas de aço', 'Passo firme, pisada pesada.', 1, 400], ['Botas do vento', 'Quase não tocam o chão.', 2, 1600]],
                ['capa', ['Capa de lã', 'Esconde os movimentos do corpo.', 1, 80], ['Capa do patrulheiro', 'Azul como a noite na floresta.', 2, 450], ['Manto real', 'Tecido com fios encantados.', 2, 1600]],
                ['luvas', ['Luvas de couro', 'A arma não escapa da mão.', 1, 110], ['Manoplas de aço', 'Mais peso em cada golpe.', 2, 560], ['Manoplas do titã', 'Dizem que racham pedra.', 3, 1900]],
                ['colar', ['Colar de osso', 'Lembrança da primeira caçada.', 1, 110], ['Colar de safira', 'Acalma a mente e firma o braço.', 1, 420], ['Colar do dragão', 'O rubi pulsa durante a luta.', 2, 1700]],
                ['anel', ['Anel de bronze', 'Um começo.', 1, 110], ['Anel de safira', 'Gelado ao toque.', 2, 560], ['Anel de rubi', 'Arde quando há perigo.', 3, 1900]],
            ] as $s) {
                foreach (array_slice($s, 1) as $i) $db->autoexecute('blueprint_items', array_combine(['name', 'description', 'effectiveness', 'price'], $i) + ['type' => 'armour', 'slot' => $s[0]]);
            }
        }
        $db->execute("update `blueprint_items` set `slot`=if(`type`='weapon','arma','peito') where `slot`='' and `type` in ('weapon','armour')");
        // 5.4: cidade, minas, caça e pesca
        $db->raw('create table if not exists `player_mining` (`player_id` int not null, `mine_id` int not null, `pay` int not null, `hours` tinyint not null, `started` int not null, primary key (`player_id`)) engine=InnoDB default charset=utf8mb4');
        $db->raw('create table if not exists `player_day` (`player_id` int not null, `day` varchar(10) not null, `caca` int not null default 0, `pesca` int not null default 0, `mine_hours` int not null default 0, primary key (`player_id`)) engine=InnoDB default charset=utf8mb4');
        if (!$has('mines', 'id')) {
            $db->raw("alter table `blueprint_items` modify `type` enum('weapon','armour','potion','goods') not null");
            foreach ([
                ['campo', 1, 'Lebre', 'Rápida e arisca.', 6], ['campo', 2, 'Raposa', 'Pelo ruivo muito procurado.', 15], ['campo', 3, 'Veado-branco', 'Dizem que dá sorte a quem o vê.', 48],
                ['floresta', 1, 'Javali', 'Cuidado com as presas.', 16], ['floresta', 2, 'Cervo', 'Silencioso entre as árvores.', 40], ['floresta', 3, 'Urso-negro', 'Dono da floresta.', 125],
                ['montanha', 1, 'Cabra-montesa', 'Sobe onde ninguém sobe.', 34], ['montanha', 2, 'Lobo-cinzento', 'Nunca anda longe do bando.', 85], ['montanha', 3, 'Leopardo-das-neves', 'Quase invisível na neve.', 270],
                ['lago', 1, 'Tilápia', 'Boa para o almoço.', 6], ['lago', 2, 'Carpa', 'Vive no fundo do lago.', 15], ['lago', 3, 'Carpa dourada', 'Brilha como moeda nova.', 48],
                ['rio', 1, 'Truta', 'Gosta de água gelada.', 16], ['rio', 2, 'Dourado', 'Briga até o fim.', 40], ['rio', 3, 'Pintado gigante', 'Precisa de dois para carregar.', 125],
                ['mar', 1, 'Robalo', 'O preferido das tavernas.', 34], ['mar', 2, 'Atum', 'Forte e veloz.', 85], ['mar', 3, 'Peixe-espada', 'Um duelo em alto-mar.', 270],
            ] as $i) $db->autoexecute('blueprint_items', array_combine(['effect', 'effectiveness', 'name', 'description', 'price'], $i) + ['type' => 'goods']);
            $h = (int)($db->getone("select `header_id` from `links` where `file`='home.php' limit 1") ?: $db->getone('select `id` from `headers` order by `position`,`id` limit 1'));
            foreach ([['Cidade', 'city.php', 1], ['Mina', 'mine.php', 8], ['Caça e pesca', 'hunt.php', 8]] as $l) {
                if ($h && !$db->getone('select 1 from `links` where `file`=?', [$l[1]])) $db->autoexecute('links', ['name' => $l[0], 'file' => $l[1], 'addin' => '', 'header_id' => $h, 'position' => $l[2]]);
            }
            // Por último: esta tabela é o sinal de que tudo acima já foi feito.
            $db->raw('create table `mines` (`id` int not null auto_increment, `name` varchar(60) not null, `level` int not null, `pay` int not null, primary key (`id`)) engine=InnoDB default charset=utf8mb4');
            foreach ([['Mina de carvão', 1, 160], ['Mina de ferro', 5, 400], ['Mina de prata', 10, 900], ['Mina de ouro', 16, 1600], ['Mina de cristal', 22, 3000]] as $m) $db->autoexecute('mines', array_combine(['name', 'level', 'pay'], $m));
        }
        // 5.5: forja e materiais
        $db->raw('create table if not exists `player_materials` (`player_id` int not null, `material` varchar(12) not null, `qty` int not null, primary key (`player_id`,`material`)) engine=InnoDB default charset=utf8mb4');
        if (!$has('items', 'plus')) $db->raw('alter table `items` add `plus` tinyint not null default 0');
        if (!$has('market', 'plus')) $db->raw('alter table `market` add `plus` tinyint not null default 0');
        if (!$has('player_mining', 'ore')) $db->raw("alter table `player_mining` add `ore` varchar(12) not null default ''");
        if (!$has('mines', 'ore')) {
            $db->raw("alter table `mines` add `ore` varchar(12) not null default 'carvao'");
            foreach (['ferro', 'prata', 'ouro', 'cristal'] as $o) $db->execute('update `mines` set `ore`=? where `name`=?', [$o, 'Mina de ' . $o]);
            $h = (int)$db->getone("select `header_id` from `links` where `file`='mine.php' limit 1");
            if ($h && !$db->getone("select 1 from `links` where `file`='forge.php'")) $db->autoexecute('links', ['name' => 'Forja', 'file' => 'forge.php', 'addin' => '', 'header_id' => $h, 'position' => 8]);
        }
        // 5.6: missões, história e recuperação de senha
        $db->raw('create table if not exists `player_quests` (`player_id` int not null, `slot` tinyint not null, `day` varchar(10) not null, `event` varchar(12) not null, `target` int not null default 0, `goal` int not null default 0, `done` int not null default 0, `gold` int not null default 0, `exp` int not null default 0, `material` varchar(12) not null default \'\', `qty` int not null default 0, `claimed` tinyint not null default 0, primary key (`player_id`,`slot`)) engine=InnoDB default charset=utf8mb4');
        $db->raw('create table if not exists `player_story` (`player_id` int not null, `chapter` tinyint not null default 1, `progress` int not null default 0, `streak` int not null default 0, `last_full` varchar(10) not null default \'\', primary key (`player_id`)) engine=InnoDB default charset=utf8mb4');
        $db->raw('create table if not exists `password_resets` (`id` int not null auto_increment, `player_id` int not null, `token` char(64) not null, `ip` varchar(45) not null, `created` int not null, `used` tinyint not null default 0, primary key (`id`), unique key `token` (`token`), key `player_id` (`player_id`), key `ip` (`ip`)) engine=InnoDB default charset=utf8mb4');
        if (!$has('monsters', 'story')) {
            $db->raw('alter table `monsters` add `story` tinyint not null default 0');
            $db->autoexecute('monsters', ['username' => 'Rei das Cinzas', 'image_path' => 'Rei_das_Cinzas.svg', 'level' => 12, 'intelligence' => 8, 'personality' => 'astuto', 'strength' => 27, 'vitality' => 15, 'agility' => 14, 'hp' => 460, 'maxhp' => 460, 'gold' => 500, 'regen_min' => 540, 'story' => 1]);
            $h = (int)$db->getone("select `header_id` from `links` where `file`='city.php' limit 1");
            if ($h && !$db->getone("select 1 from `links` where `file`='quests.php'")) $db->autoexecute('links', ['name' => 'Missões', 'file' => 'quests.php', 'addin' => '', 'header_id' => $h, 'position' => 1]);
        }
        if (!$has('monsters', 'body')) $db->raw("alter table `monsters` add `body` varchar(20) not null default ''"); // 5.7: corpo na luta animada
        $db->execute("insert ignore into `settings` (`name`,`value`) values ('register_ip_day','5'),('site_url',''),('mail_from','')");
        $db->execute("insert ignore into `settings` (`name`,`value`) values ('city_name','Vila da Brasa')");
        $db->execute("insert ignore into `settings` (`name`,`value`) values ('avatar_side','esquerda')");
        $db->execute("insert into `settings` (`name`,`value`) values ('db_version',?) on duplicate key update `value`=?", [(string)DB_VERSION, (string)DB_VERSION]);
    } finally {
        $db->execute("select release_lock('rpg_dynamax_upgrade')");
    }
}
