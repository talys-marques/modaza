<?php
/**
 * Lista de posts do blog no visual da Modaza (substitui theme/home.php). Aparece no endereço da
 * página escolhida em Configurações → Página inicial → Página dos posts. A estrutura escolhida
 * lá (Clássica, Revista...) não vale aqui: os posts saem sempre em cartões.
 * @var array|null $featured  @var array $side  @var array $posts  @var array|null $blog
 * @var array $pagination  @var callable $page_link  @var array $site
 */
$lista = array_values(array_filter(array_merge([$featured], $side, $posts)));
$titulo = $blog['title'] ?? $site['title'];
$intro = $blog && $pagination['page'] === 1 && trim(strip_tags($blog['content'], '<img><iframe><video>')) !== '' ? $blog['content'] : '';
$trilha = [['Início', url('/')], [$titulo, $blog ? post_url($blog) : url('/')]];
?>
<section class="page-head">
  <div class="container page-head__inner">
    <?= modaza_trilha($trilha) ?>
    <h1><?= e($titulo) ?></h1>
    <?php // Texto escrito na própria página dos posts, acima da lista (HTML do editor). ?>
    <?php if ($intro !== ''): ?><div class="prose blog-intro"><?= $intro ?></div><?php endif ?>
    <?= modaza_chips_blog() ?>
  </div>
</section>

<section class="section section--tight">
  <div class="container">
    <?php if ($lista): ?>
      <div class="post-grid">
        <?php foreach ($lista as $p): ?><?= modaza_cartao_post($p, 2) ?><?php endforeach ?>
      </div>
      <?php partial('pagination', ['pagination' => $pagination, 'link' => $page_link]) ?>
    <?php else: ?>
      <div class="empty"><p>Nenhum post publicado ainda.</p></div>
    <?php endif ?>
  </div>
</section>
