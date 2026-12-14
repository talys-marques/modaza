<?php
/**
 * Página inicial. Textos e fotos em fields/inicio.php; as linhas vêm das páginas de cada linha,
 * os lançamentos do Catálogo, os mais vistos da extensão mais-vistos, os posts do blog, os catálogos da página Catálogos, as revendas e as perguntas de
 * "Contatos, revendas e rodapé".
 * @var array $post  @var array $fields
 */
$f = $fields;
$geral = modaza_geral();
$contato = $geral['contato'] ?? ['email' => '', 'whatsapp' => ''];
$whatsapp = modaza_whatsapp($contato['whatsapp']);
$linhas = modaza_linhas();
$urlProdutos = modaza_url_pagina('produtos', '/produtos/');
$urlAtendimento = modaza_url_pagina('atendimento', '/atendimento-ao-cliente/');
$urlCatalogos = modaza_url_pagina('catalogos', '/catalogos/');
$fotos = array_values(array_filter($f['hero']['fotos'], fn($i) => $i['imagem'] !== ''));
$principal = array_shift($fotos);
$faixa = $f['faixa'];
$fundo = preg_match('/^#[0-9a-f]{3,8}$/i', trim($faixa['fundo'])) ? trim($faixa['fundo']) : 'transparent';

// Lançamentos (marcados no Catálogo) substituem os destaques assim que houver algum
$lancamentos = array_slice(array_values(array_filter(modaza_produtos(), fn($p) => $p['lancamento'])), 0, 8);
if ($lancamentos) {
    $vitrine = ['chamada' => $f['lancamentos']['chamada'], 'titulo' => $f['lancamentos']['titulo'], 'produtos' => $lancamentos];
} else {
    $porSku = modaza_por_sku();
    $destaques = array_values(array_filter(array_map(fn($sku) => $porSku[$sku] ?? null, modaza_lista($f['destaques']['skus']))));
    $vitrine = ['chamada' => $f['destaques']['chamada'], 'titulo' => $f['destaques']['titulo'], 'produtos' => $destaques];
}

// Mais vistos (extensions/mais-vistos/): só linhas completas de 4 (7 visitados = 4; menos de 4 = nada)
$mv = $f['mais_vistos'];
$maisVistos = $mv['exibir'] === 'sim' ? modaza_mais_vistos((int) $mv['dias'], $mv['quantidade'] === '4' ? 4 : 8) : [];
$maisVistos = array_slice($maisVistos, 0, intdiv(count($maisVistos), 4) * 4);
// Blog: só com pelo menos 3 posts publicados (um post de teste sozinho não aparece no início)
$posts = modaza_posts_recentes(3);
if (count($posts) < 3) {
    $posts = [];
}
$blog = Posts::blogPage();

$catalogos = array_values(array_filter(modaza_pagina('catalogos')['fields']['itens'] ?? [], fn($c) => $c['titulo'] !== ''));
$revendas = array_values(array_filter($geral['revendas'] ?? [], fn($r) => $r['nome'] !== ''));
$perguntas = modaza_faq(true);
Seo::faq(array_map(fn($p) => ['question' => $p['pergunta'], 'answer' => '<p>' . nl2br(e($p['resposta'])) . '</p>'], $perguntas));

// Texto pequeno, título e parágrafo de uma seção (modaza_campo_secao())
$cabeca = function (array $s, string $titulo = 'h2'): string {
    $html = $s['chamada'] !== '' ? '<span class="eyebrow">' . e($s['chamada']) . '</span>' : '';
    $html .= $s['titulo'] !== '' ? "<$titulo>" . e($s['titulo']) . "</$titulo>" : '';
    return $html . (($s['texto'] ?? '') !== '' ? '<p>' . nl2br(e($s['texto'])) . '</p>' : '');
};
?>
<section class="hero" id="home">
  <div class="container hero__grid">
    <div class="hero__text">
      <?php if ($f['hero']['chamada'] !== ''): ?><span class="eyebrow"><?= e($f['hero']['chamada']) ?></span><?php endif ?>
      <h1><?= e($f['hero']['titulo'] !== '' ? $f['hero']['titulo'] : $post['title']) ?></h1>
      <?php if ($f['hero']['texto'] !== ''): ?><p class="lead"><?= nl2br(e($f['hero']['texto'])) ?></p><?php endif ?>
      <div class="hero__cta">
        <?php if ($f['hero']['botao']['text'] !== '' && $f['hero']['botao']['link'] !== ''): ?>
          <a class="btn" href="<?= e($f['hero']['botao']['link']) ?>"><?= e($f['hero']['botao']['text']) ?> <?= modaza_icone('arrow-right') ?></a>
        <?php endif ?>
        <?php if ($f['hero']['botao2']['text'] !== '' && $f['hero']['botao2']['link'] !== ''): ?>
          <a class="btn btn--ghost" href="<?= e($f['hero']['botao2']['link']) ?>"><?= e($f['hero']['botao2']['text']) ?></a>
        <?php endif ?>
      </div>
    </div>
    <?php if ($principal): ?>
      <div class="hero__media">
        <figure class="hero__main">
          <?= image_tag($principal['imagem'], '(max-width: 56rem) 60vw, 30vw', ['alt' => $principal['alt'], 'fetchpriority' => 'high']) ?>
        </figure>
        <?php foreach (array_slice($fotos, 0, 2) as $foto): ?>
          <figure class="hero__side">
            <?= image_tag($foto['imagem'], '(max-width: 56rem) 40vw, 20vw', ['alt' => $foto['alt'], 'loading' => 'lazy']) ?>
          </figure>
        <?php endforeach ?>
      </div>
    <?php endif ?>
  </div>
