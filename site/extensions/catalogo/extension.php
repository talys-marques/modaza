<?php
/**
 * Extensão da Modaza: tela Conteúdo → Catálogo, para cadastrar e editar os produtos. Os produtos
 * continuam sendo páginas do Conteúdo do site (modelo "produto" do tema themes/modaza/).
 * Para remover, apague a pasta extensions/catalogo/: os produtos voltam para Conteúdo do site e
 * nada se perde.
 */
return [
    'name' => 'Catálogo de produtos',
    'routes' => function (Router $router): void {
        $router->get('/admin/catalogo', fn() => CatalogoPainel::lista());
        $router->get('/admin/catalogo/{arquivo:catalogo\.(?:js|css)}', fn($p) => CatalogoPainel::arquivo($p['arquivo']));
        $router->post('/admin/catalogo/novo', fn() => CatalogoPainel::novo());
        $router->any('/admin/catalogo/{id:\d+}', fn($p) => CatalogoPainel::editar((int) $p['id']));
        $router->post('/admin/catalogo/{id:\d+}/versao', fn($p) => CatalogoPainel::versao((int) $p['id']));
        $router->post('/admin/catalogo/{id:\d+}/pendencia', fn($p) => CatalogoPainel::dispensarPendencia((int) $p['id']));
        $router->post('/admin/catalogo/{id:\d+}/lixeira', fn($p) => CatalogoPainel::lixeira((int) $p['id']));
    },
    'menu' => [
        ['key' => 'catalogo', 'url' => '/admin/catalogo', 'label' => 'Catálogo', 'role' => 'author', 'group' => 'Conteúdo'],
    ],
];
