<?php
/**
 * Pesquisa de satisfação (/satisfacao/), aberta pelo link dos e-mails da Emarsys. O mesmo
 * endereço do site antigo, porque os e-mails já enviados apontam para cá. Fora do Google
 * (marque "Não mostrar no Google" no SEO da página). Formulário em partials/nps.php.
 * @var array $post  @var array $fields
 */
?>
<link rel="stylesheet" href="<?= e(theme_asset('nps.css')) ?>">
<section class="section section--tight">
  <div class="container nps-wrap">
    <h1 class="sr-only"><?= e($post['title']) ?></h1>
    <?php if ($fields['lead'] !== ''): ?><p class="lead"><?= nl2br(e($fields['lead'])) ?></p><?php endif ?>
    <?= render_file(Themes::file('partials/nps')) ?>
  </div>
</section>
<script src="<?= e(theme_asset('nps.js')) ?>" defer></script>
