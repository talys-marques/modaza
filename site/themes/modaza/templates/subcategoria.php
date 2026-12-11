<?php
/**
 * Página de uma subcategoria (/categoria-produto/{linha}/{subcategoria}/), montada por
 * modaza_pagina_sub() a partir dos produtos que a usam. O texto de abertura vem da página da linha.
 * @var array $linha  @var array $sub  @var string $lead
 */
modaza_lista_ld($sub['produtos']);
?>
<?= modaza_listagem([
    'titulo' => $sub['nome'],
    'lead' => $lead,
    'produtos' => $sub['produtos'],
    'trilha' => [['Início', url('/')], [modaza_pagina('produtos')['title'] ?? 'Produtos', modaza_url_pagina('produtos', '/produtos/')], [$linha['nome'], $linha['url']], [$sub['nome'], $sub['url']]],
    'pilar' => $linha,
    'sub' => $sub,
]) ?>
