<?php
/** Garantia (/garantia/): condições e certificados de cada linha. */
return [
    'label' => 'Garantia',
    'order' => 41,
    'description' => 'Prazos, condições e certificados de garantia de cada linha de produtos.',
    'fields' => [
        'lead' => Field::textarea('Texto de abertura'),
        'linhas' => Field::list('Linhas', 'Linha', [
            'linha' => Field::text('Nome', 'Ex.: Revestimentos.'),
            'produtos' => Field::text('Produtos que cobre', 'Ex.: Decks, porcelanatos, painéis ripados.'),
            'texto' => Field::textarea('Condições'),
            'certificados' => Field::list('Certificados', 'Certificado', [
                'titulo' => Field::text('Nome', 'Ex.: Porcelanatos.'),
                'arquivo' => Field::link('Arquivo PDF', 'Envie o PDF pela Mídia e cole o endereço (ex.: /uploads/2026/12/garantia-porcelanatos.pdf).'),
            ], 'titulo'),
        ], 'linha'),
        'como_acionar' => Field::group('Como acionar a garantia', [
            'chamada' => Field::text('Texto pequeno acima do título', 'Ex.: Assistência técnica.'),
            'titulo' => Field::text('Título'),
            'passos' => Field::list('Passos', 'Passo', ['texto' => Field::textarea('Texto')], 'texto', 'Aparecem numerados, na ordem.'),
        ]),
    ],
];
