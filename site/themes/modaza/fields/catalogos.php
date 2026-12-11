<?php
/** Catálogos em PDF (/catalogos/). Também aparecem na página inicial. */
return [
    'label' => 'Catálogos',
    'order' => 40,
    'schema' => 'CollectionPage',
    'description' => 'Os catálogos em PDF de cada linha. Também aparecem na página inicial.',
    'fields' => [
        'lead' => Field::textarea('Texto de abertura'),
        'itens' => Field::list('Catálogos', 'Catálogo', [
            'titulo' => Field::text('Nome', 'Ex.: Porcelanatos.'),
            'ano' => Field::text('Ano', 'Ex.: 2026.'),
            'arquivo' => Field::link('Arquivo PDF', 'Envie o PDF pela Mídia e cole o endereço, ou, se tiver mais de 20 MB, envie por FTP para public_html/arquivos/catalogos/ e escreva /arquivos/catalogos/nome-do-arquivo.pdf'),
            'tamanho' => Field::text('Tamanho', 'Ex.: 44,9 MB. Aparece no botão de baixar.'),
            'capa' => Field::image('Capa'),
        ], 'titulo', 'Use as setas para mudar a ordem.'),
    ],
];
