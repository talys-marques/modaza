<?php
/**
 * Página de um produto (/produtos/{endereço}/): galeria, ficha técnica, onde comprar,
 * vídeos e relacionados. Campos em fields/produto.php, editados em Conteúdo → Catálogo.
 * @var array $post  @var array $fields
 */
$f = $fields;
$linha = modaza_linhas(true)[$f['pilar']] ?? ['nome' => MODAZA_PILARES[$f['pilar']] ?? '', 'url' => modaza_url_linha($f['pilar'])];
$subNome = trim($f['subcategorias'][0]['nome'] ?? '');
$sub = $subNome !== '' ? ['nome' => $subNome, 'url' => modaza_url_sub($f['pilar'], $subNome)] : null;
$fotos = array_values(array_filter($f['imagens'], fn($i) => $i['imagem'] !== ''));
$ficha = modaza_ficha($f['especificacoes']);
$videos = modaza_videos($f['videos'], $post['title']);
$relacionados = modaza_relacionados($post);
$geral = modaza_geral();
$parceiro = $f['link_compra'] !== '' ? modaza_parceiro($f['link_compra']) : '';
$ondeEncontrar = url('/') . '#ondeencontrar';
$whatsapp = modaza_whatsapp($geral['contato']['whatsapp'] ?? '');
if ($whatsapp) {
    $whatsapp .= '?text=' . rawurlencode('Olá! Quero saber onde comprar o produto ' . $post['title'] . ($f['sku'] !== '' ? ' (SKU ' . $f['sku'] . ')' : '') . '.');
}
$trilha = array_values(array_filter([
    ['Início', url('/')],
    [$linha['nome'], $linha['url']],
    $sub ? [$sub['nome'], $sub['url']] : null,
    [$post['title'], post_url($post)],
]));
echo modaza_visto($post, !empty($preview));

// Dados estruturados do produto. Sem preço de propósito: o site é um catálogo, a venda é nos parceiros.
Seo::addGraph(array_filter([
    '@type' => 'Product',
    '@id' => '#produto',
    'name' => $post['title'],
    'sku' => $f['sku'],
    'mpn' => $f['sku'],
    'brand' => ['@type' => 'Brand', 'name' => setting('title')],
    'description' => $f['descricao_curta'] !== '' ? $f['descricao_curta'] : $post['title'],
    'category' => implode(' > ', array_filter([$linha['nome'], $subNome])),
    'image' => array_map(fn($i) => full_url($i['imagem']), $fotos),
    'url' => absolute_url(post_path($post)),
]), true);
?>
<div class="container product-top">
  <?= modaza_trilha($trilha) ?>
</div>

