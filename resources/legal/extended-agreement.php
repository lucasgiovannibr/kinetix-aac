<?php

return [
    'title' => "Contrato Estendido {$server}",
    'description' => 'Termos estendidos para serviços pagos (VIP e Coins)',
    'icon' => 'credit-card',
    'sections' => [
        ['title' => 'Termos e Condições para Serviços Pagos', 'body' => "<p>Estes termos complementam o <a href=\"".route('legal.show', 'agreement')."\" class=\"rt-link\">Contrato de Serviço</a> e definem as condições em que a administração do {$server} fornece tempo VIP, Coins e assinaturas (os \"Serviços Pagos\").</p>"],
        ['title' => 'Objeto', 'clauses' => [
            'O tempo VIP libera, enquanto durar, os benefícios da conta VIP descritos na página <a href="'.route('vip').'" class="rt-link">VIP &amp; Loyalty</a>.',
            "Coins são uma moeda virtual usada só dentro do jogo e do site. Não têm valor em dinheiro, não rendem juros e não podem ser trocados de volta por dinheiro.",
            'Assinaturas são cobradas todo mês e creditam o benefício do plano a cada cobrança confirmada.',
        ]],
        ['title' => 'Pagamento e Entrega', 'clauses' => [
            'Os Serviços Pagos são pagos antecipadamente. Os pagamentos são processados pelo Stripe, e os dados do cartão ou do PIX nunca passam pelo nosso site.',
            'Coins são creditados assim que o pagamento é confirmado. Tempo VIP é creditado assim que nenhum personagem da conta estiver online.',
            'Se o crédito não aparecer em até 24 horas, abra um ticket na categoria Pagamento com o comprovante.',
        ]],
        ['title' => 'Direito de Desistência', 'clauses' => [
            'Você pode desistir da compra em até 7 dias, sem precisar justificar, desde que os Coins ou o tempo VIP comprados ainda não tenham sido usados.',
            'Confirmada a desistência, o valor é devolvido pelo mesmo meio de pagamento, no prazo do processador de pagamento.',
            'Coins gastos e tempo VIP já iniciado não são reembolsados, salvo nos casos previstos em lei.',
            'Assinaturas podem ter a renovação cancelada a qualquer momento na Loja; o período já pago continua valendo até o fim.',
        ]],
        ['title' => 'Fim dos Benefícios', 'clauses' => [
            'Quando o tempo VIP acaba, a conta volta a ser gratuita e os benefícios VIP deixam de valer.',
            'Contestar um pagamento já creditado (chargeback) sem falar antes com a equipe pode levar ao bloqueio da conta até a situação ser resolvida.',
        ]],
        ['title' => 'Segurança da Conta', 'clauses' => [
            'Você é responsável por proteger seus dados de acesso. Compartilhar a senha é proibido, e a equipe nunca pede a sua senha.',
            'A administração não responde por Serviços Pagos perdidos por invasão da conta causada por descuido do usuário.',
        ]],
        ['title' => 'Suspensão e Exclusão', 'clauses' => [
            'Contas punidas por violar as <a href="'.route('legal.show', 'rules').'" class="rt-link">Regras do Servidor</a> não têm direito a reembolso, nem do tempo VIP que deixou de ser usado durante a punição.',
            'Antes de punir por suspeita de uso de programas proibidos, a equipe pode verificar o jogador dentro do jogo.',
        ]],
        ['title' => 'Encerramento do Serviço', 'clauses' => [
            'Se o servidor for encerrado, o aviso será publicado com antecedência e as vendas serão suspensas a partir dele.',
        ]],
        ['title' => 'Disposições Finais', 'clauses' => [
            'Estes termos seguem as leis brasileiras, em especial o Código Civil e o Código de Defesa do Consumidor.',
            'Se alguma cláusula for considerada inválida, as demais continuam valendo.',
            'Ao confirmar uma compra, você aceita estes termos eletronicamente, conforme o <a href="'.route('legal.show', 'membership').'" class="rt-link">Contrato de Adesão Eletrônico</a>.',
        ]],
    ],
];
