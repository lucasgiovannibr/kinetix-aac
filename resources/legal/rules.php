<?php

// Regras do servidor. Cada seção vira um painel; cada item [título, resumo, explicação] abre ao clicar.
// $server = nome do servidor. Texto em HTML simples.
return [
    'title' => "Regras do {$server}",
    'description' => 'Regras do jogo e diretrizes de conduta dos jogadores',
    'icon' => 'shield',
    'intro' => "A equipe do {$server} pode intervir em qualquer conduta que prejudique o jogo, seja dentro do jogo, no site ou nos canais oficiais da comunidade. Entre essas condutas estão, sem se limitar a elas, as infrações abaixo. A punição depende da gravidade e do histórico da conta: advertência, silenciamento, banimento temporário ou exclusão definitiva.",
    'sections' => [
        ['title' => '1 - Nomes', 'items' => [
            ['A) Nome que imita a equipe', 'Não use nomes que se passem pela equipe ou pela administração.', 'Nomes com "GM", "CM", "Tutor", "Admin", "Suporte" ou parecidos, ou que imitem o nome de um membro da equipe, não são permitidos. O personagem pode ser renomeado ou bloqueado sem aviso.'],
            ['B) Nome ofensivo', 'Nomes ofensivos ou desrespeitosos são proibidos.', 'Isso inclui palavrões, insultos, referências a discriminação, a crimes, a drogas, a conteúdo sexual e a extremismo. Vale também para nomes de guildas, ranks e apelidos de guilda.'],
            ['C) Nome inadequado', 'Os nomes devem combinar com o ambiente do jogo.', 'Nomes sem sentido formados só para burlar o filtro, propaganda de outros servidores ou sites e nomes que imitem outro jogador para enganar terceiros podem ser renomeados pela equipe.'],
        ]],
        ['title' => '2 - Trapaças', 'items' => [
            ['A) Abuso de bug', 'É proibido explorar falhas do jogo.', 'Usar de propósito uma falha para ganhar vantagem (itens, dinheiro, experiência, PvP ou qualquer outro aspecto) é proibido. Quem encontrar uma falha deve informá-la por um ticket na categoria Bug. Além da punição, a equipe pode remover o que foi obtido com a falha.'],
            ['B) Programas não autorizados', 'Bots, macros e clientes modificados são proibidos.', 'Só é permitido o client oficial do servidor e as funções que ele próprio oferece. Programas que joguem por você, leiam a memória do jogo ou automatizem ações dão banimento.'],
            ['C) Jogo ausente', 'O personagem não pode caçar sozinho enquanto você está longe.', 'Caçar, coletar ou matar criaturas sem estar presente no computador é proibido, mesmo usando apenas funções do client. Treino em exercise weapons ou em áreas de treino é tolerado.'],
            ['D) Verificações da equipe', 'Responda às verificações da equipe.', 'A equipe pode falar com o seu personagem para conferir se você está jogando. Ignorar a verificação ou responder com deboche pode ser tratado como jogo ausente.'],
            ['E) Conta de outra pessoa', 'É proibido acessar a conta de outra pessoa.', 'Tentar descobrir senhas, enganar jogadores para obter dados de acesso ou entrar em contas de terceiros dá exclusão definitiva. A equipe nunca pede a sua senha.'],
            ['F) Manipulação', 'Não combine resultados para enganar o jogo.', 'É proibido combinar mortes, guerras de guilda, rankings ou leilões no Char Bazaar para inflar resultados ou transferir valores de forma disfarçada.'],
        ]],
        ['title' => '3 - Mensagens e Declarações', 'items' => [
            ['A) Ofensas', 'Respeite os outros jogadores.', 'Insultos, assédio, ameaças, racismo, machismo, homofobia, qualquer outra forma de discriminação e apologia a extremismo são proibidos em todos os canais do jogo e da comunidade.'],
            ['B) Dados pessoais', 'Não divulgue nem peça dados pessoais.', 'Endereço, telefone, documentos, fotos e dados de acesso de outra pessoa nunca podem ser compartilhados nem pedidos.'],
            ['C) Propaganda', 'Não divulgue outros servidores ou produtos.', 'Divulgar outros servidores, sites, lojas ou serviços sem autorização da equipe é proibido.'],
            ['D) Spam', 'Não atrapalhe os canais públicos.', 'Mensagens repetidas, sem sentido ou em excesso nos canais públicos podem resultar em silenciamento.'],
            ['E) Falsas informações', 'Não espalhe mentiras sobre o servidor ou a equipe.', 'Anunciar eventos, sorteios ou punições falsas, ou se passar pela equipe para enganar jogadores, é proibido.'],
        ]],
        ['title' => '4 - Vendas', 'items' => [
            ['A) Char Bazaar', 'Personagens só podem ser negociados pelo Char Bazaar.', 'A venda de personagens deve ser feita pelo Char Bazaar do jogo. Negociações por fora não têm garantia, e a equipe não recupera personagens perdidos dessa forma.'],
            ['B) Anúncios', 'Para anunciar um personagem, ele precisa estar no Char Bazaar.', 'Anunciar no jogo a venda de um personagem que não está em leilão no Char Bazaar não é permitido.'],
            ['C) Venda por dinheiro real', 'Vender itens, gold ou contas por dinheiro real fora do sistema oficial é proibido.', 'Anunciar ou fazer esse tipo de venda dentro do jogo ou nos canais oficiais pode levar à punição de quem vende e de quem compra. Fraudes em negociações têm tolerância zero.'],
            ['D) Market', 'Use o market com bom senso.', 'Compras e vendas em massa de Coins no market para movimentar valores de forma disfarçada podem ser investigadas, e a conta pode ser bloqueada durante a análise.'],
        ]],
        ['title' => '5 - Conduta nos Canais', 'items' => [
            ['A) Help', 'Use o canal Help só para dúvidas sobre o jogo.', 'Perguntas e respostas sobre o jogo. Conversas paralelas, anúncios e provocações nesse canal podem resultar em silenciamento.'],
            ['B) Trade', 'Anúncios só nos canais de comércio, com moderação.', 'Repetir o mesmo anúncio muitas vezes seguidas é tratado como spam.'],
            ['C) Canais gerais', 'Converse com respeito.', 'Os canais gerais são para conversa entre jogadores, sempre com respeito e sem ofensas.'],
            ['D) Personagens de comércio', 'Não deixe personagens parados nos depots vendendo.', 'Personagens usados só para comércio não podem ficar parados dentro dos depots das cidades, ocupando o espaço dos outros jogadores.'],
        ]],
        ['title' => '6 - Equipe e Questões Legais', 'items' => [
            ['A) Fingir ser da equipe', 'É proibido se passar pela equipe.', 'Fingir ser membro da equipe, em nome, mensagem ou atitude, para enganar outros jogadores leva à punição grave.'],
            ['B) Informações falsas', 'Não espalhe mentiras sobre o servidor ou a equipe.', 'Calúnias, acusações sem prova e anúncios falsos de eventos, sorteios ou punições em nome do servidor são proibidos.'],
            ['C) Ataques ao servidor', 'Não ataque nem ajude a atacar os serviços do servidor.', 'Ataques ao jogo, ao site ou à infraestrutura (por exemplo, derrubar o servidor ou invadir sistemas) dão exclusão definitiva e podem ser levados às autoridades.'],
            ['D) Leis', 'Cumpra as leis.', 'Os jogadores devem respeitar as leis do país em tudo o que fizerem no jogo e na comunidade.'],
            ['E) Orientações da equipe', 'Siga as orientações da equipe.', 'Durante uma verificação ou atendimento, siga o que a equipe pedir. Membros da equipe não dão itens, níveis nem vantagens; quem oferecer isso em nome da equipe está tentando enganar você. Contestações devem ser feitas por ticket, com educação.'],
        ]],
    ],
    'outro' => '<p>Qualquer violação ou tentativa de violação destas regras pode resultar em punições temporárias para personagens e contas. Nos casos mais graves, skills, atributos e itens podem ser removidos ou alterados, e personagens e contas podem ser excluídos de vez, sem compensação. A punição é proporcional à gravidade da infração e ao histórico do jogador, e é decidida pela equipe, podendo ser aplicada sem aviso prévio.</p>'
        .'<p>Estas regras podem mudar a qualquer momento. As mudanças são anunciadas nas notícias do site.</p>'
        .'<p>Se a sua conta ou um dos seus personagens foi punido, o registro da infração, com o motivo e a duração, aparece na página da <a href="'.route('account').'" class="rt-link">sua conta</a>.</p>',
];
