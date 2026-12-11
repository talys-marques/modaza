<?php
/**
 * Catálogos em PDF (/catalogos/). Campos em fields/catalogos.php; os mesmos itens aparecem na
 * página inicial.
 * @var array $post  @var array $fields
 */
$itens = array_values(array_filter($fields['itens'], fn($c) => $c['titulo'] !== ''));
?>
<section class="page-head">
  <div class="container page-head__inner">
    <?= modaza_trilha([['Início', url('/')], [$post['title'], post_url($post)]]) ?>
    <h1><?= e($post['title']) ?></h1>
    <?php if ($fields['lead'] !== ''): ?><p class="lead"><?= nl2br(e($fields['lead'])) ?></p><?php endif ?>
  </div>
</section>

<section class="section section--tight">
  <ul class="container catalogs">
    <?php foreach ($itens as $c): ?>
      <?php $info = trim('PDF' . ($c['tamanho'] !== '' ? ' · ' . $c['tamanho'] : '')); ?>
      <li class="catalog">
        <a class="catalog__cover" href="<?= e($c['arquivo']) ?>" target="_blank" rel="noopener" tabindex="-1" aria-hidden="true">
          <?php if ($c['capa'] !== ''): ?><?= image_tag($c['capa'], '(max-width: 40rem) 100vw, 25vw', ['alt' => '', 'loading' => 'lazy']) ?><?php endif ?>
          <?php if ($c['ano'] !== ''): ?><span class="catalog__year"><?= e($c['ano']) ?></span><?php endif ?>
        </a>
        <div class="catalog__body">
          <h2><?= e($c['titulo']) ?></h2>
          <p class="muted"><?= e($info) ?></p>
          <?php if ($c['arquivo'] !== ''): ?>
            <a class="btn btn--ghost" href="<?= e($c['arquivo']) ?>" target="_blank" rel="noopener">
              <?= modaza_icone('download') ?> Baixar catálogo
              <span class="sr-only">de <?= e($c['titulo']) ?> (<?= e($info) ?>)</span>
            </a>
          <?php endif ?>
        </div>
      </li>
    <?php endforeach ?>
  </ul>
</section>
