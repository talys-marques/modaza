<?php
/** Pesquisa de satisfação (/satisfacao/), com o formulário da Emarsys. */
return [
    'label' => 'Pesquisa de satisfação',
    'order' => 43,
    'description' => 'A pesquisa de satisfação (NPS), aberta pelo link dos e-mails da Emarsys. O formulário fica no código do tema (partials/nps.php e assets/nps.js) e a página fica fora do Google.',
    'fields' => [
        'lead' => Field::textarea('Texto de abertura'),
    ],
];
