<?php
/**
 * Estrutura de todas as páginas públicas do tema Modaza (cabeçalho, SEO, rodapé).
 *
 * Variáveis: $content (HTML da página), $meta (SEO, campos no comentário de app/Seo.php),
 * $site (Configurações), $body_class.
 *
 * - O menu vem de Configurações → Menu (modaza_menu()). O item que leva à página "Todos os
 *   produtos" abre o mega menu com as linhas e subcategorias (modaza_linhas()); item com subitens
 *   abre uma lista simples. Contatos e rodapé vêm de Conteúdo do site → "Contatos, revendas e
 *   rodapé" (modaza_geral()).
 * - Não carrega o site.css do núcleo (as classes dele colidem com as do tema): o aviso de cookies
 *   e a barra do painel estão no fim de assets/style.css. Também não usa a cor e as fontes de
 *   Configurações: o visual segue o manual da marca.
 */
$user = Auth::user();
$geral = modaza_geral();
$linhas = modaza_linhas();
$contato = $geral['contato'] ?? ['email' => '', 'whatsapp' => ''];
$rodape = $geral['rodape'] ?? ['frase' => '', 'texto' => '', 'colunas' => []];
$caminho = modaza_caminho();
$urlProdutos = modaza_url_pagina('produtos', '/produtos/');
$menu = modaza_menu($urlProdutos);
// Nova aba marcada no menu (links externos já ganham target sozinhos em external_links())
$aba = fn(array $m) => $m['new_tab'] ? ' target="_blank" rel="noopener"' : '';
$emProdutos = str_starts_with($caminho, '/produtos') || str_starts_with($caminho, '/categoria-produto');
$whatsapp = modaza_whatsapp($contato['whatsapp']);
$colunas = array_values(array_filter($rodape['colunas'], fn($c) => trim($c['titulo']) !== ''));
?><!doctype html>
<html lang="<?= e($site['language']) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php // Título, descrição, robots, canonical, ícones do site, Open Graph e dados estruturados (já escapados em Seo::head). ?>
<?= Seo::head($meta) ?>
<meta name="theme-color" content="#f4f2ef">
<link rel="preload" href="<?= e(strtok(theme_asset('fonts/urbanist-latin-wght-normal.woff2'), '?')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(theme_asset('style.css')) ?>">
<script src="<?= e(theme_asset('script.js')) ?>" defer></script>
<?php slot('head', get_defined_vars()) ?>
<?php // Aviso de cookies e analytics/anúncios que só carregam com o consentimento (Painel → Scripts e cookies). ?>
<?= Consent::head() ?>
<?= $site['head_code'] ?>

</head>
<body class="<?= e(trim($body_class . ' ' . Themes::bodyClass(get_defined_vars()))) ?>">
<a class="skip-link" href="#conteudo">Pular para o conteúdo</a>
<?php slot('header-before', get_defined_vars()) ?>

