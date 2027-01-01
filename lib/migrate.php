<?php
/**
 * Cria ou atualiza o banco. Pode rodar quantas vezes quiser:
 * só acrescenta o que falta e não apaga jogadores, itens nem mensagens.
 */
function migrate(GameDB $db): array
{
    $done = [];
    $tables = [
        'addins' => "`id` int not null auto_increment, `name` varchar(190) not null, `position` tinyint not null default 0, `link` varchar(190) not null, `ord` tinyint not null default 0, primary key (`id`)",
        'blueprint_items' => "`id` int not null auto_increment, `name` varchar(190) not null, `description` text not null, `type` enum('weapon','armour') not null, `effectiveness` int not null, `price` int not null, primary key (`id`)",
        'forum_category' => "`id` varchar(4) not null, `name` varchar(190) not null, `descript` longtext not null, `access` int not null default 1, primary key (`id`)",
        'forum_reply' => "`th_id` int not null default 0, `rep_id` int not null default 0, `cat_id` int not null default 0, `rep_detail` longtext not null, `rep_datetime` varchar(40) not null, `rep_name` int not null, key `th` (`th_id`,`rep_id`)",
        'forum_thread' => "`id` int not null auto_increment, `title` varchar(255) not null default '', `cat_id` int not null, `detail` longtext not null, `name` varchar(65) not null default '', `datetime` varchar(40) not null, `recent` varchar(40) not null, `view` int not null default 0, `reply` int not null default 0, `sticky` tinyint not null default 0, `locked` tinyint not null default 0, primary key (`id`), key `cat` (`cat_id`)",
        'headers' => "`id` int not null auto_increment, `name` varchar(190) not null, `position` tinyint not null default 0, primary key (`id`)",
        'items' => "`id` int not null auto_increment, `player_id` int not null, `item_id` int not null, `status` enum('equipped','unequipped') not null default 'unequipped', primary key (`id`), key `player` (`player_id`)",
        'layouts' => "`id` int not null auto_increment, `name` varchar(190) not null, `sidebar1` smallint not null, `sidebar2` smallint not null, primary key (`id`)",
        'links' => "`id` int not null auto_increment, `name` varchar(190) not null, `file` varchar(190) not null, `addin` varchar(190) not null default '', `header_id` int not null, `position` tinyint not null default 0, primary key (`id`)",
        'log_errors' => "`id` int not null auto_increment, `msg` text not null, `time` int not null, primary key (`id`)",
        'log_gm' => "`id` int not null auto_increment, `msg` text not null, `time` int not null, primary key (`id`)",
        'mail' => "`id` int not null auto_increment, `to` int not null, `from` int not null, `subject` varchar(255) not null, `body` text not null, `time` int not null, `status` enum('read','unread') not null default 'unread', primary key (`id`), key `to` (`to`)",
        'market' => "`market_id` int not null auto_increment, `item_id` int not null, `item_name` varchar(190) not null, `qty` int not null default 1, `price` int not null, `total_cost` int not null, `seller_id` int not null, `seller` varchar(50) not null, `buyer_id` int not null default 0, `sold` char(1) not null default 'f', primary key (`market_id`), key `sold` (`sold`)",
        'players' => "`id` int not null auto_increment, `username` varchar(190) not null, `password` varchar(255) not null, `email` varchar(190) not null, `rank` varchar(60) not null default 'Member', `gm_rank` int not null default 1, `registered` int not null default 0, `last_active` int not null default 0, `ip` varchar(64) not null default '', `last_ip` varchar(64) not null default '', `avatar` varchar(190) not null default '', `level` int not null default 1, `stat_points` int not null default 5, `gold` int not null default 100, `bank` int not null default 0, `hp` int not null default 50, `maxhp` int not null default 50, `exp` int not null default 0, `maxexp` int not null default 50, `energy` int not null default 10, `maxenergy` int not null default 10, `strength` int not null default 1, `vitality` int not null default 1, `agility` int not null default 1, `interest` tinyint not null default 0, `search` int not null default 100, `kills` int not null default 0, `deaths` int not null default 0, `top_ten` varchar(30) not null default 'level', `ban` int not null default 0, primary key (`id`), key `username` (`username`)",
        'settings' => "`name` varchar(190) not null, `value` varchar(255) not null, unique key `name` (`name`)",
        'user_log' => "`id` int not null auto_increment, `player_id` int not null, `msg` text not null, `full_msg` text, `status` enum('read','unread') not null default 'unread', `time` int not null, primary key (`id`), key `player` (`player_id`)",
        'monsters' => "`id` int not null auto_increment, `username` varchar(190) not null, `level` int not null default 1, `image_path` varchar(255) not null default '', `strength` int not null default 1, `vitality` int not null default 1, `agility` int not null default 1, `hp` int not null default 50, `gold` int not null default 20, primary key (`id`)",
        // novas na versão 4
        'monster_battles' => "`player_id` int not null, `monster_id` int not null, `state` mediumtext not null, `started` int not null, primary key (`player_id`)",
        'monster_memory' => "`player_id` int not null, `monster_id` int not null, `data` text not null, `fights` int not null default 0, `wins` int not null default 0, primary key (`player_id`,`monster_id`)",
    ];

    $have = [];
    foreach ($db->execute('select `table_name` as `t`, `engine` as `e`, `table_collation` as `c` from information_schema.tables where `table_schema`=database()')->all() as $r) $have[strtolower($r['t'])] = $r;
    $fresh = !isset($have['players']);

    foreach ($tables as $t => $def) {
        if (!isset($have[$t])) {
            $db->raw("create table `$t` ($def) engine=InnoDB default charset=utf8mb4");
            $done[] = "Tabela $t criada";
            continue;
        }
        // InnoDB permite desfazer uma operação que falhe no meio (compra, batalha).
        if (strcasecmp((string)$have[$t]['e'], 'InnoDB')) {
            $db->raw("alter table `$t` engine=InnoDB");
            $done[] = "Tabela $t convertida para InnoDB";
        }
        if (stripos((string)$have[$t]['c'], 'utf8mb4') !== 0) {
            $db->raw("alter table `$t` convert to character set utf8mb4");
            $done[] = "Tabela $t convertida para UTF-8";
        }
    }

    $columns = [
        'players' => [
            'sig' => "varchar(255) not null default ''", 'gender' => "varchar(10) not null default '?'",
            'forum_ban' => 'int not null default 0',
        ],
        'monsters' => [
            'image_path' => "varchar(255) not null default ''", 'level' => 'int not null default 1',
            'strength' => 'int not null default 1', 'vitality' => 'int not null default 1', 'agility' => 'int not null default 1',
            'hp' => 'int not null default 50', 'gold' => 'int not null default 20',
            'maxhp' => 'int not null default 0', 'intelligence' => 'int not null default 0',
            'personality' => "varchar(20) not null default ''", 'kills' => 'int not null default 0', 'deaths' => 'int not null default 0',
        ],
    ];
    foreach ($columns as $t => $cols) {
        $has = array_column($db->execute('select lower(`column_name`) as `c` from information_schema.columns where `table_schema`=database() and `table_name`=?', [$t])->all(), 'c');
        foreach ($cols as $c => $def) {
            if (!in_array($c, $has, true)) {
                $db->raw("alter table `$t` add `$c` $def");
                $done[] = "Coluna $t.$c criada";
            }
        }
    }

    // Colunas antigas sem valor padrão impediam o cadastro em bancos atuais.
    if (!$fresh) {
        foreach (['avatar' => "varchar(190) not null default ''", 'last_ip' => "varchar(64) not null default ''", 'ip' => "varchar(64) not null default ''", 'ban' => 'int not null default 0'] as $c => $def) {
            $db->raw("alter table `players` modify `$c` $def");
        }
        $db->raw('alter table `user_log` modify `full_msg` text null');
        $db->raw('alter table `market` modify `buyer_id` int not null default 0');
    }

    seed($db, $done);

    // Monstros sem cérebro definido ganham um, conforme o nível.
    $p = ['equilibrado', 'agressivo', 'cauteloso', 'astuto', 'furioso'];
    foreach ($db->execute("select * from `monsters` where `intelligence`<1 or `maxhp`<1 or `personality`=''")->all() as $m) {
        $db->execute('update `monsters` set `intelligence`=?,`maxhp`=?,`personality`=? where `id`=?', [
            $m['intelligence'] > 0 ? $m['intelligence'] : min(10, 1 + intdiv((int)$m['level'], 3)),
            $m['maxhp'] > 0 ? $m['maxhp'] : max(20, (int)$m['hp']),
            $m['personality'] !== '' ? $m['personality'] : $p[$m['id'] % 5], $m['id'],
        ]);
        $done[] = "Inteligência definida para {$m['username']}";
    }

    require_once __DIR__ . '/upgrade.php';
    upgrade_db($db);

    // Menu: troca a página antiga de monstros e acrescenta os links novos.
    $db->execute("update `links` set `file`='monster.php' where `file`='monsters.php'");
    $header = (int)$db->getone('select `id` from `headers` order by `position`,`id` limit 1');
    foreach ([['Monstros', 'monster.php', 6], ['Minha conta', 'custom.php', 10], ['Como jogar', 'help.php', 11]] as $l) {
        if ($header && !$db->getone('select `id` from `links` where `file`=?', [$l[1]])) {
            $db->autoexecute('links', ['name' => $l[0], 'file' => $l[1], 'addin' => '', 'header_id' => $header, 'position' => $l[2]]);
            $done[] = "Link {$l[0]} no menu";
        }
    }
    return $done;
}

