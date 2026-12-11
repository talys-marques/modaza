<?php
/**
 * Cartão de um produto nas listas (modaza_cartao()). $produto vem de modaza_produto();
 * $sizes = largura em que a foto aparece; $eager = foto sem carregamento sob demanda.
 */
$eager = $eager ?? false;
$sub = $produto['subcategorias'][0]['nome'] ?? $produto['pilar_nome'];
?>
<li class="card" data-busca="<?= e($produto['busca']) ?>" data-nome="<?= e($produto['nome']) ?>" data-pilar="<?= e($produto['pilar']) ?>">
  <a href="<?= e($produto['url']) ?>" class="card__link">
    <div class="card__media">
      <?php if ($produto['foto'] !== ''): ?>
        <?= image_tag($produto['foto'], $sizes, ['alt' => '', 'loading' => $eager ? null : 'lazy', 'decoding' => 'async']) ?>
      <?php endif ?>
      <?php if ($produto['lancamento']): ?><span class="card__badge">Lançamento</span><?php endif ?>
    </div>
    <div class="card__body">
      <span class="card__cat"><?= modaza_forma($produto['pilar'], 'card__shape') ?><?= e($sub) ?></span>
      <h3 class="card__name"><?= e($produto['nome']) ?></h3>
      <?php if ($produto['sku'] !== ''): ?><span class="card__sku">SKU <?= e($produto['sku']) ?></span><?php endif ?>
    </div>
  </a>
</li>
