<?php
/**
 * Posts de uma categoria, tag ou autor do blog, no visual da Modaza (substitui theme/archive.php).
 * @var string $label  @var string $name  @var array $posts  @var array $pagination  @var callable $page_link
 * @var string $description  HTML da categoria/tag (Painel → SEO), só na primeira página
 */
$description = trim($description ?? '');
$trilha = modaza_trilha_blog();
$trilha[] = [$name, ''];
$total = (int) $pagination['total'];
?>
<section class="page-head">
  <div class="container page-head__inner">
    <?= modaza_trilha($trilha) ?>
    <span class="eyebrow"><?= e($label) ?></span>
    <h1><?= e($name) ?></h1>
    <?php // HTML escrito pelo admin no editor visual, como o conteúdo dos posts: vai sem e(). ?>
    <?php if ($description !== ''): ?><div class="prose blog-intro"><?= $description ?></div><?php endif ?>
    <p class="muted"><?= $total ?> <?= $total === 1 ? 'post' : 'posts' ?></p>
    <?= modaza_chips_blog($label === 'Categoria' ? $name : '') ?>
  </div>
</section>

<section class="section section--tight">
  <div class="container">
    <div class="post-grid">
      <?php foreach ($posts as $p): ?><?= modaza_cartao_post($p, 2) ?><?php endforeach ?>
    </div>
    <?php partial('pagination', ['pagination' => $pagination, 'link' => $page_link]) ?>
  </div>
</section>