<header class="header" data-header>
  <div class="container header__bar">
    <a href="<?= e(url('/')) ?>" class="header__logo" aria-label="<?= e($site['title']) ?> — página inicial">
      <?= modaza_marca('logo', 'header__logo-svg') ?>
    </a>

    <nav class="nav" aria-label="Principal">
      <ul class="nav__list">
        <?php foreach ($menu as $i => $m): ?>
          <?php if ($m['mega']): ?>
            <li class="nav__item nav__item--mega" data-drop>
              <a href="<?= e($m['url']) ?>" class="nav__link"<?= $aba($m) ?><?= $emProdutos ? ' aria-current="page"' : '' ?>><?= e($m['label']) ?></a>
              <button class="nav__toggle" type="button" aria-expanded="false" aria-controls="mega-produtos" data-drop-toggle>
                <?= modaza_icone('chevron-down') ?>
                <span class="sr-only">Abrir categorias de produtos</span>
              </button>
              <div class="mega" id="mega-produtos">
                <div class="container mega__inner" style="--cols: <?= count($linhas) + ($m['children'] ? 1 : 0) ?>">
                  <?php foreach ($linhas as $l): ?>
                    <div class="mega__col" data-pilar="<?= e($l['slug']) ?>">
                      <a href="<?= e($l['url']) ?>" class="mega__title">
                        <?= modaza_forma($l['slug'], 'mega__shape') ?>
                        <?= e($l['nome']) ?>
                        <span><?= count($l['produtos']) ?></span>
                      </a>
                      <ul>
                        <?php foreach ($l['subcategorias'] as $s): ?>
                          <li><a href="<?= e($s['url']) ?>"><?= e($s['nome']) ?></a></li>
                        <?php endforeach ?>
                      </ul>
                    </div>
                  <?php endforeach ?>
                  <?php if ($m['children']): ?>
                    <?php // Subitens do item Produtos em Configurações → Menu: uma coluna a mais ?>
                    <div class="mega__col">
                      <ul>
                        <?php foreach ($m['children'] as $c): ?>
                          <li><a href="<?= e($c['url']) ?>"<?= $aba($c) ?>><?= e($c['label']) ?></a></li>
                        <?php endforeach ?>
                      </ul>
                    </div>
                  <?php endif ?>
                  <a href="<?= e($m['url']) ?>" class="mega__all">Ver todos os produtos <?= modaza_icone('arrow-right') ?></a>
                </div>
              </div>
            </li>
          <?php elseif ($m['children']): ?>
            <li class="nav__item nav__item--sub" data-drop>
              <?php if ($m['url'] !== ''): ?>
                <a href="<?= e($m['url']) ?>" class="nav__link"<?= $aba($m) ?><?= $m['active'] ? ' aria-current="page"' : '' ?>><?= e($m['label']) ?></a>
                <button class="nav__toggle" type="button" aria-expanded="false" aria-controls="menu-sub-<?= $i ?>" data-drop-toggle>
                  <?= modaza_icone('chevron-down') ?>
                  <span class="sr-only">Abrir <?= e($m['label']) ?></span>
                </button>
              <?php else: ?>
                <?php // Item sem endereço: o próprio nome abre a lista ?>
                <button class="nav__link nav__link--titulo" type="button" aria-expanded="false" aria-controls="menu-sub-<?= $i ?>" data-drop-toggle<?= $m['active'] ? ' aria-current="page"' : '' ?>>
                  <?= e($m['label']) ?> <?= modaza_icone('chevron-down') ?>
                </button>
              <?php endif ?>
              <ul class="nav__drop" id="menu-sub-<?= $i ?>">
                <?php foreach ($m['children'] as $c): ?>
                  <li><a href="<?= e($c['url']) ?>"<?= $aba($c) ?><?= $c['current'] ? ' aria-current="page"' : '' ?>><?= e($c['label']) ?></a></li>
                <?php endforeach ?>
              </ul>
            </li>
          <?php else: ?>
            <li class="nav__item">
              <a href="<?= e($m['url']) ?>" class="nav__link"<?= $aba($m) ?><?= $m['current'] ? ' aria-current="page"' : '' ?>><?= e($m['label']) ?></a>
            </li>
          <?php endif ?>
        <?php endforeach ?>
      </ul>
    </nav>

    <div class="header__actions">
      <button class="icon-btn" type="button" aria-expanded="false" aria-controls="busca-global" data-search-toggle>
        <?= modaza_icone('search') ?>
        <span class="sr-only">Buscar produtos</span>
      </button>
      <button class="icon-btn header__menu" type="button" aria-expanded="false" aria-controls="menu-mobile" data-menu-toggle>
        <?= modaza_icone('menu', 'icon-open') ?>
        <?= modaza_icone('x', 'icon-close') ?>
        <span class="sr-only">Menu</span>
      </button>
      <?php slot('header-actions', get_defined_vars()) ?>
    </div>
  </div>

  <div class="search-bar" id="busca-global" hidden data-search>
    <form class="container search-bar__form" action="<?= e($urlProdutos) ?>" method="get" role="search">
      <?= modaza_icone('search') ?>
      <label for="busca-global-input" class="sr-only">Buscar produtos</label>
      <input id="busca-global-input" name="busca" type="search" placeholder="Buscar por nome, linha ou código (SKU)" autocomplete="off">
      <button class="btn" type="submit">Buscar</button>
    </form>
  </div>

  <div class="mobile-menu" id="menu-mobile" hidden data-menu>
    <nav class="container" aria-label="Menu móvel">
      <?php foreach ($menu as $m): ?>
        <?php if ($m['mega']): ?>
          <a href="<?= e($m['url']) ?>" class="mobile-menu__main"<?= $aba($m) ?>>Todos os produtos</a>
          <?php foreach ($linhas as $l): ?>
            <details class="mobile-menu__group">
              <summary>
                <span class="mobile-menu__pilar"><?= modaza_forma($l['slug'], 'mobile-menu__shape') ?><?= e($l['nome']) ?></span>
                <?= modaza_icone('chevron-down') ?>
              </summary>
              <ul>
                <li><a href="<?= e($l['url']) ?>">Tudo em <?= e($l['nome']) ?></a></li>
                <?php foreach ($l['subcategorias'] as $s): ?>
                  <li><a href="<?= e($s['url']) ?>"><?= e($s['nome']) ?></a></li>
                <?php endforeach ?>
              </ul>
            </details>
          <?php endforeach ?>
          <?php foreach ($m['children'] as $c): ?>
            <a href="<?= e($c['url']) ?>" class="mobile-menu__main"<?= $aba($c) ?>><?= e($c['label']) ?></a>
          <?php endforeach ?>
        <?php elseif ($m['children']): ?>
          <details class="mobile-menu__group">
            <summary><span><?= e($m['label']) ?></span><?= modaza_icone('chevron-down') ?></summary>
            <ul>
              <?php if ($m['url'] !== ''): ?><li><a href="<?= e($m['url']) ?>"<?= $aba($m) ?>><?= e($m['label']) ?></a></li><?php endif ?>
              <?php foreach ($m['children'] as $c): ?>
                <li><a href="<?= e($c['url']) ?>"<?= $aba($c) ?>><?= e($c['label']) ?></a></li>
              <?php endforeach ?>
            </ul>
          </details>
        <?php else: ?>
          <a href="<?= e($m['url']) ?>" class="mobile-menu__main"<?= $aba($m) ?>><?= e($m['label']) ?></a>
        <?php endif ?>
      <?php endforeach ?>
    </nav>
  </div>
