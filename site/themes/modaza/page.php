<?php
/**
 * Página comum (criada em Páginas, sem modelo do Conteúdo do site), no visual da Modaza
 * (substitui theme/page.php). Ex.: política de privacidade, uma página de campanha.
 * @var array $post  @var bool $preview  @var bool $is_home  esta é a página escolhida como inicial
 */
$isHome = !empty($is_home);
?>
<?php if ($isHome) slot('home-top', get_defined_vars()) ?>
<?php if ($preview): ?>
  <div class="preview-bar">Pré-visualização · esta página ainda não está publicada</div>
<?php endif ?>

<article>
  <header class="page-head">
    <div class="container page-head__inner">
      <?php if (!$isHome): ?><?= modaza_trilha([['Início', url('/')], [$post['title'], post_url($post)]]) ?><?php endif ?>
      <h1><?= e($post['title']) ?></h1>
    </div>
  </header>
  <div class="container article__body">
    <?php if ($post['cover']): ?>
      <figure class="article__cover"><?= image_tag($post['cover'], '(max-width: 60rem) 100vw, 56rem', ['alt' => $post['cover_alt'], 'fetchpriority' => 'high']) ?></figure>
    <?php endif ?>
    <div class="prose article__prose">
      <?= $post['content'] ?>
    </div>
    <?php slot('page-after-content', get_defined_vars()) ?>
  </div>
</article>
<?php if ($isHome) slot('home-bottom', get_defined_vars()) ?>