</section>

<?php if ($faixa['imagem'] !== ''): ?>
  <section class="banner" style="--banner-bg: <?= e($fundo) ?>">
    <?= image_tag($faixa['imagem'], '(max-width: 80rem) 100vw, 80rem', ['alt' => $faixa['alt'], 'loading' => 'lazy', 'decoding' => 'async']) ?>
  </section>
<?php endif ?>

<section class="section" id="produtos">
  <div class="container">
    <div class="section-head">
      <div class="section-head__text"><?= $cabeca($f['linhas']) ?></div>
      <a class="link-arrow" href="<?= e($urlProdutos) ?>">Ver todos os produtos <?= modaza_icone('arrow-right') ?></a>
    </div>
    <div class="pillars">
      <?php foreach ($linhas as $l): ?>
        <article class="pillar" data-pilar="<?= e($l['slug']) ?>">
          <a href="<?= e($l['url']) ?>" class="pillar__media" tabindex="-1" aria-hidden="true">
            <?php if ($l['capa'] !== ''): ?><?= image_tag($l['capa'], '(max-width: 40rem) 100vw, 25vw', ['alt' => '', 'loading' => 'lazy']) ?><?php endif ?>
            <span class="pillar__badge"><?= modaza_forma($l['slug']) ?></span>
          </a>
          <div class="pillar__body">
            <h3><a href="<?= e($l['url']) ?>"><?= e($l['nome']) ?></a></h3>
            <p class="pillar__tagline"><strong><?= e($l['nome']) ?></strong> faz parte da sua vida</p>
            <?php if ($l['resumo'] !== ''): ?><p><?= e($l['resumo']) ?></p><?php endif ?>
            <ul class="chips">
              <?php foreach (array_slice($l['subcategorias'], 0, 5) as $s): ?>
                <li><a class="chip" href="<?= e($s['url']) ?>"><?= e($s['nome']) ?></a></li>
              <?php endforeach ?>
            </ul>
            <a class="link-arrow" href="<?= e($l['url']) ?>"><?= count($l['produtos']) ?> produtos em <?= e($l['nome']) ?> <?= modaza_icone('arrow-right') ?></a>
          </div>
        </article>
      <?php endforeach ?>
    </div>
  </div>
</section>

<?php if ($vitrine['produtos']): ?>
  <section class="section section--white">
    <div class="container">
      <div class="section-head">
        <div class="section-head__text">
          <?php if ($vitrine['chamada'] !== ''): ?><span class="eyebrow"><?= e($vitrine['chamada']) ?></span><?php endif ?>
          <h2><?= e($vitrine['titulo']) ?></h2>
        </div>
      </div>
      <ul class="product-grid highlights">
        <?php foreach ($vitrine['produtos'] as $p): ?><?= modaza_cartao($p, '(max-width: 56rem) 50vw, 25vw') ?><?php endforeach ?>
      </ul>
    </div>
  </section>
<?php endif ?>

<?php if ($maisVistos): ?>
  <section class="section">
    <div class="container">
      <div class="section-head">
        <div class="section-head__text">
          <?php if ($mv['chamada'] !== ''): ?><span class="eyebrow"><?= e($mv['chamada']) ?></span><?php endif ?>
          <h2><?= e($mv['titulo'] !== '' ? $mv['titulo'] : 'Mais vistos') ?></h2>
        </div>
        <a class="link-arrow" href="<?= e($urlProdutos) ?>">Ver todos os produtos <?= modaza_icone('arrow-right') ?></a>
      </div>
      <ul class="product-grid highlights">
        <?php foreach ($maisVistos as $p): ?><?= modaza_cartao($p, '(max-width: 56rem) 50vw, 25vw') ?><?php endforeach ?>
      </ul>
    </div>
  </section>
<?php endif ?>

<?php $q = $f['quem_somos']; ?>
<section class="section section--dark about" id="quemsomos">
  <div class="container about__grid">
    <div class="about__title">
      <?php if ($q['chamada'] !== ''): ?><span class="eyebrow"><?= e($q['chamada']) ?></span><?php endif ?>
      <?= modaza_marca('frase-conceito', 'about__frase') ?>
      <?php if ($q['titulo'] !== ''): ?><h2><?= e($q['titulo']) ?></h2><?php endif ?>
    </div>
    <div class="about__text">
      <?= $q['texto'] ?>
      <?php if ($q['fecho'] !== ''): ?><p class="about__fecho"><?= e($q['fecho']) ?></p><?php endif ?>
      <?php if ($q['assinatura'] !== ''): ?><p class="about__assinatura"><?= e($q['assinatura']) ?></p><?php endif ?>
    </div>
  </div>
