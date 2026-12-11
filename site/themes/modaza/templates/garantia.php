<?php
/**
 * Garantia (/garantia/): condições e certificados de cada linha e como acionar.
 * Campos em fields/garantia.php; contatos de "Contatos, revendas e rodapé".
 * @var array $post  @var array $fields
 */
$contato = modaza_geral()['contato'] ?? ['email' => '', 'whatsapp' => ''];
$whatsapp = modaza_whatsapp($contato['whatsapp']);
$linhas = array_values(array_filter($fields['linhas'], fn($l) => $l['linha'] !== ''));
$acionar = $fields['como_acionar'];
$passos = array_values(array_filter($acionar['passos'], fn($p) => trim($p['texto']) !== ''));
?>
<section class="page-head">
  <div class="container page-head__inner">
    <?= modaza_trilha([['Início', url('/')], [$post['title'], post_url($post)]]) ?>
    <h1><?= e($post['title']) ?></h1>
    <?php if ($fields['lead'] !== ''): ?><p class="lead"><?= nl2br(e($fields['lead'])) ?></p><?php endif ?>
  </div>
</section>

<section class="section section--tight">
  <div class="container warranty">
    <?php foreach ($linhas as $g): ?>
      <?php $certificados = array_values(array_filter($g['certificados'], fn($c) => $c['titulo'] !== '' && $c['arquivo'] !== '')); ?>
      <article class="warranty__item">
        <h2><?= e($g['linha']) ?></h2>
        <?php if ($g['produtos'] !== ''): ?><p class="warranty__products"><?= e($g['produtos']) ?></p><?php endif ?>
        <?php if ($g['texto'] !== ''): ?><p><?= nl2br(e($g['texto'])) ?></p><?php endif ?>
        <?php if ($certificados): ?>
          <ul class="certificates" aria-label="Certificados de garantia: <?= e($g['linha']) ?>">
            <?php foreach ($certificados as $c): ?>
              <li>
                <a href="<?= e($c['arquivo']) ?>" target="_blank" rel="noopener">
                  <?= modaza_icone('file-text') ?>
                  <span><?= e($c['titulo']) ?></span>
                  <span class="certificates__type">PDF</span>
                </a>
              </li>
            <?php endforeach ?>
          </ul>
        <?php endif ?>
      </article>
    <?php endforeach ?>
  </div>
</section>

<?php if ($acionar['titulo'] !== '' || $passos): ?>
  <section class="section section--white">
    <div class="container claim">
      <div class="section-head__text">
        <?php if ($acionar['chamada'] !== ''): ?><span class="eyebrow"><?= e($acionar['chamada']) ?></span><?php endif ?>
        <?php if ($acionar['titulo'] !== ''): ?><h2><?= e($acionar['titulo']) ?></h2><?php endif ?>
      </div>
      <?php if ($passos): ?>
        <ol class="claim__steps">
          <?php foreach ($passos as $p): ?><li><?= nl2br(e($p['texto'])) ?></li><?php endforeach ?>
        </ol>
      <?php endif ?>
      <div class="claim__actions">
        <?php if ($whatsapp): ?><a class="btn" href="<?= e($whatsapp) ?>"><?= modaza_icone('whatsapp') ?> <?= e($contato['whatsapp']) ?></a><?php endif ?>
        <?php if ($contato['email'] !== ''): ?><a class="btn btn--ghost" href="mailto:<?= e($contato['email']) ?>"><?= modaza_icone('mail') ?> <?= e($contato['email']) ?></a><?php endif ?>
        <a class="btn btn--ghost" href="<?= e(modaza_url_pagina('atendimento', '/atendimento-ao-cliente/')) ?>#formulario">Enviar mensagem</a>
      </div>
    </div>
  </section>
<?php endif ?>