<article class="container product" data-pilar="<?= e($f['pilar']) ?>">
  <div class="gallery" data-gallery>
    <?php if ($fotos): ?>
      <button class="gallery__main" type="button" data-zoom aria-label="Ampliar foto">
        <?= image_tag($fotos[0]['imagem'], '(max-width: 56rem) 100vw, 46vw', ['alt' => $fotos[0]['alt'] !== '' ? $fotos[0]['alt'] : $post['title'], 'fetchpriority' => 'high', 'data-main' => '']) ?>
        <span class="gallery__zoom"><?= modaza_icone('maximize') ?></span>
      </button>
      <?php if (count($fotos) > 1): ?>
        <ul class="gallery__thumbs" aria-label="Fotos do produto">
          <?php foreach ($fotos as $i => $foto): ?>
            <?php $tamanho = Media::size($foto['imagem']); ?>
            <li>
              <button type="button" class="gallery__thumb"<?= $i === 0 ? ' aria-current="true"' : '' ?>
                data-src="<?= e($foto['imagem']) ?>" data-srcset="<?= e(Media::srcset($foto['imagem'])) ?>"
                data-w="<?= e($tamanho[0] ?? '') ?>" data-h="<?= e($tamanho[1] ?? '') ?>"
                data-alt="<?= e($foto['alt'] !== '' ? $foto['alt'] : $post['title']) ?>"
                aria-label="Foto <?= $i + 1 ?> de <?= count($fotos) ?>">
                <?= image_tag($foto['imagem'], '6rem', ['alt' => '', 'loading' => 'lazy', 'decoding' => 'async']) ?>
              </button>
            </li>
          <?php endforeach ?>
        </ul>
      <?php endif ?>
      <dialog class="lightbox" data-lightbox aria-label="Foto ampliada: <?= e($post['title']) ?>">
        <img src="<?= e($fotos[0]['imagem']) ?>" alt="<?= e($post['title']) ?>" data-lightbox-img>
        <form method="dialog">
          <button class="lightbox__close" aria-label="Fechar"><?= modaza_icone('x') ?></button>
        </form>
      </dialog>
    <?php endif ?>
  </div>

  <div class="info">
    <a class="eyebrow info__cat" href="<?= e($sub['url'] ?? $linha['url']) ?>"><?= e($linha['nome']) ?><?= $sub ? ' · ' . e($sub['nome']) : '' ?></a>
    <h1><?= e($post['title']) ?></h1>
    <?php if ($f['sku'] !== ''): ?><p class="info__sku">SKU <?= e($f['sku']) ?></p><?php endif ?>
    <?php if ($f['descricao_curta'] !== ''): ?><p class="info__desc"><?= nl2br(e($f['descricao_curta'])) ?></p><?php endif ?>

    <div class="info__actions">
      <?php if ($f['link_compra'] !== ''): ?>
        <a class="btn" href="<?= e($f['link_compra']) ?>">
          <?= modaza_icone('store') ?>
          <?= $parceiro !== '' ? 'Comprar no ' . e($parceiro) : 'Comprar no parceiro' ?>
          <?= modaza_icone('arrow-up-right') ?>
        </a>
      <?php else: ?>
        <a class="btn" href="<?= e($ondeEncontrar) ?>"><?= modaza_icone('map-pin') ?> Onde encontrar</a>
      <?php endif ?>
      <?php if ($whatsapp): ?>
        <a class="btn btn--ghost" href="<?= e($whatsapp) ?>"><?= modaza_icone('whatsapp') ?> Falar com a <?= e(setting('title')) ?></a>
      <?php endif ?>
    </div>
    <?php if ($f['link_compra'] !== ''): ?>
      <p class="info__note">Você será levado ao site de um parceiro autorizado. <a href="<?= e($ondeEncontrar) ?>">Ver outras lojas</a></p>
    <?php endif ?>

    <?php if ($f['garantia'] !== ''): ?>
      <div class="info__warranty">
        <?= modaza_icone('shield') ?>
        <div>
          <strong>Garantia</strong>
          <span><?= e($f['garantia']) ?></span>
          <a href="<?= e(modaza_url_pagina('garantia', '/garantia/')) ?>">Condições e certificados de garantia</a>
        </div>
      </div>
    <?php endif ?>

    <?php if ($ficha): ?>
      <div class="specs">
        <h2>Especificações</h2>
        <?php foreach ($ficha as $i => $g): ?>
          <details class="specs__group"<?= $i < 2 ? ' open' : '' ?>>
            <summary><?= e($g['grupo']) ?> <?= modaza_icone('chevron-down') ?></summary>
            <?php if ($g['pares']): ?>
              <dl>
                <?php foreach ($g['pares'] as [$atributo, $valor]): ?>
                  <div><dt><?= e($atributo) ?></dt><dd><?= e($valor) ?></dd></div>
                <?php endforeach ?>
              </dl>
            <?php endif ?>
            <?php if ($g['destaques']): ?>
              <ul class="specs__list">
                <?php foreach ($g['destaques'] as $d): ?><li><?= modaza_icone('check') ?><?= e($d) ?></li><?php endforeach ?>
              </ul>
            <?php endif ?>
          </details>
        <?php endforeach ?>
      </div>
    <?php endif ?>

    <?php if (trim(strip_tags($f['descricao'])) !== ''): ?>
      <div class="product-about">
        <h2>Sobre o produto</h2>
        <div class="prose"><?= $f['descricao'] ?></div>
      </div>
    <?php endif ?>
  </div>
</article>

<?php if ($videos && $f['video_unico'] === 'sim'): ?>
  <section class="videos videos--full" aria-label="Vídeo do produto">
    <?= $videos[0]['player'] ?>
  </section>
<?php elseif ($videos): ?>
  <section class="section section--deep videos" data-pilar="<?= e($f['pilar']) ?>" aria-labelledby="videos-titulo">
    <div class="container">
      <div class="section-head">
        <div class="section-head__text">
          <span class="eyebrow"><?= count($videos) > 1 ? 'Vídeos' : 'Vídeo' ?></span>
          <h2 id="videos-titulo">Veja o produto em vídeo</h2>
        </div>
      </div>
      <ul class="videos__grid<?= count($videos) === 1 ? ' videos__grid--single' : '' ?>">
        <?php foreach ($videos as $video): ?>
          <li>
            <?= $video['player'] ?>
            <?php if ($video['titulo'] !== ''): ?><p class="videos__title"><?= e($video['titulo']) ?></p><?php endif ?>
          </li>
        <?php endforeach ?>
      </ul>
    </div>
  </section>
<?php endif ?>

<?php if ($relacionados): ?>
  <section class="section section--white related" data-pilar="<?= e($f['pilar']) ?>">
    <div class="container">
      <div class="section-head">
        <div class="section-head__text">
          <span class="eyebrow">Da mesma linha</span>
          <h2>Você também pode gostar</h2>
        </div>
        <a class="link-arrow" href="<?= e($sub['url'] ?? $linha['url']) ?>">Ver tudo em <?= e($sub['nome'] ?? $linha['nome']) ?> <?= modaza_icone('arrow-right') ?></a>
      </div>
      <ul class="product-grid">
        <?php foreach ($relacionados as $r): ?><?= modaza_cartao($r) ?><?php endforeach ?>
      </ul>
    </div>
  </section>
<?php endif ?>
