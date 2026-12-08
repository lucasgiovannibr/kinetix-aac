<?php

/*
 * Configurações do servidor de Tibia exibidas no site.
 * Valores de identidade vêm do .env; o menu é definido aqui.
 */
return [
    'name' => env('OT_NAME', 'OT Server'),
    'client_version' => env('OT_CLIENT_VERSION', '15.25'),

    // Login do client (endpoint HTTP que o client 13+ consulta antes de entrar no jogo).
    'client' => [
        // Deve ser igual ao `authType` do config.lua do Canary: 'session' (recomendado) ou 'password'.
        'auth_type' => env('OT_AUTH_TYPE', 'session'),
        'session_ttl' => 86400,

        // Dados do mundo enviados ao client (ip/porta de JOGO, não a do site).
        'world_name' => env('OT_WORLD_NAME', 'OTServBR-Global'),
        'game_host' => env('OT_GAME_HOST', '127.0.0.1'),
        'game_port' => (int) env('OT_GAME_PORT', 7172),
        'location' => env('OT_WORLD_LOCATION', 'BRA'),

        'free_premium' => (bool) env('OT_FREE_PREMIUM', false),

        // events.json do Canary (calendário de eventos exibido no client)
        'events_json' => env('OT_EVENTS_JSON'),

        // config.lua do Canary: o login e o serviço de criação leem dali o `worldType` (tipo de PvP do mundo).
        'canary_config' => env('OT_CANARY_CONFIG'),

        // Storages da recompensa diária do Canary (data/modules/scripts/daily_reward/daily_reward.lua):
        // pega se o storage do jogador `avoidDouble` for igual ao global `lastServerSave`.
        'daily_reward' => [
            'player_claimed_server_save' => 13412,
            'global_last_server_save' => 14110,
        ],
    ],

    // Serviço de criação de conta e personagem do client (POST /api/accountcreation; Services.createAccount no
    // init.lua do OTClient). Janelas "Start Your Journey" e "Create a new Character".
    'account_creation' => [
        'enabled' => (bool) env('OT_ACCOUNT_CREATION', true),
        // Personagem do schema.sql do Canary copiado como molde (nível, vida, skills, cidade).
        'sample_character' => env('OT_SAMPLE_CHARACTER', 'Rook Sample'),
        'max_characters' => (int) env('OT_MAX_CHARACTERS', 20),
        // Dados do mundo mostrados no client (painel "Select a Game World to Play on").
        'world_region' => env('OT_WORLD_REGION', 'South America'),
        // Vazio: vem do `worldType` do config.lua (OT_CANARY_CONFIG). Texto como "Open PvP" força o valor.
        'world_pvp_type' => env('OT_WORLD_PVP_TYPE'),
        'world_creation' => (int) env('OT_WORLD_CREATION', 0),
    ],

    'links' => [
        'discord' => env('OT_DISCORD_URL', '#'),
        'instagram' => env('OT_INSTAGRAM_URL', '#'),
        'download' => env('OT_DOWNLOAD_URL', '/download'),
    ],

    // Vocações do Canary (data/XML/vocations.xml)
    'vocations' => [
        0 => 'Nenhuma',
        1 => 'Sorcerer',
        2 => 'Druid',
        3 => 'Paladin',
        4 => 'Knight',
        5 => 'Master Sorcerer',
        6 => 'Elder Druid',
        7 => 'Royal Paladin',
        8 => 'Elite Knight',
        9 => 'Monk',
        10 => 'Exalted Monk',
    ],

    // Menu lateral. 'href' interno vira rota; 'new'/'hot' mostram selo.
    'menu' => [
        'Notícias' => [
            ['label' => 'Últimas Notícias', 'href' => '/news'],
            ['label' => 'Changelog', 'href' => '/changelog'],
            ['label' => 'Calendário de Eventos', 'href' => '/events'],
        ],
        'Conta' => [
            ['label' => 'Perdeu a Conta?', 'href' => '/recover'],
        ],
        'Biblioteca' => [
            ['label' => 'Info do Servidor', 'href' => '/serverinfo'],
            ['label' => 'VIP & Loyalty', 'href' => '/vip', 'badge' => 'hot'],
            ['label' => 'Guia para Iniciantes', 'href' => '/guide', 'badge' => 'new'],
        ],
        'Comunidade' => [
            ['label' => 'Personagens', 'href' => '/characters'],
            ['label' => 'Rankings', 'href' => '/highscores'],
            ['label' => 'Estatísticas de Kills', 'href' => '/killstats'],
            ['label' => 'Últimas Mortes', 'href' => '/deaths'],
            ['label' => 'Últimas Transferências', 'href' => '/transfers'],
            ['label' => 'Guildas', 'href' => '/guilds'],
            ['label' => 'Guerra de Guildas', 'href' => '/guild-wars'],
            ['label' => 'Enquetes', 'href' => '/polls'],
            ['label' => 'Banimentos', 'href' => '/bans'],
        ],
        'Servidor' => [
            ['label' => 'Equipe', 'href' => '/team'],
            ['label' => 'Documentos Legais', 'href' => '/legal'],
        ],
        'Bazaar' => [
            ['label' => 'Leilões Atuais', 'href' => '/bazaar'],
            ['label' => 'Histórico de Leilões', 'href' => '/bazaar/history'],
        ],
    ],
];
