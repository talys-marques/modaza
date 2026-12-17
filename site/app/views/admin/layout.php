<?php
/**
 * Layout do painel.
 * @var string $content  @var string $title  @var array|null $user  @var string|null $active
 */
$active = $active ?? '';
$isAdmin = ($user['role'] ?? '') === 'admin';
$nav = [
    'Conteúdo' => [
        ['posts', '/admin/posts', 'Posts', true],
        ['pages', '/admin/posts?type=page', 'Páginas', true],
        // Páginas com campos fixos para o time de negócio: só aparece se o tema tiver modelos (fields/).
        ['content', '/admin/content', 'Conteúdo do site', (bool) SiteContent::templates()],
        ['media', '/admin/media', 'Mídia', true],
        // O autor só tem a parte de conteúdo do SEO (o resto é técnico).
        ['seo', '/admin/seo/terms', 'Categorias e tags', !$isAdmin],
    ],
    'Administração' => [
        ['users', '/admin/users', 'Usuários', $isAdmin],
        ['settings', '/admin/settings', 'Configurações', $isAdmin],
        ['themes', '/admin/themes', 'Temas', $isAdmin],
        ['seo', '/admin/seo', 'SEO', $isAdmin],
        ['privacy', '/admin/privacy', 'Scripts e cookies', $isAdmin],
        ['redirects', '/admin/redirects', 'Redirecionamentos', $isAdmin],
    ],
    'Ferramentas' => [],
];
$sections = []; // seções novas das extensões, que entram no topo do menu
foreach (Extensions::menu() as $item) {
    // 'group' escolhe a seção do menu (padrão: Ferramentas); 'badge' é um número ao lado do nome
    $group = $item['group'] ?? 'Ferramentas';
    $visible = $item['role'] === 'author' || $isAdmin;
    $badge = $visible && isset($item['badge']) && is_callable($item['badge']) ? (int) $item['badge']() : 0;
    if (isset($nav[$group])) {
        $nav[$group][] = [$item['key'], $item['url'], $item['label'], $visible, $badge];
    } else {
        $sections[$group][] = [$item['key'], $item['url'], $item['label'], $visible, $badge];
    }
}
$nav = $sections + $nav;
$nav['Ferramentas'][] = ['tools', '/admin/tools', 'Backup e ferramentas', $isAdmin];
$name = (string) ($user['name'] ?? '');
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<meta name="base-path" content="<?= e(url('/')) ?>">
<title><?= e($title ?? 'Painel') ?> · <?= e(setting('title')) ?></title>
<link rel="icon" href="<?= e(favicon_url()) ?>">
<link rel="stylesheet" href="<?= e(asset('admin.css')) ?>">
</head>
<body>
<div class="shell">
  <aside class="sidebar">
    <a class="brand" href="<?= e(url('/admin')) ?>"><span class="brand-sub">Painel</span><span class="brand-name"><?= e(setting('title')) ?></span></a>
    <nav class="nav" aria-label="Painel">
      <?php foreach ($nav as $group => $items): ?>
        <?php $items = array_filter($items, fn($i) => $i[3]); ?>
        <?php if ($items): ?>
          <div class="nav-group">
            <span class="nav-label"><?= e($group) ?></span>
            <?php foreach ($items as $navItem): ?>
              <?php [$key, $href, $label] = $navItem; $badge = (int) ($navItem[4] ?? 0); ?>
              <a href="<?= e(url($href)) ?>"<?= $active === $key ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?><?php if ($badge > 0): ?> <span class="nav-badge"><?= $badge ?></span><?php endif ?></a>
            <?php endforeach ?>
          </div>
        <?php endif ?>
      <?php endforeach ?>
    </nav>
    <div class="sidebar-foot">
      <a class="account<?= $active === 'account' ? ' active' : '' ?>" href="<?= e(url('/admin/account')) ?>" title="Minha conta">
        <span class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($name, 0, 1))) ?></span>
        <span class="account-text"><span class="account-name"><?= e($name) ?></span><span class="role"><?= e(Auth::ROLES[$user['role'] ?? 'author'] ?? '') ?></span></span>
      </a>
      <div class="foot-links">
        <a href="<?= e(url('/')) ?>" target="_blank" rel="noopener">Ver o site</a>
        <form method="post" action="<?= e(url('/admin/logout')) ?>"><?= csrf_field() ?><button class="nav-button">Sair</button></form>
      </div>
    </div>
  </aside>
  <main class="main">
    <?php // [Modaza] Ambiente em atualização (app/Maintenance.php): aviso fixo em todas as telas ?>
    <?php if ($updating = Maintenance::status()): ?>
      <?php // Moldura amarela na tela toda e aba no topo: impossível não ver. O aviso lido por leitores de tela é o de baixo. ?>
      <div class="maintenance-frame" aria-hidden="true">
        <span class="maintenance-tab">Ambiente em atualização · não edite nada</span>
      </div>
      <div class="alert maintenance-bar" role="alert">
        <div>
          <strong>Ambiente em atualização: não edite nada agora.</strong>
          A infra está publicando uma versão nova do site e o painel não está salvando alterações.
          <span class="maintenance-meta">Desde <?= e(format_date($updating['since'], true)) ?><?= $updating['name'] !== '' ? ', por ' . e($updating['name']) : '' ?>.</span>
          <?php if ($updating['note'] !== ''): ?><span class="maintenance-note"><?= e($updating['note']) ?></span><?php endif ?>
        </div>
        <?php if (Auth::isAdmin()): ?>
          <form method="post" action="<?= e(url('/admin/atualizacao')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="stop">
            <button class="btn btn-sm">Encerrar atualização</button>
          </form>
        <?php endif ?>
      </div>
    <?php endif ?>
    <?php foreach (flash() as [$type, $message]): ?>
      <div class="alert alert-<?= e($type) ?>" role="status"><?= e($message) ?></div>
    <?php endforeach ?>
    <?= $content ?>
  </main>
</div>
<script src="<?= e(asset('admin.js')) ?>"></script>
</body>
</html>