function seed(GameDB $db, array &$done): void
{
    $fill = function ($table, array $cols, array $rows) use ($db, &$done) {
        if ((int)$db->getone("select count(*) from `$table`") > 0) return;
        foreach ($rows as $r) $db->autoexecute($table, array_combine($cols, $r));
        $done[] = "Dados iniciais em $table";
    };
    $fill('addins', ['name', 'position', 'link', 'ord'], [
        ['Menu horizontal', 1, 'createhorlink.php', 1], ['Ficha do jogador', 2, 'bar.php', 1],
        ['Menu lateral', 2, 'createlink.php', 2], ['Ranking', 3, 'leaders.php', 1], ['Tópicos recentes', 3, 'threads.php', 5],
    ]);
    $fill('headers', ['name', 'position'], [['Jogo', 1], ['Comunidade', 2], ['Outros', 3]]);
    $h = array_column($db->execute('select `id` from `headers` order by `position`,`id`')->all(), 'id');
    $h += [1 => $h[0] ?? 1, 2 => $h[0] ?? 1];
    $fill('links', ['name', 'file', 'addin', 'header_id', 'position'], [
        ['Início', 'home.php', '', $h[0], 1], ['Registro', 'log.php', 'unread_log', $h[0], 2], ['Inventário', 'inventory.php', '', $h[0], 3],
        ['Banco', 'bank.php', '', $h[0], 4], ['Hospital', 'hospital.php', '', $h[0], 5], ['Monstros', 'monster.php', '', $h[0], 6],
        ['Arena (jogadores)', 'battle.php', '', $h[0], 7], ['Explorar', 'search.php', '', $h[0], 8], ['Loja', 'shop.php', '', $h[0], 9],
        ['Mercado', 'market.php', '', $h[0], 10],
        ['Mensagens', 'mail.php', 'unread_messages', $h[1], 1], ['Jogadores', 'members.php', '', $h[1], 2], ['Fórum', 'forum.php', '', $h[1], 3],
        ['Minha conta', 'custom.php', '', $h[2], 1], ['Como jogar', 'help.php', '', $h[2], 2], ['Sair', 'logout.php', '', $h[2], 3],
    ]);
    $fill('layouts', ['name', 'sidebar1', 'sidebar2'], [
        ['3col-lsb-wohor.css', 1, 1], ['3col-rsb-wohor.css', 1, 1], ['2col-rsb-wohor.css', 1, 0], ['2col-lsb-wohor.css', 1, 0], ['1col-nsb-wohor.css', 0, 0],
    ]);
    $fill('forum_category', ['id', 'name', 'descript', 'access'], [['1', 'Geral', 'Conversa livre sobre o jogo', 1]]);
    $fill('blueprint_items', ['name', 'description', 'type', 'effectiveness', 'price'], [
        ['Adaga enferrujada', 'Melhor que lutar de mãos vazias.', 'weapon', 2, 60],
        ['Espada curta', 'Leve e confiável.', 'weapon', 5, 220],
        ['Machado de guerra', 'Pesado, feito para abrir caminho.', 'weapon', 10, 750],
        ['Lâmina élfica', 'Corta o ar sem fazer som.', 'weapon', 18, 2200],
        ['Espada do dragão', 'Forjada em fogo de dragão.', 'weapon', 30, 6500],
        ['Túnica reforçada', 'Tecido grosso com remendos de couro.', 'armour', 1, 50],
        ['Armadura de couro', 'Protege sem pesar.', 'armour', 3, 200],
        ['Cota de malha', 'Anéis de aço entrelaçados.', 'armour', 7, 700],
        ['Armadura de placas', 'A escolha dos cavaleiros.', 'armour', 13, 2100],
        ['Escamas de dragão', 'Quase impossíveis de perfurar.', 'armour', 22, 6200],
    ]);
    $c = ['username', 'image_path', 'level', 'intelligence', 'personality', 'strength', 'vitality', 'agility', 'hp', 'maxhp', 'gold'];
    $fill('monsters', $c, [
        ['Morto-vivo', 'Unded_Man.jpg', 1, 1, 'equilibrado', 3, 2, 1, 40, 40, 30],
        ['Lobisomem', 'LobMan.jpg', 2, 2, 'agressivo', 4, 3, 3, 55, 55, 45],
        ['Guardião da Floresta', 'Tree_Monster.jpg', 4, 3, 'cauteloso', 8, 9, 2, 160, 160, 80],
        ['Minotauro', 'Horn_boi.jpg', 6, 4, 'furioso', 15, 8, 5, 230, 230, 120],
        ['Fera da Neve', 'Hair_Snow.jpg', 8, 5, 'agressivo', 19, 10, 9, 300, 300, 170],
        ['Águia de Fogo', 'aguia_fire.jpg', 10, 6, 'astuto', 21, 11, 17, 360, 360, 230],
        ['Caveira Ancestral', 'Skull_veira.jpg', 13, 7, 'cauteloso', 30, 18, 13, 490, 490, 320],
        ['Unicórnio Sombrio', 'Uni_Horse.jpg', 16, 8, 'astuto', 35, 19, 22, 580, 580, 450],
        ['Carneiro do Abismo', 'EyeLight_Horn.jpg', 20, 9, 'furioso', 45, 27, 22, 680, 680, 650],
        ['Senhor do Cristal', 'Crystal_lord.jpg', 25, 10, 'astuto', 54, 34, 30, 800, 800, 1000],
    ]);
    foreach ([
        'bank_interest_rate' => '2', 'bank_limit_type' => 'variable', 'bank_limit' => '200', 'battle_min_level' => '3',
        'battle_round_limit' => '30', 'hospital_rate' => '1', 'general_stat_bar' => 'image', 'general_close_game' => 'no',
        'index_log_ip' => 'no', 'index_log_error' => 'yes', 'general_bar_filetype' => 'PNG', 'members_default_limit' => '30',
        'register_status' => 'open', 'weapons_default_limit' => '10', 'armour_default_limit' => '10',
        'layout' => '3col-lsb-wohor.css', 'theme' => 'Dynamax', 'width' => '1024x960',
    ] as $k => $v) {
        $db->execute('insert ignore into `settings` (`name`,`value`) values (?,?)', [$k, $v]);
    }
}
