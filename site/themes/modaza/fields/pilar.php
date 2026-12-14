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
        'topo' => Field::group('Topo da página', [
            'fundo' => Field::image('Imagem de fundo', 'PNG, JPG ou WebP (SVG não é aceito). Vazio: a estampa da linha.'),
            'encaixe' => Field::select('Como a imagem de fundo aparece', [
                'repetir' => 'Repetida lado a lado (estampa)',
                'cobrir' => 'Uma imagem só, cobrindo o topo todo (foto)',
            ], 'Estampa: a imagem se repete com 13rem (cerca de 200 px) de altura, então as bordas precisam se encaixar. Foto: use uma imagem larga, com pelo menos 1920 px, e deixe a esquerda tranquila, onde ficam o título e os textos.'),
            'selo' => Field::image('Imagem da direita', 'Fica na caixa à direita do título, só em telas de computador. PNG ou WebP com fundo, por volta de 600 × 320 px. Vazio: o topo fica só com o título e os textos.'),
            'selo_alt' => Field::text('Descrição da imagem da direita', 'O que está escrito ou desenhado nela. Ex.: Construir faz parte da sua vida.'),
        ], 'Vale também para as páginas das subcategorias desta linha.'),
        'subcategorias' => Field::list('Textos das subcategorias', 'Subcategoria', [
            'nome' => Field::text('Subcategoria', 'Igual ao nome usado nos produtos. Ex.: Porcelanato.'),
            'texto' => Field::textarea('Texto de abertura', 'Aparece no topo da página da subcategoria e no Google.'),
        ], 'nome', 'Opcional. Subcategoria sem texto mostra "N opções de ..." no topo.'),
    ],
];
