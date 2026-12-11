<?php /** Trilha "Você está em" (modaza_trilha()). $itens: [[rótulo, endereço], ...]; o último é a página atual. */ ?>
<nav class="crumbs" aria-label="Você está em">
  <ol>
    <?php foreach ($itens as $i => [$rotulo, $endereco]): ?>
      <li>
        <?php if ($i < count($itens) - 1): ?>
          <a href="<?= e($endereco) ?>"><?= e($rotulo) ?></a><?= modaza_icone('chevron-right') ?>
        <?php else: ?>
          <span aria-current="page"><?= e($rotulo) ?></span>
        <?php endif ?>
      </li>
    <?php endforeach ?>
  </ol>
</nav>
