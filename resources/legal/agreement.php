<?php

// Contrato de Serviço. 'clauses' vira cláusulas numeradas (1.1., 1.2., ...) dentro de cada seção.
return [
    'title' => "Contrato de Serviço {$server}",
    'description' => 'Termos de serviço para uso do jogo e do site',
    'icon' => 'file-text',
    'sections' => [
        ['title' => 'Introdução', 'clauses' => [
            "Ao acessar este site ou criar uma conta no {$server}, você declara que leu e concorda com este contrato e com os demais documentos publicados em <a href=\"".route('legal').'" class="rt-link">Documentos Legais</a>.',
            "Este contrato define as condições em que a administração do {$server} oferece uma conta para você jogar o {$server}.",
            'Se você não concorda com estes termos, não use o site nem o jogo. Continuar usando o serviço significa aceitar estes termos por completo.',
            'Estes termos podem ser atualizados por mudanças na lei ou por decisão da administração. Vale sempre a versão publicada nesta página.',
        ]],
        ['title' => 'Idade e Uso Consciente', 'clauses' => [
            'Menores de 18 anos só podem jogar com a autorização dos pais ou responsáveis, que respondem pelo uso da conta.',
            'Jogar por muito tempo seguido pode fazer mal à saúde física e mental. Faça pausas, durma bem e procure ajuda se sentir que perdeu o controle sobre o tempo de jogo.',
        ]],
        ['title' => 'Isenção de Responsabilidade', 'clauses' => [
            "O {$server} é oferecido no estado em que se encontra, sem garantia de funcionamento contínuo, sem erros ou sem falhas de segurança.",
            'O uso do client e do jogo é de sua responsabilidade. O servidor pode ficar fora do ar para manutenção, atualizações ou por falhas técnicas, sem direito a compensação.',
            'A administração não responde por eventos que fogem do seu controle, como quedas de energia ou de internet, ataques de terceiros e falhas de serviços externos.',
        ]],
        ['title' => 'Limitação de Responsabilidade', 'clauses' => [
            'A administração não responde por perda de dados, de itens ou de progresso causada por falhas, nem por danos indiretos decorrentes do uso ou da impossibilidade de usar o serviço, salvo nos casos previstos em lei.',
            'Negociações entre jogadores feitas fora dos sistemas oficiais do jogo são de responsabilidade de quem as faz.',
        ]],
        ['title' => 'Obrigações do Usuário', 'clauses' => [
            'Você deve seguir as <a href="'.route('legal.show', 'rules').'" class="rt-link">Regras do Servidor</a>. O descumprimento pode levar à suspensão ou à exclusão da conta.',
            'Você é responsável por manter seus dados de acesso em segurança e por tudo o que for feito com a sua conta. Informe um e-mail válido, pois ele é usado para recuperar a conta.',
            'Personagens, itens e moedas do jogo não são propriedade do jogador: são dados do servidor cedidos para uso dentro do jogo.',
        ]],
        ['title' => 'Proteção de Dados', 'clauses' => [
            'Os seus dados pessoais são tratados conforme a Lei Geral de Proteção de Dados (LGPD) e a nossa <a href="'.route('legal.show', 'privacy').'" class="rt-link">Política de Privacidade</a>.',
            'A administração não responde por acessos indevidos causados por descuido do usuário com a própria senha.',
        ]],
        ['title' => 'Alterações no Jogo', 'clauses' => [
            'O conteúdo do jogo (mapas, criaturas, itens, rates e sistemas) pode mudar a qualquer momento.',
            'Um reinício do mundo (reset) será avisado com antecedência nas notícias do site.',
        ]],
        ['title' => 'Disposições Finais', 'clauses' => [
            'Este contrato, junto com os demais documentos legais, forma o acordo completo entre você e a administração sobre o uso do jogo e do site.',
            'Se alguma cláusula for considerada inválida, as demais continuam valendo.',
            'Estes termos seguem as leis brasileiras.',
        ]],
    ],
];
