<?php
/**
 * Todos os produtos (/produtos/), com a busca e as linhas. Os produtos vêm do Catálogo.
 * @var array $post  @var array $fields
 */
$produtos = modaza_produtos();
modaza_lista_ld($produtos);
?>
<?= modaza_listagem([
    'titulo' => $post['title'],
    'lead' => $fields['lead'],
    'produtos' => $produtos,
    'trilha' => [['Início', url('/')], [$post['title'], post_url($post)]],
    'legado' => true,
]) ?>