</header>
<?php slot('header-after', get_defined_vars()) ?>

<main id="conteudo">
<?= $content ?>
</main>

<?php slot('footer-before', get_defined_vars()) ?>
<footer class="footer">
  <div class="footer__band" aria-hidden="true">
    <?php foreach (array_keys(MODAZA_PILARES) as $p): ?><span data-pilar="<?= e($p) ?>"></span><?php endforeach ?>
  </div>
  <div class="container footer__grid" style="--cols: <?= max(1, count($colunas)) ?>">
    <div class="footer__brand">
      <div class="footer__logo">
        <?= modaza_marca('logo', 'footer__logo-svg', $site['title']) ?>
        <?php if ($rodape['frase'] !== ''): ?><span><?= e($rodape['frase']) ?></span><?php endif ?>
      </div>
      <?php if ($rodape['texto'] !== ''): ?><p><?= nl2br(e($rodape['texto'])) ?></p><?php endif ?>
      <div class="footer__contact">
        <?php if ($whatsapp): ?><a href="<?= e($whatsapp) ?>"><?= modaza_icone('whatsapp') ?> <?= e($contato['whatsapp']) ?></a><?php endif ?>
        <?php if ($contato['email'] !== ''): ?><a href="mailto:<?= e($contato['email']) ?>"><?= modaza_icone('mail') ?> <?= e($contato['email']) ?></a><?php endif ?>
      </div>
      <?php // Painel → Configurações → Redes sociais. ?>
      <?php if ($social = Social::links()): ?>
        <nav class="footer__social" aria-label="Redes sociais">
          <?php foreach ($social as $link): ?>
            <?php // O ícone é SVG da lista fixa de Social::networks(), por isso vai sem e(). ?>
            <a href="<?= e($link['url']) ?>" title="<?= e($link['label']) ?>" aria-label="<?= e($link['label']) ?>" rel="me noopener"<?= $link['external'] ? ' target="_blank"' : '' ?>><?= $link['icon'] ?></a>
          <?php endforeach ?>
        </nav>
      <?php endif ?>
    </div>

    <?php foreach ($colunas as $c): ?>
      <nav class="footer__col" aria-label="<?= e($c['titulo']) ?>">
        <h2><?= e($c['titulo']) ?></h2>
        <ul>
          <?php if ($c['linhas'] === 'sim'): ?>
            <?php foreach ($linhas as $l): ?><li><a href="<?= e($l['url']) ?>"><?= e($l['nome']) ?></a></li><?php endforeach ?>
          <?php endif ?>
          <?php foreach ($c['links'] as $link): ?>
            <?php if ($link['texto'] !== '' && $link['link'] !== ''): ?><li><a href="<?= e($link['link']) ?>"><?= e($link['texto']) ?></a></li><?php endif ?>
          <?php endforeach ?>
        </ul>
      </nav>
    <?php endforeach ?>
  </div>

  <div class="container footer__legal">
    <?php if ($contato['empresa'] !== ''): ?><p><?= e($contato['empresa']) ?></p><?php endif ?>
    <?php if ($contato['endereco'] !== ''): ?><p><?= e($contato['endereco']) ?></p><?php endif ?>
    <p>© <?= date('Y') ?> <?= e($site['title']) ?>. Todos os direitos reservados.
      <?php // Reabre as preferências de cookies (consent.js mostra o link quando está pronto). ?>
      <?php if (Consent::active()): ?><a class="consent-link" href="#cookies" data-consent-open hidden>Preferências de cookies</a><?php endif ?>
    </p>
  </div>
</footer>

<?php if ($user): ?>
  <div class="admin-bar">
    <?php // Painel → Temas → Pré-visualizar: só quem está pré-visualizando vê este tema. ?>
    <?php if ($previewing = Themes::previewing()): ?>
      <span class="admin-bar-note">Prévia: <?= e($previewing['name']) ?></span>
      <a href="<?= e(url('/admin/themes/preview')) ?>">Sair da prévia</a>
    <?php endif ?>
    <a href="<?= e(url('/admin')) ?>">Painel</a>
    <?php if (isset($post['id']) && Auth::canEdit($post)): ?>
      <?php // Produto: tela do Catálogo; outras páginas com modelo: Conteúdo do site. ?>
      <?php $editar = ($template ?? '') === 'produto' && class_exists('CatalogoPainel') ? '/admin/catalogo/' : (isset($template) ? '/admin/content/' : '/admin/posts/'); ?>
      <a href="<?= e(url($editar . $post['id'])) ?>">Editar</a>
    <?php endif ?>
    <?php if (!empty($edit_url)): ?><a href="<?= e($edit_url) ?>">Editar SEO</a><?php endif ?>
  </div>
<?php endif ?>
<?php slot('body-end', get_defined_vars()) ?>
<?= $site['body_code'] ?>

</body>
</html>
