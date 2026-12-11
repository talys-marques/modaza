<?php
/**
 * /admin/catalogo: produtos de uma linha (abas), com filtros e busca.
 * @var array $linhas  slug => nome  @var string $atual  @var array $contagem  produtos por linha
 * @var array $subs  subcategoria => quantos  @var string $sub  @var array $situacoes  @var string $situacao
 * @var string $q  @var array $paginacao  (paginate(): items, page, pages, total)  @var array|null $paginaLinha
 * @var string $css
 */
$link = fn(array $params) => url('/admin/catalogo') . '?' . http_build_query(array_filter($params + ['linha' => $atual, 'sub' => $sub, 'situacao' => $situacao, 'q' => $q], fn($v) => $v !== '' && $v !== null));
$ver = fn(array $item) => Posts::isPublic($item) ? post_url($item) : url('/admin/preview/' . $item['id']);
$editar = fn(array $item) => url('/admin/catalogo/' . $item['id']);
?>
<link rel="stylesheet" href="<?= e($css) ?>">
<div class="page-head">
  <h1><?= e($title) ?></h1>
  <form method="post" action="<?= e(url('/admin/catalogo/novo')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="linha" value="<?= e($atual) ?>">
    <button class="btn btn-primary">+ Novo produto</button>
  </form>
</div>

<p class="muted">Os produtos do site. Cada um tem a própria página em /produtos/ e aparece na página da linha e das subcategorias dele. Rascunho fica fora do site.</p>

<div class="toolbar">
  <nav class="tabs" aria-label="Linhas">
    <?php foreach ($linhas as $chave => $nome): ?>
      <a href="<?= e(url('/admin/catalogo') . '?linha=' . $chave) ?>"<?= $chave === $atual ? ' class="active" aria-current="page"' : '' ?>><?= e($nome) ?> <span class="count"><?= (int) ($contagem[$chave] ?? 0) ?></span></a>
    <?php endforeach ?>
  </nav>
</div>

<form class="cat-filtros" method="get" action="<?= e(url('/admin/catalogo')) ?>">
  <input type="hidden" name="linha" value="<?= e($atual) ?>">
  <select name="sub" aria-label="Subcategoria">
    <option value="">Todas as subcategorias</option>
    <?php foreach ($subs as $nome => $n): ?>
      <option value="<?= e($nome) ?>"<?= $nome === $sub ? ' selected' : '' ?>><?= e($nome) ?> (<?= (int) $n ?>)</option>
    <?php endforeach ?>
  </select>
  <select name="situacao" aria-label="Situação">
    <?php foreach ($situacoes as $chave => $rotulo): ?>
      <option value="<?= e($chave) ?>"<?= $chave === $situacao ? ' selected' : '' ?>><?= e($rotulo) ?></option>
    <?php endforeach ?>
  </select>
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Nome, SKU, subcategoria…" aria-label="Buscar produto">
  <button class="btn btn-sm">Filtrar</button>
  <?php if ($sub !== '' || $situacao !== '' || $q !== ''): ?><a class="btn btn-sm btn-ghost" href="<?= e(url('/admin/catalogo') . '?linha=' . $atual) ?>">Limpar</a><?php endif ?>
</form>

<?php if (!$paginacao['items']): ?>
  <div class="empty">
    <p><?= ($sub !== '' || $situacao !== '' || $q !== '') ? 'Nenhum produto com esses filtros em ' . e($linhas[$atual]) . '.' : 'Nenhum produto em ' . e($linhas[$atual]) . ' ainda.' ?></p>
  </div>
<?php else: ?>
  <p class="hint"><?= (int) $paginacao['total'] ?> produto(s)</p>
  <div class="table-wrap">
    <table class="table cat-tabela">
      <thead>
        <tr>
          <th class="cat-col-foto"><span class="sr-only">Foto</span></th>
          <th>Produto</th>
          <th class="hide-sm">Subcategorias</th>
          <th>Situação</th>
          <th class="col-actions"><span class="sr-only">Ações</span></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($paginacao['items'] as $item): ?>
          <?php $d = $item['data']; ?>
          <tr>
            <td class="cat-col-foto">
              <a class="cat-foto" href="<?= e($editar($item)) ?>" tabindex="-1" aria-hidden="true">
                <?php if (($d['foto'] ?? '') !== ''): ?><?= image_tag(add_base($d['foto']), '56px', ['alt' => '', 'loading' => 'lazy', 'decoding' => 'async']) ?><?php endif ?>
              </a>
            </td>
            <td class="col-title">
              <a href="<?= e($editar($item)) ?>"><?= e($item['title']) ?></a>
              <?php if (!empty($d['lancamento'])): ?><span class="cat-selo">Lançamento</span><?php endif ?>
              <div class="row-meta">SKU <?= e($d['sku'] !== '' ? $d['sku'] : '—') ?><?php if (!empty($d['pendencia'])): ?> · <span class="cat-pendencia">com pendência</span><?php endif ?></div>
            </td>
            <td class="hide-sm"><?= $d['subcategorias'] ? e(implode(', ', $d['subcategorias'])) : '<span class="muted">Sem subcategoria</span>' ?></td>
            <td><?= Admin::badge($item) ?></td>
            <td class="col-actions">
              <a href="<?= e($editar($item)) ?>">Editar</a>
              <a href="<?= e($ver($item)) ?>" target="_blank" rel="noopener"><?= Posts::isPublic($item) ? 'Ver no site' : 'Pré-visualizar' ?></a>
            </td>
          </tr>
        <?php endforeach ?>
      </tbody>
    </table>
  </div>
  <?php if ($paginacao['pages'] > 1): ?>
    <nav class="cat-paginacao" aria-label="Páginas">
      <?php if ($paginacao['page'] > 1): ?><a class="btn btn-sm" href="<?= e($link(['p' => $paginacao['page'] - 1])) ?>">← Anteriores</a><?php endif ?>
      <span class="muted">Página <?= (int) $paginacao['page'] ?> de <?= (int) $paginacao['pages'] ?></span>
      <?php if ($paginacao['page'] < $paginacao['pages']): ?><a class="btn btn-sm" href="<?= e($link(['p' => $paginacao['page'] + 1])) ?>">Próximos →</a><?php endif ?>
    </nav>
  <?php endif ?>
<?php endif ?>

<div class="cat-paginas">
  <div class="cat-pagina">
    <div>
      <strong>Página da linha <?= e($linhas[$atual]) ?></strong>
      <?php if ($paginaLinha && !Posts::isPublic($paginaLinha)): ?> <?= Admin::badge($paginaLinha) ?><?php endif ?>
      <div class="row-meta">Resumo, foto e os textos de abertura das subcategorias. Os produtos entram sozinhos.</div>
    </div>
    <?php if ($paginaLinha): ?>
      <a class="btn btn-sm" href="<?= e(url('/admin/content/' . $paginaLinha['id'])) ?>">Editar textos</a>
    <?php else: ?>
      <a class="btn btn-sm" href="<?= e(url('/admin/content')) ?>">Criar em Conteúdo do site</a>
    <?php endif ?>
  </div>
</div>

<p class="hint">Para tirar um produto do site sem apagar, mude a situação para Rascunho. Os que foram para a lixeira ficam em <a href="<?= e(url('/admin/posts?type=page&status=trash')) ?>">Páginas → Lixeira</a>, de onde dá para restaurar.</p>
