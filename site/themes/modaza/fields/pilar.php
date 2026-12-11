<?php
/**
 * Página de uma linha (Construir, Decorar, Iluminar, Proteger), em /categoria-produto/{linha}/.
 * O endereço da página tem de ser o nome da linha em minúsculas (construir, decorar...).
 * Os produtos entram sozinhos: são os do catálogo com esta linha.
 */
return [
    'label' => 'Linha de produtos',
    'order' => 20,
    'repeatable' => true,
    'schema' => 'CollectionPage',
    'path' => '/categoria-produto/',
    'description' => 'Uma das linhas (Construir, Decorar, Iluminar, Proteger). O endereço é o nome da linha: construir, decorar, iluminar ou proteger. Os produtos aparecem sozinhos, a partir do Catálogo.',
    'fields' => [
        'resumo' => Field::textarea('Resumo', 'Uma frase. Aparece no topo da página, na página inicial e no menu.'),
        'capa' => Field::image('Foto da linha', 'Aparece no cartão da linha na página inicial. Vazio: a foto do primeiro produto.'),
        'subcategorias' => Field::list('Textos das subcategorias', 'Subcategoria', [
            'nome' => Field::text('Subcategoria', 'Igual ao nome usado nos produtos. Ex.: Porcelanato.'),
            'texto' => Field::textarea('Texto de abertura', 'Aparece no topo da página da subcategoria e no Google.'),
        ], 'nome', 'Opcional. Subcategoria sem texto mostra "N opções de ..." no topo.'),
    ],
];
