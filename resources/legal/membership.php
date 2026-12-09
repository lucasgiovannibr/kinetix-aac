<?php

return [
    'title' => 'Contrato de Adesão Eletrônico',
    'description' => 'Termos do contrato de adesão eletrônico',
    'icon' => 'pen-line',
    'sections' => [
        ['title' => 'Introdução', 'clauses' => [
            "Ao criar uma conta no {$server} ou confirmar uma compra na Loja, você adere aos documentos publicados em <a href=\"".route('legal').'" class="rt-link">Documentos Legais</a>.',
            'Essa adesão é feita pela internet, marcando a caixa de aceite. Esse clique tem o mesmo valor de uma assinatura.',
            'Se você não concorda com esses documentos, não crie a conta nem faça compras.',
            'Os documentos podem ser atualizados. Vale sempre a versão publicada no site, e mudanças importantes são avisadas nas notícias.',
        ]],
        ['title' => 'Registro da Adesão', 'clauses' => [
            'Guardamos a data e a hora da criação da conta e de cada compra, junto com o endereço IP de onde ela foi feita.',
            'Esses registros servem de prova da adesão e são tratados conforme a <a href="'.route('legal.show', 'privacy').'" class="rt-link">Política de Privacidade</a>.',
        ]],
        ['title' => 'Responsabilidade', 'clauses' => [
            "O {$server} é oferecido no estado em que se encontra, sem garantia de funcionamento contínuo, como descrito no <a href=\"".route('legal.show', 'agreement').'" class="rt-link">Contrato de Serviço</a>.',
            'Menores de 18 anos só podem aderir com a autorização dos pais ou responsáveis, principalmente para fazer compras.',
        ]],
    ],
];
