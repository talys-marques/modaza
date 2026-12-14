<?php
/**
 * Cartão de um post do blog (modaza_cartao_post()): na lista do blog, nas categorias, no
 * "Leia também" e na seção do blog da página inicial.
 * @var array $post  item do índice (sem o conteúdo)  @var int $nivel  nível do título
 */
$nivel = (int) ($nivel ?? 3);
$categoria = $post['categories'][0] ?? null;
?>
<article class="post-card">
  <a class="post-card__media" href="<?= e(post_url($post)) ?>" tabindex="-1" aria-hidden="true">
    <?php if ($post['cover'] !== ''): ?>
      <?= image_tag($post['cover'], '(max-width: 40rem) 100vw, (max-width: 64rem) 50vw, 24rem', ['alt' => '', 'loading' => 'lazy', 'decoding' => 'async']) ?>
    <?php else: ?>
      <?= modaza_marca('simbolo', 'post-card__simbolo') ?>
    <?php endif ?>
  </a>
  <div class="post-card__body">
    <?php if ($categoria): ?><a class="post-card__cat" href="<?= e(term_url('category', $categoria)) ?>"><?= e($categoria) ?></a><?php endif ?>
    <h<?= $nivel ?> class="post-card__title"><a href="<?= e(post_url($post)) ?>"><?= e($post['title']) ?></a></h<?= $nivel ?>>
    <?php if ($post['excerpt'] !== ''): ?><p class="post-card__excerpt"><?= e($post['excerpt']) ?></p><?php endif ?>
    <p class="post-card__meta">
      <time datetime="<?= e($post['published_at']) ?>"><?= e(format_date($post['published_at'])) ?></time>
      <span><?= (int) $post['reading_time'] ?> min de leitura</span>
    </p>
  </div>
</article>
