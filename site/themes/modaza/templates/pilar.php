<?php
/**
 * Página de uma linha (/categoria-produto/{linha}/): os produtos da linha com a busca.
 * O endereço da página é o nome da linha (construir, decorar...). Campos em fields/pilar.php.
 * @var array $post  @var array $fields
 */
$linha = modaza_linhas(true)[$post['slug']] ?? null;
$produtos = $linha['produtos'] ?? [];
if ($produtos) {
    modaza_lista_ld($produtos);
}
?>
<?= modaza_listagem([
    'titulo' => $post['title'],
    'lead' => $fields['resumo'],
    'produtos' => $produtos,
    'trilha' => [['Início', url('/')], [modaza_pagina('produtos')['title'] ?? 'Produtos', modaza_url_pagina('produtos', '/produtos/')], [$post['title'], post_url($post)]],
    'pilar' => $linha,
]) ?>
