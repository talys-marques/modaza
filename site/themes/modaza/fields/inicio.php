<?php
/** Página inicial (/). As linhas, os produtos, as revendas e as perguntas vêm de outros lugares. */
return [
    'label' => 'Página inicial',
    'order' => 1,
    'description' => 'Textos e fotos da página inicial. As linhas vêm das páginas de cada linha; os lançamentos, do Catálogo; as revendas e as perguntas, de "Contatos, revendas e rodapé"; os catálogos, da página Catálogos.',
    'fields' => [
        'hero' => Field::group('Abertura', [
            'chamada' => Field::text('Texto pequeno acima do título', 'Ex.: Construir · Decorar · Iluminar'),
            'titulo' => Field::text('Título'),
            'texto' => Field::textarea('Texto abaixo do título'),
            'botao' => Field::button('Botão principal'),
            'botao2' => Field::button('Segundo botão'),
            'fotos' => Field::list('Fotos', 'Foto', [
                'imagem' => Field::image('Imagem'),
                'alt' => Field::text('Descrição da foto'),
            ], 'alt', 'Três fotos: a primeira é a grande; as outras duas ficam ao lado.'),
        ]),
        'faixa' => Field::group('Faixa larga', [
            'imagem' => Field::image('Imagem', 'Ocupa a largura toda da página. Use uma imagem larga, com pelo menos 1920 px de largura.'),
            'alt' => Field::text('Descrição da imagem'),
            'fundo' => Field::text('Cor de fundo', 'Cor das laterais em telas mais largas que a imagem, em hexadecimal. Ex.: #3c3c3c'),
        ], 'Vazio: a faixa não aparece.'),
        'linhas' => modaza_campo_secao('Seção das linhas', false),
        'destaques' => Field::group('Destaques', [
            'chamada' => Field::text('Texto pequeno acima do título'),
            'titulo' => Field::text('Título'),
            'skus' => Field::text('Produtos (SKUs)', 'Separe por vírgula. Ex.: 100030032, 100018733. Usados enquanto nenhum produto estiver marcado como lançamento.'),
        ]),
        'lancamentos' => Field::group('Lançamentos', [
            'chamada' => Field::text('Texto pequeno acima do título'),
            'titulo' => Field::text('Título'),
        ], 'A seção mostra os produtos marcados como "Lançamento" no Catálogo (até 8). Sem nenhum marcado, aparecem os Destaques.'),
        'quem_somos' => Field::group('Quem somos', [
            'chamada' => Field::text('Texto pequeno acima do título'),
            'titulo' => Field::text('Título'),
            'texto' => Field::html('Manifesto'),
            'fecho' => Field::text('Frase de fechamento'),
            'assinatura' => Field::text('Assinatura'),
        ]),
        'catalogos' => modaza_campo_secao('Seção dos catálogos', true, 'Os catálogos vêm da página Catálogos.'),
        'onde_encontrar' => modaza_campo_secao('Onde encontrar', true, 'As revendas vêm de "Contatos, revendas e rodapé".'),
        'faq' => modaza_campo_secao('Perguntas frequentes', true, 'As perguntas vêm de "Contatos, revendas e rodapé" (as marcadas para a página inicial).'),
        'contato' => modaza_campo_secao('Contato', true),
    ],
];