</section>

<?php if ($catalogos): ?>
  <section class="section section--deep">
    <div class="container">
      <div class="section-head">
        <div class="section-head__text"><?= $cabeca($f['catalogos']) ?></div>
        <a class="link-arrow" href="<?= e($urlCatalogos) ?>">Ver todos os catálogos <?= modaza_icone('arrow-right') ?></a>
      </div>
      <ul class="catalog-strip">
        <?php foreach ($catalogos as $c): ?>
          <li>
            <a href="<?= e($urlCatalogos) ?>" class="catalog-strip__item">
              <span class="catalog-strip__capa"><?php if ($c['capa'] !== ''): ?><?= image_tag($c['capa'], '(max-width: 34rem) 50vw, (max-width: 64rem) 33vw, 16vw', ['alt' => '', 'loading' => 'lazy']) ?><?php endif ?></span>
              <span><?= e($c['titulo']) ?></span>
            </a>
          </li>
        <?php endforeach ?>
      </ul>
    </div>
  </section>
<?php endif ?>

<?php if ($posts): ?>
  <section class="section section--white" id="blog">
    <div class="container">
      <div class="section-head">
        <div class="section-head__text">
          <?php if ($f['blog']['chamada'] !== ''): ?><span class="eyebrow"><?= e($f['blog']['chamada']) ?></span><?php endif ?>
          <h2><?= e($f['blog']['titulo'] !== '' ? $f['blog']['titulo'] : ($blog['title'] ?? 'Blog')) ?></h2>
        </div>
        <?php if ($blog): ?><a class="link-arrow" href="<?= e(post_url($blog)) ?>">Ver todos os posts <?= modaza_icone('arrow-right') ?></a><?php endif ?>
      </div>
      <div class="post-grid">
        <?php foreach ($posts as $p): ?><?= modaza_cartao_post($p) ?><?php endforeach ?>
      </div>
    </div>
  </section>
<?php endif ?>

<section class="section" id="ondeencontrar">
  <div class="container">
    <div class="section-head">
      <div class="section-head__text"><?= $cabeca($f['onde_encontrar']) ?></div>
    </div>
    <ul class="stores">
      <?php foreach ($revendas as $r): ?>
        <li class="store">
          <div class="store__logo">
            <?php if ($r['logo'] !== ''): ?><img src="<?= e($r['logo']) ?>" alt="<?= e($r['nome']) ?>" loading="lazy"><?php endif ?>
          </div>
          <div class="store__body">
            <h3><?= e($r['nome']) ?></h3>
            <?php if ($r['tipo'] !== ''): ?><p class="muted"><?= e($r['tipo']) ?></p><?php endif ?>
          </div>
          <?php if ($r['link'] !== ''): ?>
            <a class="btn btn--ghost store__cta" href="<?= e($r['link']) ?>"><?= modaza_icone_link($r['link']) ?> <?= e($r['acao'] !== '' ? $r['acao'] : $r['nome']) ?></a>
          <?php endif ?>
        </li>
      <?php endforeach ?>
    </ul>
  </div>
</section>

<?php if ($perguntas): ?>
  <section class="section section--white" id="faq">
    <div class="container faq-grid">
      <div class="section-head__text">
        <?php if ($f['faq']['chamada'] !== ''): ?><span class="eyebrow"><?= e($f['faq']['chamada']) ?></span><?php endif ?>
        <?php if ($f['faq']['titulo'] !== ''): ?><h2><?= e($f['faq']['titulo']) ?></h2><?php endif ?>
        <?php if ($f['faq']['texto'] !== ''): ?><p class="lead"><?= nl2br(e($f['faq']['texto'])) ?></p><?php endif ?>
        <a class="link-arrow" href="<?= e($urlAtendimento) ?>">Ir para o atendimento <?= modaza_icone('arrow-right') ?></a>
      </div>
      <?= render_file(Themes::file('partials/faq'), ['perguntas' => $perguntas]) ?>
    </div>
  </section>
<?php endif ?>

<section class="section section--tight" id="contato">
  <div class="container">
    <div class="contact-band">
      <div><?= $cabeca($f['contato']) ?></div>
      <div class="contact-band__actions">
        <?php if ($whatsapp): ?><a class="btn" href="<?= e($whatsapp) ?>"><?= modaza_icone('whatsapp') ?> <?= e($contato['whatsapp']) ?></a><?php endif ?>
        <?php if ($contato['email'] !== ''): ?><a class="btn btn--ghost" href="mailto:<?= e($contato['email']) ?>"><?= modaza_icone('mail') ?> <?= e($contato['email']) ?></a><?php endif ?>
        <a class="btn btn--ghost" href="<?= e($urlAtendimento) ?>#formulario">Enviar mensagem</a>
      </div>
    </div>
  </div>
</section>
