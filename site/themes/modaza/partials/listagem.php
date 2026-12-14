<?php
/**
 * Lista de produtos com a busca, como o CatalogBrowser do site em Astro (modaza_listagem()).
 * Usada em Todos os produtos, nas linhas e nas subcategorias. As categorias são páginas de verdade
 * (boas para o Google e funcionam sem JS); a busca filtra a página atual (assets/script.js).
 *
 * $titulo, $lead, $produtos, $trilha ([[rótulo, endereço], ...]), $pilar (linha de modaza_linhas()
 * ou null), $sub (subcategoria da linha ou null), $legado (true = trata os filtros do WordPress antigo).
 */
$linhas = modaza_linhas();
$todos = modaza_produtos();
$urlProdutos = modaza_url_pagina('produtos', '/produtos/');
$slugPilar = $pilar['slug'] ?? '';
$slugSub = $sub['slug'] ?? '';
$escopo = $pilar ? ($sub ? 'em ' . $sub['nome'] : 'em ' . $pilar['nome']) : 'no catálogo';
$total = count($produtos);
// Topo da linha (fields/pilar.php → Topo da página): imagem de fundo e imagem da direita enviadas pelo painel
$topo = $pilar['topo'] ?? ['fundo' => '', 'encaixe' => 'repetir', 'selo' => '', 'selo_alt' => ''];
$foto = $topo['fundo'] !== '' && $topo['encaixe'] === 'cobrir';
$estampa = $topo['fundo'] !== '' && !$foto ? " style=\"--estampa: url('" . e(addcslashes($topo['fundo'], "'\\")) . "')\"" : '';
?>
<section class="listing-head<?= $foto ? ' listing-head--foto' : '' ?>"<?= $pilar ? ' data-pilar="' . e($slugPilar) . '"' : '' ?><?= $estampa ?>>
  <?php if ($foto): ?>
    <?= image_tag($topo['fundo'], '100vw', ['alt' => '', 'class' => 'listing-head__bg', 'fetchpriority' => 'high']) ?>
  <?php endif ?>
  <div class="container listing-head__inner">
    <?php if ($pilar && $topo['selo'] !== ''): ?>
      <div class="listing-head__frase listing-head__frase--imagem">
        <?= image_tag($topo['selo'], '20rem', ['alt' => $topo['selo_alt']]) ?>
      </div>
    <?php elseif ($pilar): ?>
      <div class="listing-head__frase"><?= modaza_marca('frase-' . $slugPilar, '', $pilar['nome'] . ' faz parte da sua vida') ?></div>
    <?php endif ?>
    <?= modaza_trilha($trilha) ?>
    <h1><?= e($titulo) ?></h1>
    <?php if ($lead !== ''): ?><p class="lead"><?= nl2br(e($lead)) ?></p><?php endif ?>

    <ul class="chips listing-head__chips" aria-label="Categorias">
      <li>
        <a class="chip" href="<?= e($urlProdutos) ?>"<?= !$pilar ? ' aria-current="page"' : '' ?>>Todos <span class="chip__count"><?= count($todos) ?></span></a>
      </li>
      <?php foreach ($linhas as $l): ?>
        <li>
          <a class="chip" href="<?= e($l['url']) ?>"<?= $l['slug'] === $slugPilar && !$sub ? ' aria-current="page"' : '' ?>>
            <?= modaza_forma($l['slug'], 'chip__shape') ?><?= e($l['nome']) ?> <span class="chip__count"><?= count($l['produtos']) ?></span>
          </a>
        </li>
      <?php endforeach ?>
    </ul>
  </div>
</section>

<div class="container listing"<?= $pilar ? ' data-pilar="' . e($slugPilar) . '"' : '' ?> data-listing data-todos="<?= e($urlProdutos) ?>" data-base="<?= e(url('/')) ?>"<?= $legado ? ' data-legacy' : '' ?>>
  <aside class="listing__aside" aria-label="Subcategorias">
    <?php foreach ($pilar ? [$pilar] : $linhas as $l): ?>
      <div class="tree" data-pilar="<?= e($l['slug']) ?>">
        <a href="<?= e($l['url']) ?>" class="tree__title"<?= $l['slug'] === $slugPilar && !$sub ? ' aria-current="page"' : '' ?>>
          <?= modaza_forma($l['slug'], 'tree__shape') ?><?= e($l['nome']) ?>
        </a>
        <ul>
          <?php foreach ($l['subcategorias'] as $s): ?>
            <li>
              <a href="<?= e($s['url']) ?>"<?= $l['slug'] === $slugPilar && $s['slug'] === $slugSub ? ' aria-current="page"' : '' ?>>
                <?= e($s['nome']) ?> <span><?= count($s['produtos']) ?></span>
              </a>
            </li>
          <?php endforeach ?>
        </ul>
      </div>
    <?php endforeach ?>
  </aside>

  <div class="listing__main">
    <?php if ($pilar): ?>
      <ul class="chips listing__subchips" aria-label="Subcategorias de <?= e($pilar['nome']) ?>">
        <?php foreach ($pilar['subcategorias'] as $s): ?>
          <li><a class="chip" href="<?= e($s['url']) ?>"<?= $s['slug'] === $slugSub ? ' aria-current="page"' : '' ?>><?= e($s['nome']) ?></a></li>
        <?php endforeach ?>
      </ul>
    <?php endif ?>

    <div class="toolbar">
      <div class="toolbar__search">
        <?= modaza_icone('search') ?>
        <label for="filtro-busca" class="sr-only">Buscar <?= e($escopo) ?></label>
        <input id="filtro-busca" type="search" placeholder="Buscar <?= e($escopo) ?>" autocomplete="off" data-search>
      </div>
      <p class="toolbar__count" aria-live="polite" data-count><?= $total ?> <?= $total === 1 ? 'produto' : 'produtos' ?></p>
    </div>

    <ul class="product-grid" data-grid>
      <?php foreach ($produtos as $i => $p): ?>
        <?= render_file(Themes::file('partials/card-produto'), ['produto' => $p, 'sizes' => '(max-width: 34rem) 50vw, (max-width: 60rem) 33vw, 16rem', 'eager' => $i < 4]) ?>
      <?php endforeach ?>
    </ul>

    <div class="empty" hidden data-empty>
      <p><strong>Nenhum produto encontrado.</strong></p>
      <p class="muted">Tente outra palavra, o código (SKU) do produto ou busque em todo o catálogo.</p>
      <div class="empty__actions">
        <button class="btn btn--ghost" type="button" data-clear>Limpar busca</button>
        <?php if ($pilar): ?><a class="btn btn--ghost" href="<?= e($urlProdutos) ?>" data-all>Buscar em todos os produtos</a><?php endif ?>
      </div>
    </div>
  </div>
</div>
