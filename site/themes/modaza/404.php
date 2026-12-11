<?php /** Página não encontrada: busca nos produtos e atalhos para as linhas. */ ?>
<section class="section">
  <div class="container notfound">
    <span class="eyebrow">Erro 404</span>
    <h1>Esta página não existe mais.</h1>
    <p class="lead">O endereço pode ter mudado com o novo site. Busque o produto pelo nome ou pelo código (SKU).</p>
    <form class="notfound__search" action="<?= e(modaza_url_pagina('produtos', '/produtos/')) ?>" method="get" role="search">
      <label for="busca-404" class="sr-only">Buscar produtos</label>
      <input class="input" id="busca-404" name="busca" type="search" placeholder="Ex.: porcelanato, torneira, 100026274">
      <button class="btn" type="submit"><?= modaza_icone('search') ?> Buscar</button>
    </form>
    <ul class="chips">
      <?php foreach (modaza_linhas() as $l): ?>
        <li><a class="chip" href="<?= e($l['url']) ?>"><?= e($l['nome']) ?></a></li>
      <?php endforeach ?>
      <?php foreach (['catalogos' => '/catalogos/', 'atendimento' => '/atendimento-ao-cliente/'] as $modelo => $reserva): ?>
        <?php if ($p = modaza_pagina($modelo)): ?><li><a class="chip" href="<?= e(post_url($p)) ?>"><?= e($p['title']) ?></a></li><?php endif ?>
      <?php endforeach ?>
    </ul>
  </div>
</section>
