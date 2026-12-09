<?php

return [
    'title' => 'Política de Privacidade',
    'description' => 'Quais dados guardamos e como são usados',
    'icon' => 'lock',
    'intro' => "Esta política explica quais dados pessoais o {$server} guarda e por quê, conforme a Lei Geral de Proteção de Dados (LGPD).",
    'sections' => [
        ['title' => 'Dados que Guardamos', 'body' => '<ul><li><strong>Conta:</strong> nome da conta, e-mail, senha (guardada só em formato criptografado) e data de criação.</li><li><strong>Acesso:</strong> endereço IP, data e hora dos logins e sessões abertas, para a segurança da conta.</li><li><strong>Jogo:</strong> personagens, progresso, mortes, guildas e mensagens de tickets.</li><li><strong>Conexões:</strong> se você vincular Google, Discord ou Twitch, guardamos o identificador e o nome dessa conta.</li><li><strong>Compras:</strong> o que foi comprado, valor e data. Os dados de pagamento ficam com o Stripe.</li></ul>'],
        ['title' => 'Para que Usamos', 'body' => '<p>Para manter sua conta funcionando, recuperar o acesso, proteger contra invasões e trapaças, entregar compras, responder tickets e mostrar as informações públicas do jogo (rankings, página do personagem, guildas). Não vendemos seus dados.</p>'],
        ['title' => 'O que é Público', 'body' => '<p>Nome, nível, vocação, guilda, mortes e os outros personagens da conta (menos os marcados como ocultos) aparecem nas páginas públicas do site. E-mail e IP nunca são mostrados.</p>'],
        ['title' => 'Seus Direitos', 'body' => '<p>Você pode ver e corrigir seus dados na página da sua conta, desvincular contas externas e pedir a exclusão da conta. Para outros pedidos, abra um ticket na categoria Conta.</p>'],
        ['title' => 'Cookies', 'body' => '<p>Veja a <a href="'.route('legal.show', 'cookies').'" class="rt-link">Política de Cookies</a>.</p>'],
    ],
];
