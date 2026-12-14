<?php
/**
 * Post do blog no visual da Modaza (substitui theme/post.php). Variáveis de Site::renderPost().
 * @var array $post  @var array|null $author  @var array|null $prev  @var array|null $next
 * @var array $related  posts do "Leia também"  @var bool $preview  @var int $reading_time  @var array $site
 */
$related = $related ?? [];
$categoria = $post['categories'][0] ?? null;
$trilha = modaza_trilha_blog();
if ($categoria) {
    $trilha[] = [$categoria, term_url('category', $categoria)];
}
$trilha[] = [$post['title'], post_url($post)];
$shareUrl = rawurlencode(absolute_url(post_path($post)));
$shareText = rawurlencode($post['title']);
?>
<?php if ($preview): ?>
  <div class="preview-bar">Pré-visualização · este conteúdo ainda não está publicado</div>
<?php endif ?>

<?= modaza_visto($post, $preview) ?>
<article class="article">
  <header class="page-head">
    <div class="container page-head__inner article__head">
      <?= modaza_trilha($trilha) ?>
      <?php if ($post['categories']): ?>
        <p class="article__cats">
          <?php foreach ($post['categories'] as $c): ?>
            <a class="eyebrow" href="<?= e(term_url('category', $c)) ?>"><?= e($c) ?></a>
          <?php endforeach ?>
        </p>
      <?php endif ?>
      <h1><?= e($post['title']) ?></h1>
      <p class="article__meta">
        <?php if ($site['show_author']): ?>
          <a href="<?= e(author_url($post['author'])) ?>"><?= e($author['name'] ?? $post['author']) ?></a>
        <?php endif ?>
        <time datetime="<?= e($post['published_at']) ?>"><?= e(format_date($post['published_at'] ?: $post['updated_at'])) ?></time>
        <span><?= (int) $reading_time ?> min de leitura</span>
      </p>
    </div>
  </header>

  <div class="container article__body">
    <?php if ($post['cover']): ?>
      <figure class="article__cover"><?= image_tag($post['cover'], '(max-width: 60rem) 100vw, 56rem', ['alt' => $post['cover_alt'], 'fetchpriority' => 'high']) ?></figure>
    <?php endif ?>

    <?php slot('post-before-content', get_defined_vars()) ?>
    <div class="prose article__prose">
      <?= $post['content'] ?>
    </div>
    <?php slot('post-after-content', get_defined_vars()) ?>

    <footer class="article__foot">
      <?php if ($post['tags']): ?>
        <ul class="chips" aria-label="Tags">
          <?php foreach ($post['tags'] as $tag): ?>
            <li><a class="chip" href="<?= e(term_url('tag', $tag)) ?>">#<?= e($tag) ?></a></li>
          <?php endforeach ?>
        </ul>
      <?php endif ?>
      <p class="article__share">
        <span>Compartilhar:</span>
        <a href="https://wa.me/?text=<?= $shareText ?>%20<?= $shareUrl ?>" target="_blank" rel="noopener">WhatsApp</a>
        <a href="https://www.facebook.com/sharer/sharer.php?u=<?= $shareUrl ?>" target="_blank" rel="noopener">Facebook</a>
        <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= $shareUrl ?>" target="_blank" rel="noopener">LinkedIn</a>
        <a href="https://www.pinterest.com/pin/create/button/?url=<?= $shareUrl ?>&amp;description=<?= $shareText ?>" target="_blank" rel="noopener">Pinterest</a>
      </p>
    </footer>

    <?php if ($prev || $next): ?>
      <nav class="article__nav" aria-label="Outros posts">
        <?php if ($prev): ?>
          <a href="<?= e(post_url($prev)) ?>" rel="prev"><span>Anterior</span><?= e($prev['title']) ?></a>
        <?php else: ?><span></span><?php endif ?>
        <?php if ($next): ?>
          <a href="<?= e(post_url($next)) ?>" rel="next" class="article__next"><span>Próximo</span><?= e($next['title']) ?></a>
        <?php endif ?>
      </nav>
    <?php endif ?>
  </div>
</article>

<?php if ($related): ?>
  <section class="section section--white">
    <div class="container">
      <div class="section-head">
        <div class="section-head__text"><h2>Leia também</h2></div>
      </div>
      <div class="post-grid">
        <?php foreach ($related as $r): ?><?= modaza_cartao_post($r) ?><?php endforeach ?>
      </div>
    </div>
  </section>
<?php endif ?>
