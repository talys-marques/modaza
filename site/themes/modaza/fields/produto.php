<?php
/**
 * Um produto do catálogo, em /produtos/{endereço}/. Editado em Conteúdo → Catálogo
 * (extensions/catalogo/), que agrupa estes campos em blocos. Título da página = nome do produto.
 * Rascunho = fora do site (e fora das listas e da busca).
 */
// Com a extensão do Catálogo, os produtos saem da lista de Conteúdo do site (ficam em Conteúdo → Catálogo)
if (App::$path === '/admin/content' && class_exists('CatalogoPainel')) {
    return null;
}

return [
    'label' => 'Produto',
    'order' => 30,
    'repeatable' => true,
    'schema' => 'ItemPage',
    'path' => '/produtos/',
    'index' => 'modaza_indice_produto',
    'menu' => 'search', // Configurações → Menu: os 300+ produtos só aparecem ao buscar
    'description' => 'Um produto do catálogo. Aparece na página da linha e das subcategorias escolhidas. Rascunho = fora do site.',
    'fields' => [
        'sku' => Field::text('SKU', 'Código do produto, só números. Ex.: 100019146. Não pode repetir.'),
        'pilar' => Field::select('Linha', MODAZA_PILARES, 'Em qual linha o produto aparece no menu e nas páginas de categoria.'),
        'subcategorias' => Field::list('Subcategorias', 'Subcategoria', [
            'nome' => Field::text('Nome', 'Escreva igual aos outros produtos (as já usadas aparecem como sugestão). Uma subcategoria nova vira página sozinha.'),
        ], 'nome', 'Pelo menos uma. A primeira é a principal. Para incluir mais uma, use "+ Subcategoria".'),
        'tags' => Field::text('Palavras para a busca', 'Separe por vírgula. Ex.: deck, área externa, piscina. Não aparecem no site, só ajudam a busca.'),
        'lancamento' => Field::select('Lançamento', ['' => 'Não', 'sim' => 'Sim'], 'Sim: aparece na seção Lançamentos da página inicial e com o selo "Lançamento".'),
        'descricao_curta' => Field::textarea('Texto de abertura', 'Aparece ao lado das fotos. Um ou dois parágrafos.'),
        'descricao' => Field::html('Sobre o produto', 'Texto mais longo, abaixo das fotos. Vazio: a seção não aparece.'),
        'garantia' => Field::text('Garantia', 'Ex.: 60 meses sobre defeitos de fabricação.'),
        'link_compra' => Field::link('Link de compra', 'Endereço completo (https://...) do produto na loja parceira. Vazio: o botão vira "Onde encontrar".'),
        'imagens' => Field::list('Fotos', 'Foto', [
            'imagem' => Field::image('Imagem'),
            'alt' => Field::text('Descrição da foto', 'O que aparece na foto, em poucas palavras. Ajuda quem usa leitor de tela e o Google.'),
        ], 'alt', 'A primeira foto é a do cartão nas listas. Use as setas para mudar a ordem. Fotos quadradas ficam melhores.'),
        'video_unico' => Field::select('Vídeo único em largura total', ['' => 'Não', 'sim' => 'Sim'], 'Sim: a página mostra só o primeiro vídeo da lista, de ponta a ponta da tela e sem nenhum texto (nem o título da seção, nem o do vídeo). Não: mostra todos os vídeos, com os textos.'),
        'videos' => Field::list('Vídeos', 'Vídeo', [
            'link' => Field::link('Link do vídeo', 'Abra o vídeo no YouTube ou no Vimeo, copie o endereço completo e cole aqui. Ex.: https://www.youtube.com/watch?v=abc123XYZ45. O vídeo precisa ser público ou "não listado" no YouTube, ou público no Vimeo.'),
            'titulo' => Field::text('Título (opcional)', 'Aparece abaixo do vídeo. Ex.: Como instalar o deck WPC.'),
        ], 'titulo', 'Aparecem na página do produto, logo antes de "Você também pode gostar". Para incluir mais um, use "+ Adicionar vídeo"; as setas mudam a ordem. Sem vídeos, a seção não aparece.'),
        'especificacoes' => Field::list('Ficha técnica', 'Linha', [
            'grupo' => Field::text('Grupo', 'Título do bloco da ficha. Ex.: Informações gerais, Dimensões. Linhas com o mesmo grupo ficam juntas.'),
            'atributo' => Field::text('Atributo', 'Ex.: Cor, Material, Largura.'),
            'valor' => Field::text('Valor', 'Ex.: Imbuia, WPC, 2,90 m.'),
        ], 'atributo', 'Uma linha por informação, na ordem em que aparecem.'),
        'pendencia' => Field::textarea('Pendência (não aparece no site)', 'Anotação interna: o que falta corrigir antes de publicar.'),
    ],
];
