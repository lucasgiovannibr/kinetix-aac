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
        // Validade do sessionkey quando o client pede `stayloggedin` ("Stay Logged In for Session").
        'session_ttl_stay_logged' => (int) env('OT_SESSION_TTL_STAY_LOGGED', 7 * 86400),

        // "Device Verification Code Required": código por e-mail ao entrar por uma rede nova (contas sem 2FA).
        // Só com atividade suspeita na conta. Desligado por padrão: o oficial não publica o que conta como suspeito.
        'device_verification' => (bool) env('OT_DEVICE_VERIFICATION', false),

        // "Login Confirmation": dias sem login no jogo para pedir o código por e-mail (contas sem 2FA). Oficial: 12
        // meses. 0 = desligado (use se o site ainda não envia e-mails).
        'login_confirmation_days' => (int) env('OT_LOGIN_CONFIRMATION_DAYS', 365),

        // "Welcome back!" (returnernotification/isreturner): dias sem entrar para a conta contar como "returner".
        // Deve ser igual ao `inactiveDays` de returner.lua, no datapack do Canary, que dá o prêmio. 0 = desligado.
        'returner_inactive_days' => (int) env('OT_RETURNER_INACTIVE_DAYS', 180),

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
        // Dias de espera entre pedir a exclusão de um personagem e ele ser excluído (dá para cancelar nesse período).
        'deletion_days' => (int) env('OT_CHARACTER_DELETION_DAYS', 7),

        // Dados do mundo mostrados no client (painel "Select a Game World to Play on").
        'world_region' => env('OT_WORLD_REGION', 'South America'),
        // Vazio: vem do `worldType` do config.lua (OT_CANARY_CONFIG). Texto como "Open PvP" força o valor.
        'world_pvp_type' => env('OT_WORLD_PVP_TYPE'),
        'world_creation' => (int) env('OT_WORLD_CREATION', 0),
    ],

    // Países aceitos em Informações Pessoais (Gerenciar Conta).
    'countries' => ['Argentina', 'Bolivia', 'Brazil', 'Canada', 'Chile', 'Colombia', 'Ecuador', 'France', 'Germany', 'Italy',
        'Japan', 'Mexico', 'Netherlands', 'Paraguay', 'Peru', 'Poland', 'Portugal', 'Spain', 'Sweden', 'United Kingdom',
        'United States', 'Uruguay', 'Venezuela', 'Other'],

    // Dias entre pedir a exclusão da conta e ela ser concluída (dá para cancelar nesse período).
    'account_deletion_days' => (int) env('OT_ACCOUNT_DELETION_DAYS', 30),

    // Relatórios de erro do client: por quantos dias guardar. 0 = guardar para sempre.
    'crash_reports' => [
        'days' => (int) env('OT_CRASH_REPORTS_DAYS', 90),
    ],

    // Histórico da conta: por quantos dias guardar os acessos (login, IP e navegador). 0 = guardar para sempre.
    'account_events' => [
        'days' => (int) env('OT_ACCOUNT_EVENTS_DAYS', 180),
        // Cabeçalho com o país do visitante. Só preencha se o site estiver atrás de um proxy que o envia (Cloudflare:
        // CF-IPCountry); sem proxy, o próprio visitante poderia inventar o valor.
        'country_header' => env('OT_COUNTRY_HEADER'),
    ],

    // Cópias dos itens dos personagens (para devolver o que se perdeu): por quantos dias guardar. 0 = não copiar.
    'item_backups' => [
        'days' => (int) env('OT_ITEM_BACKUP_DAYS', 14),
    ],

    'links' => [
        'discord' => env('OT_DISCORD_URL', '#'),
        'instagram' => env('OT_INSTAGRAM_URL', '#'),
        'download' => env('OT_DOWNLOAD_URL', '/download'),
        'wiki' => env('OT_WIKI_URL', '#'),
    ],

    // Contagem regressiva da barra lateral direita (vazio em OT_COUNTDOWN_AT = esconde o widget).
    // Calendário de eventos (/events). Os eventos com data vêm do events.json (client.events_json) e da agenda do painel (/admin/schedule);
    // aqui ficam os que se repetem e o Canary agenda por script. type: special, seasonal, bonus, global, boss, pvp.
    //   ['name' => 'Castle', 'type' => 'pvp', 'weekdays' => [1, 3, 7]]                         (1 = segunda … 7 = domingo)
    //   ['name' => "Gaz'Haragoth", 'type' => 'boss', 'every_days' => 14, 'from' => '2026-12-01']
    'events' => [
        'recurring' => [],
    ],

    // Info do Servidor (/serverinfo): lê o config.lua (client.canary_config) e o stages.lua ao lado dele.
    'server_info' => [
        'stages_lua' => env('OT_STAGES_LUA'),
        // Fuso do horário do server save mostrado na página.
        'timezone_label' => env('OT_TIMEZONE_LABEL', 'UTC-3 | Horário de Brasília'),
    ],

    // Página de Download (/download). Sem OT_CLIENT_DOWNLOAD_URL o botão aparece como "Indisponível".
    'download' => [
        'client_url' => env('OT_CLIENT_DOWNLOAD_URL'),
        'client_size' => env('OT_CLIENT_DOWNLOAD_SIZE'),
        'requirements' => [
            ['Sistema operacional', 'Windows 10 64-bit', 'Windows 10 / 11 64-bit'],
            ['Processador', 'Dual core 2 GHz', 'Quad core 3 GHz'],
            ['Memória', '4 GB', '8 GB'],
            ['Placa de vídeo', 'Compatível com OpenGL 3.0 / DirectX 11', 'Placa dedicada com 2 GB'],
            ['Armazenamento', '2 GB', '4 GB em SSD'],
            ['Tela', '1366 x 768', '1920 x 1080'],
        ],
    ],

    // Página VIP & Loyalty (/vip). Edite conforme o seu servidor. Valor true/false vira ✓/✗; texto aparece como está.
    // Um 4º item opcional vira dica (ícone ⓘ) ao lado do benefício.
    'vip' => [
        'benefits' => [
            ['Áreas e quests exclusivas', false, true],
            ['Promoção de vocação', false, true, 'Feita com o NPC de promoção, dentro do jogo.'],
            ['Montarias e outfits VIP', false, true],
            ['Comprar casa', false, true],
            ['EXP bônus com stamina verde (+50%)', false, true],
            ['Regeneração de stamina em zona de proteção', false, (bool) env('OT_STAMINA_PZ_VIP', false)],
            ['Pontos de loyalty', 'Por dia de conta', 'Por dia de conta'],
        ],
    ],

    // Guia para iniciantes (/guide): cidades do passo 4 [nome, descrição]. Vazio esconde o passo.
    'guide' => [
        'cities' => [
            ['Thais', 'a cidade principal, perfeita para iniciantes'],
            ['Carlin', 'cidade ao norte com várias áreas de hunt'],
            ['Venore', 'centro de comércio, com criaturas de pântano por perto'],
        ],
    ],

    // Loyalty: espelha a tabela de data/libs/functions/player.lua do Canary (títulos e bônus nas skills).
    // Os pontos por dia e o multiplicador vêm do config.lua (loyaltyPointsPer..., loyaltyBonusPercentageMultiplier).
    'loyalty' => [
        'titles' => [
            ['Scout of Tibia', 50], ['Sentinel of Tibia', 100], ['Steward of Tibia', 200], ['Warden of Tibia', 400],
            ['Squire of Tibia', 1000], ['Warrior of Tibia', 2000], ['Keeper of Tibia', 3000], ['Guardian of Tibia', 4000],
            ['Sage of Tibia', 5000], ['Savant of Tibia', 6000], ['Enlightened of Tibia', 7000],
        ],
        // [pontos mínimos, % de bônus]
        'bonus' => [[360, 5], [720, 10], [1080, 15], [1440, 20], [1800, 25], [2160, 30], [2520, 35], [2880, 40], [3240, 45], [3600, 50]],
    ],

    // Char Bazaar. Lances só com Coins transferíveis. Igual ao Char Bazaar do servidor (config.lua e character_auction_rules.hpp).
    'bazaar' => [
        // Reserva feita ao dar lance: % do limite, com um mínimo (FAQ oficial: 10%, mínimo 51).
        'reserve_percent' => 10,
        'reserve_minimum' => 51,
        // Maior limite aceito (MaximumStartBid do servidor).
        'max_bid' => 999_999_999,
    ],

    // Tickets de suporte (/support).
    'tickets' => [
        // Quantos tickets não fechados uma conta pode ter ao mesmo tempo.
        'max_open' => (int) env('OT_TICKETS_MAX_OPEN', 3),
        // Ticket respondido pela equipe fecha sozinho após estes dias sem resposta do jogador (0 desliga).
        'auto_close_days' => (int) env('OT_TICKETS_AUTO_CLOSE_DAYS', 7),
        // Prazo da equipe para responder, em horas, por prioridade (Ticket::PRIORITIES). Passou disso: "fora do prazo".
        'deadline_hours' => ['urgent' => 4, 'high' => 12, 'normal' => 24, 'low' => 72],
        // Fila de denúncias (/admin/reports): personagem com pelo menos N denúncias em aberto aparece em destaque e no dashboard.
        'report_hot' => (int) env('OT_TICKETS_REPORT_HOT', 3),
    ],

    // Alertas da equipe num canal do Discord (ot:discord-alerts, a cada 5 minutos). Sem webhook, nada é enviado.
    'alerts' => [
        // Discord: Configurações do canal > Integrações > Webhooks > Novo webhook > Copiar URL. Use um canal só da equipe.
        'discord_webhook' => env('OT_ALERTS_DISCORD_WEBHOOK'),
        // ID de um cargo do Discord para marcar (@cargo) quando um mundo cair. Vazio = não marca ninguém.
        'discord_role' => env('OT_ALERTS_DISCORD_ROLE'),
        // Pedido pago e ainda sem crédito depois de tantos minutos vira alerta (o crédito normal leva menos de 1 minuto).
        'uncredited_minutes' => (int) env('OT_ALERTS_UNCREDITED_MINUTES', 10),
        // Prioridades de ticket que geram alerta quando passam do prazo (Ticket::PRIORITIES).
        'late_ticket_priorities' => ['urgent', 'high'],
    ],

    // Loja (/shop). Preços em centavos, na moeda de 'currency'. Os valores abaixo são exemplos: ajuste antes de vender.
    'shop' => [
        'currency' => env('OT_SHOP_CURRENCY', 'brl'),
        // Coluna de accounts que recebe os Coins: 'coins_transferable' (podem ser transferidos) ou 'coins'.
        'coin_column' => env('OT_SHOP_COIN_COLUMN', 'coins_transferable'),
        'coins_name' => env('OT_COINS_NAME', 'Coins'),
        'packages' => [
            ['id' => 'coins-250', 'coins' => 250, 'bonus' => 0, 'price' => 1000],
            ['id' => 'coins-750', 'coins' => 750, 'bonus' => 0, 'price' => 2900],
            ['id' => 'coins-1500', 'coins' => 1500, 'bonus' => 75, 'price' => 5500],
            ['id' => 'coins-3000', 'coins' => 3000, 'bonus' => 200, 'price' => 10500],
            ['id' => 'coins-6000', 'coins' => 6000, 'bonus' => 500, 'price' => 20000],
        ],
        'vip' => [
            ['id' => 'vip-30', 'days' => 30, 'price' => 1500],
            ['id' => 'vip-90', 'days' => 90, 'price' => 4000],
            ['id' => 'vip-180', 'days' => 180, 'price' => 7500],
        ],
        // Recovery Key (/account/recovery-key): troca a senha sem acesso ao e-mail. Vazio (null) esconde a opção.
        'recovery_key' => ['id' => 'recovery-key', 'price' => 990],
        // Assinaturas: cobradas todo mês pelo Stripe; cada pagamento credita 'days' de VIP e 'coins'.
        'subscriptions' => [
            ['id' => 'sub-vip-month', 'name' => 'VIP Mensal', 'days' => 30, 'coins' => 0, 'price' => 1290],
            ['id' => 'sub-vip-plus', 'name' => 'VIP Mensal + Coins', 'days' => 30, 'coins' => 250, 'price' => 2190],
        ],
    ],

    // Mundos. Lidos sempre por App\Support\Worlds (nunca direto destas chaves).
    // Com 'list' vazio, o servidor tem um mundo só, montado de OT_WORLD_NAME, OT_GAME_HOST, OT_GAME_PORT,
    // OT_WORLD_LOCATION, OT_WORLD_REGION, OT_WORLD_PVP_TYPE, OT_CANARY_CONFIG e 'created_at' abaixo.
    // Vários mundos: uma entrada por processo do Canary; 'id' é o número enviado ao client (e o futuro world_id):
    //   ['id' => 1, 'slug' => 'auroria', 'name' => 'Auroria', 'game_host' => '10.0.0.2', 'game_port' => 7172,
    //    'location' => 'BRA', 'region' => 'South America', 'pvp_type' => null, 'canary_config' => '/srv/auroria/config.lua',
    //    'created_at' => '2026-12-01', 'creation_timestamp' => 0],
    'worlds' => [
        // Data de criação do mundo único (Y-m-d). Vazio = data da primeira conta criada.
        'created_at' => env('OT_WORLD_CREATED_AT'),
        'list' => [],
    ],

    // Twitch (/account/twitch): programa de parceiros para streamers.
    'twitch' => [
        'partner_enrollment_open' => (bool) env('OT_TWITCH_PARTNERS_OPEN', true),
        'partner_closed_reason' => env('OT_TWITCH_PARTNERS_CLOSED_REASON', 'No momento as inscrições estão encerradas. Novas vagas serão anunciadas nas notícias.'),
        'partner_requirements' => 'Webcam nas lives e lives exclusivamente do servidor. Não há mínimo de seguidores nem de viewers.',
    ],

    // Antifraude (/admin/fraud): limites das regras de App\Support\FraudDetector (rodam por ot:detect-fraud).
    'fraud' => [
        // Conta nova (criada há menos de N dias) que recebeu pelo menos X coins transferidas.
        'new_account_days' => (int) env('OT_FRAUD_NEW_ACCOUNT_DAYS', 7),
        'new_account_transfer_coins' => (int) env('OT_FRAUD_NEW_ACCOUNT_COINS', 250),
        // Uma conta recebendo coins de N personagens diferentes em X dias.
        'funnel_senders' => (int) env('OT_FRAUD_FUNNEL_SENDERS', 3),
        'funnel_days' => (int) env('OT_FRAUD_FUNNEL_DAYS', 7),
        // Comprou na loja e transferiu pelo menos X% das coins em até N horas.
        'buy_transfer_hours' => (int) env('OT_FRAUD_BUY_TRANSFER_HOURS', 48),
        'buy_transfer_share' => (int) env('OT_FRAUD_BUY_TRANSFER_SHARE', 50),
        // Ajuste de coins pela equipe a partir deste valor vira alerta para conferência.
        'staff_adjust_coins' => (int) env('OT_FRAUD_STAFF_ADJUST_COINS', 1000),
        // Login suspeito (App\Support\LoginDetector): uma rede conta como nova nas primeiras N horas depois do primeiro acesso por ela.
        'new_network_hours' => (int) env('OT_FRAUD_NEW_NETWORK_HOURS', 24),
        // Em 24 h: um IP errando o login de N contas, e uma conta recebendo erros de N IPs.
        'stuffing_accounts' => (int) env('OT_FRAUD_STUFFING_ACCOUNTS', 5),
        'attack_ips' => (int) env('OT_FRAUD_ATTACK_IPS', 5),
        // Contas diferentes entrando pelo mesmo IP em 7 dias.
        'shared_ip_accounts' => (int) env('OT_FRAUD_SHARED_IP_ACCOUNTS', 6),
        // Contestação de pagamento no Stripe congela a economia da conta na hora.
        'freeze_on_dispute' => (bool) env('OT_FRAUD_FREEZE_ON_DISPUTE', true),
    ],

    // Painel da equipe (/admin). Exigir verificação em duas etapas para entrar: deixe true em produção.
    // OT_ADMIN_REQUIRE_2FA=false só para desenvolvimento.
    'admin' => [
        'require_two_factor' => (bool) env('OT_ADMIN_REQUIRE_2FA', true),
        // Ajuste manual de coins a partir deste valor (dar ou tirar) só vale depois que outra pessoa com coins.manage aprova. 0 = desligado.
        'coins_approval_threshold' => (int) env('OT_ADMIN_COINS_APPROVAL', 1000),
    ],

    // Equipe (/team): nomes de staff que não aparecem na página.
    'team' => [
        'hidden_names' => [],
    ],

    // Documentos legais (/legal): data da última revisão dos textos (Y-m-d).
    'legal' => [
        'updated_at' => env('OT_LEGAL_UPDATED_AT'),
    ],

    // Guildas: level mínimo do líder para criar pelo site.
    'guilds' => [
        'min_level' => (int) env('OT_GUILD_MIN_LEVEL', 8),
    ],

    // Rankings (/highscores)
    'highscores' => [
        'cache_minutes' => (int) env('OT_HIGHSCORES_CACHE', 5),
        // Personagens com group_id a partir deste valor (gamemasters, god) ficam fora.
        'max_group_id' => 4,
        // Personagens-modelo do schema do Canary.
        'hidden_names' => ['Rook Sample', 'Sorcerer Sample', 'Druid Sample', 'Paladin Sample', 'Knight Sample', 'Monk Sample'],
    ],

    'countdown' => [
        'title' => env('OT_COUNTDOWN_TITLE', 'Grand Opening'),
        'ends_at' => env('OT_COUNTDOWN_AT'),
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

    // Menu lateral. 'href' interno vira rota; 'new'/'hot' mostram selo; 'auth' só aparece logado e 'guest' só deslogado. A seção da página atual abre sozinha
    // (também nas subpáginas do link); 'match' acrescenta outros caminhos que contam como aquele link.
    'menu' => [
        'Notícias' => [
            ['label' => 'Últimas Notícias', 'href' => '/news'],
            ['label' => 'Changelog', 'href' => '/changelog'],
            ['label' => 'Calendário de Eventos', 'href' => '/events'],
        ],
        'Conta' => [
            ['label' => 'Criar Conta', 'href' => '/register', 'guest' => true],
            ['label' => 'Perdeu a Conta?', 'href' => '/recover', 'guest' => true],
            ['label' => 'Minha Conta', 'href' => '/account', 'auth' => true],
            ['label' => 'Criar Personagem', 'href' => '/account/characters/create', 'auth' => true],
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
        'Custom' => [
            ['label' => 'Sistema de Drops', 'href' => '#', 'external' => true],
            ['label' => 'Tarefas Vinculadas', 'href' => '#', 'external' => true],
            ['label' => 'Castelo', 'href' => '#', 'external' => true],
        ],
        'Suporte' => [
            ['label' => 'Equipe', 'href' => '/team'],
            ['label' => 'Documentos Legais', 'href' => '/legal'],
            ['label' => 'Contatar Suporte', 'href' => '/support', 'auth' => true, 'match' => ['/account/tickets']],
        ],
        'Bazar de Chars' => [
            ['label' => 'Leilões Atuais', 'href' => '/bazaar'],
            ['label' => 'Histórico de Leilões', 'href' => '/bazaar/history'],
            ['label' => 'Meus Leilões', 'href' => '/bazaar/my-auctions', 'auth' => true],
            ['label' => 'Meus Lances', 'href' => '/bazaar/bids', 'auth' => true],
            ['label' => 'Leilões Observados', 'href' => '/bazaar/watched', 'auth' => true],
        ],
    ],
];
