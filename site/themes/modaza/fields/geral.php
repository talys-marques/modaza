<?php
/** Contatos, revendas, perguntas frequentes e rodapé: aparecem em várias páginas. */
return [
    'label' => 'Contatos, revendas e rodapé',
    'order' => 100,
    'shared' => true,
    'description' => 'O que se repete no site: contatos, as revendas de "Onde encontrar", as perguntas frequentes e o rodapé. O menu do topo fica em Configurações → Menu.',
    'fields' => [
        'contato' => Field::group('Contato', [
            'email' => Field::text('E-mail', 'Ex.: contato@modaza.com.br'),
            'whatsapp' => Field::text('WhatsApp', 'Com DDD. Ex.: (51) 99501-6168'),
            'empresa' => Field::text('Razão social', 'Aparece no rodapé.'),
            'endereco' => Field::text('Endereço', 'Aparece no rodapé. Ex.: BR 116, km 223,5 · Dois Irmãos – RS'),
        ]),
        'revendas' => Field::list('Onde encontrar (revendas)', 'Revenda', [
            'nome' => Field::text('Nome'),
            'logo' => Field::image('Logo'),
            'tipo' => Field::text('Tipo', 'Ex.: Revenda autorizada; Lojas físicas e on-line.'),
            'link' => Field::link('Link do botão', 'Site, página de lojas ou WhatsApp (https://wa.me/55DDDNUMERO). Vazio: sem botão.'),
            'acao' => Field::text('Texto do botão', 'Ex.: Chamar no WhatsApp; Ver lojas.'),
        ], 'nome', 'Aparecem na página inicial e na página de cada produto. Use as setas para mudar a ordem.'),
        'faq' => Field::list('Perguntas frequentes', 'Pergunta', [
            'pergunta' => Field::text('Pergunta'),
            'resposta' => Field::textarea('Resposta'),
            'home' => Field::select('Mostrar na página inicial', ['sim' => 'Sim', '' => 'Não']),
        ], 'pergunta', 'Todas aparecem em Atendimento ao cliente; as marcadas, também na página inicial. Viram resultado especial no Google.'),
        'rodape' => Field::group('Rodapé', [
            'frase' => Field::text('Frase abaixo do logo', 'Ex.: Faz parte da sua vida'),
            'texto' => Field::textarea('Texto ao lado do logo'),
            'colunas' => Field::list('Colunas de links', 'Coluna', [
                'titulo' => Field::text('Título', 'Ex.: Atendimento.'),
                'linhas' => Field::select('Começar com as linhas de produtos', ['' => 'Não', 'sim' => 'Sim'], 'Sim: a coluna lista Construir, Decorar... antes dos links abaixo.'),
                'links' => Field::list('Links', 'Link', [
                    'texto' => Field::text('Texto'),
                    'link' => Field::link('Link'),
                ], 'texto'),
            ], 'titulo', 'Até quatro colunas ficam lado a lado. Use as setas para mudar a ordem.'),
        ]),
    ],
];
