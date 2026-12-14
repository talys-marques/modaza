<?php
/**
 * Extensão da Modaza: conta as visitas das páginas (sem cookie e sem dado pessoal) para a seção
 * "Mais vistos" da página inicial e para a tela Conteúdo → Mais vistos do painel.
 * Para remover, apague a pasta extensions/mais-vistos/: a seção some da página inicial e nada quebra.
 */
return [
    'name' => 'Mais vistos',
    'routes' => function (Router $router): void {
        // O script.js do tema avisa a visita com navigator.sendBeacon (POST, sem corpo)
        $router->post('/vistos/{id:\d+}', fn($p) => MaisVistos::registrar((int) $p['id']));
        $router->get('/admin/mais-vistos', fn() => MaisVistos::painel());
    },
    'menu' => [
        ['key' => 'mais-vistos', 'url' => '/admin/mais-vistos', 'label' => 'Mais vistos', 'role' => 'author', 'group' => 'Conteúdo'],
    ],
    // Sem 'server_data' de propósito: data/vistos/ vem no backup do painel e vai no .zip, porque a
    // infra esvazia o public_html antes de extrair (com server_data a contagem zeraria a cada envio)
];
