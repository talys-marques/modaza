<?php
/**
 * Atendimento ao cliente (/atendimento-ao-cliente/): canais, formulário, chamada para a garantia
 * e perguntas frequentes. Contatos e perguntas vêm de "Contatos, revendas e rodapé"
 * (modaza_geral()); os campos do formulário, de $fields['formulario'] (partials/formulario.php).
 * @var array $post  @var array $fields
 */
$geral = modaza_geral();
$contato = $geral['contato'] ?? ['email' => '', 'whatsapp' => ''];
$whatsapp = modaza_whatsapp($contato['whatsapp']);
$garantia = modaza_pagina('garantia');
$urlGarantia = modaza_url_pagina('garantia', '/garantia/');
$perguntas = modaza_faq();
// Perguntas que não estão na página inicial (lá elas já viram FAQPage no Google)
$naoNaHome = array_values(array_filter($perguntas, fn($p) => $p['home'] !== 'sim'));
if ($naoNaHome) {
    Seo::faq(array_map(fn($p) => ['question' => $p['pergunta'], 'answer' => '<p>' . nl2br(e($p['resposta'])) . '</p>'], $naoNaHome));
}
$form = $fields['formulario'];
$sec = $fields['garantia'];
$faq = $fields['faq'];
?>
<section class="page-head">
  <div class="container page-head__inner">
    <?= modaza_trilha([['Início', url('/')], [$post['title'], post_url($post)]]) ?>
    <h1><?= e($post['title']) ?></h1>
    <?php if ($fields['lead'] !== ''): ?><p class="lead"><?= nl2br(e($fields['lead'])) ?></p><?php endif ?>
  </div>
</section>

<section class="section section--tight">
  <div class="container support">
    <div class="channels">
      <?php if ($whatsapp): ?>
        <a class="channel" href="<?= e($whatsapp) ?>" data-pilar="proteger">
          <span class="channel__icon"><?= modaza_icone('whatsapp') ?></span>
          <span><strong>WhatsApp</strong> <?= e($contato['whatsapp']) ?></span>
          <?= modaza_icone('arrow-up-right', 'channel__go') ?>
        </a>
      <?php endif ?>
      <?php if ($contato['email'] !== ''): ?>
        <a class="channel" href="mailto:<?= e($contato['email']) ?>" data-pilar="decorar">
          <span class="channel__icon"><?= modaza_icone('mail') ?></span>
          <span><strong>E-mail</strong> <?= e($contato['email']) ?></span>
          <?= modaza_icone('arrow-up-right', 'channel__go') ?>
        </a>
      <?php endif ?>
      <a class="channel" href="<?= e($urlGarantia) ?>" data-pilar="construir">
        <span class="channel__icon"><?= modaza_icone('shield') ?></span>
        <span><strong><?= e($garantia['title'] ?? 'Garantia') ?></strong> Prazos e certificados</span>
        <?= modaza_icone('arrow-right', 'channel__go') ?>
      </a>
    </div>

    <div class="form-card" id="formulario">
      <?php if ($form['chamada'] !== ''): ?><span class="eyebrow"><?= e($form['chamada']) ?></span><?php endif ?>
      <?php if ($form['titulo'] !== ''): ?><h2><?= e($form['titulo']) ?></h2><?php endif ?>
      <?php if ($form['texto'] !== ''): ?><p class="muted"><?= nl2br(e($form['texto'])) ?></p><?php endif ?>
      <?= render_file(Themes::file('partials/formulario'), ['form' => $form, 'geral' => $geral]) ?>
    </div>
  </div>
</section>

<?php // A garantia mudou para /garantia/; a âncora continua para os links antigos ?>
<section class="section section--white section--tight" id="garantia">
  <div class="container warranty-link">
    <div class="section-head__text">
      <?php if ($sec['chamada'] !== ''): ?><span class="eyebrow"><?= e($sec['chamada']) ?></span><?php endif ?>
      <?php if ($sec['titulo'] !== ''): ?><h2><?= e($sec['titulo']) ?></h2><?php endif ?>
      <?php if ($sec['texto'] !== ''): ?><p><?= nl2br(e($sec['texto'])) ?></p><?php endif ?>
    </div>
    <a class="btn" href="<?= e($urlGarantia) ?>"><?= modaza_icone('shield') ?> Ver a página de <?= e(mb_strtolower($garantia['title'] ?? 'Garantia', 'UTF-8')) ?></a>
  </div>
</section>

<?php if ($perguntas): ?>
  <section class="section" id="faq">
    <div class="container faq-wrap">
      <div class="section-head__text">
        <?php if ($faq['chamada'] !== ''): ?><span class="eyebrow"><?= e($faq['chamada']) ?></span><?php endif ?>
        <?php if ($faq['titulo'] !== ''): ?><h2><?= e($faq['titulo']) ?></h2><?php endif ?>
        <?php if ($faq['texto'] !== ''): ?><p class="lead"><?= nl2br(e($faq['texto'])) ?></p><?php endif ?>
      </div>
      <?= render_file(Themes::file('partials/faq'), ['perguntas' => $perguntas]) ?>
    </div>
  </section>
<?php endif ?>
