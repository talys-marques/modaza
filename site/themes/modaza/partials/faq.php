<?php /** Perguntas frequentes abertas e fechadas. $perguntas vem de modaza_faq(). */ ?>
<div class="faq">
  <?php foreach ($perguntas as $f): ?>
    <details class="faq__item">
      <summary>
        <?= e($f['pergunta']) ?>
        <span class="faq__icon"><?= modaza_icone('chevron-down') ?></span>
      </summary>
      <p><?= nl2br(e($f['resposta'])) ?></p>
    </details>
  <?php endforeach ?>
</div>
