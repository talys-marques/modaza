<?php
/** Página com todos os produtos e os filtros (/produtos/). Os produtos vêm do Catálogo. */
return [
    'label' => 'Todos os produtos',
    'order' => 21,
    'schema' => 'CollectionPage',
    'description' => 'A página com todos os produtos, a busca e os filtros. Os produtos são cadastrados em Conteúdo → Catálogo.',
    'fields' => [
        'lead' => Field::textarea('Texto de abertura'),
    ],
];
