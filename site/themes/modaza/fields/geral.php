<?php
/** Contatos, revendas, perguntas frequentes e rodapé: aparecem em várias páginas. */
return [
    'label' => 'Contatos, revendas e rodapé',
    'order' => 100,
    'shared' => true,
    'description' => 'O que se repete no site: o menu do topo, contatos, as revendas de "Onde encontrar", as perguntas frequentes e o rodapé. O item "Produtos" do menu (com as linhas e as subcategorias) é montado sozinho.',
    'fields' => [
        'menu' => Field::list('Menu do topo', 'Item', [
            'texto' => Field::text('Texto', 'Curto. Ex.: Garantia.'),
            'link' => Field::link('Link', 'Página do site (ex.: /garantia/) ou parte da página inicial (ex.: /#ondeencontrar).'),
        ], 'texto', 'Aparecem depois de "Produtos", que abre as linhas e as subcategorias. Use as setas para mudar a ordem.'),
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
        'formulario' => Field::group('Formulário de contato', [
            'tipos' => Field::textarea('Assuntos', 'Um por linha. Aparecem na lista "Assunto" do formulário.'),
            'emarsys_form' => Field::text('ID do formulário na Emarsys', 'Preenchido pelo time de CRM. Vazio: o formulário abre um e-mail para o endereço de contato.'),
            'emarsys_campos' => Field::text('IDs dos campos na Emarsys', 'Na ordem nome, e-mail, telefone, assunto, mensagem, separados por vírgula. Ex.: inp_1, inp_3, , , '),
        ]),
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
