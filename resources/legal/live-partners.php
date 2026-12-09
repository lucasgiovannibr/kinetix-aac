<?php

// 'cards': [título, texto, selo ('required' | 'forbidden' | null), ícone]
return [
    'title' => 'Regras do Live Partners',
    'description' => 'Regras do programa de parceiros para streamers',
    'icon' => 'twitch',
    'intro' => "Estas são as regras do programa de parceiros do {$server}, válidas para todos os canais participantes. A inscrição é feita na página <a href=\"".route('account.twitch').'" class="rt-link">Twitch</a> da sua conta.',
    'cards' => [
        ['Sem vínculo com a Twitch', "O {$server} e o programa de parceiros não são patrocinados, administrados nem afiliados à Twitch. A Twitch é usada só para vincular o canal do participante.", null, 'shield'],
        ["Regras do {$server}", 'O participante deve seguir as Regras do Servidor, o Contrato de Serviço, o Contrato Estendido, o Contrato de Adesão e os demais documentos desta página.', 'required', 'file-text'],
        ['Webcam obrigatória', 'A webcam precisa estar ligada nas transmissões durante toda a participação no programa.', 'required', 'eye'],
        ['Sem métricas mínimas', 'Não há mínimo de seguidores, espectadores ou horas de live. Procuramos canais organizados, ativos e que respeitem a comunidade.', null, 'users'],
        ["Conteúdo exclusivo do {$server}", "Enquanto participar do programa, o canal deve transmitir só conteúdo do {$server}.", 'required', 'radio'],
        ['Outros jogos', 'Não é permitido transmitir outros jogos com o canal vinculado ao programa. Se quiser transmitir outro jogo, saia do programa antes.', 'forbidden', 'x'],
        ['Sem reruns ou lives artificiais', 'Reruns, vídeos gravados apresentados como ao vivo e qualquer prática para inflar audiência não são permitidos.', 'forbidden', 'x'],
        ['Priorize raids para criadores menores', "Sempre que possível, use as raids da Twitch para apoiar criadores menores do {$server}.", null, 'sparkles'],
        ['Títulos claros', 'Não use no título da live promessas de vantagens no jogo que não existam, nem termos que enganem os espectadores.', 'forbidden', 'x'],
        ['Análise e acompanhamento', 'Todas as inscrições passam pela equipe, e os canais participantes são acompanhados para garantir que as regras sejam seguidas. A parceria pode ser encerrada a qualquer momento se elas não forem cumpridas.', null, 'search'],
        ['Não é contratação', 'Participar do programa não cria vínculo de trabalho, de prestação de serviço nem de patrocínio com o servidor.', null, 'award'],
    ],
];
