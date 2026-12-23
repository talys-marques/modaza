<?php
/**
 * /admin/catalogo/{id}: um produto, em blocos. Os campos são os do modelo, desenhados pelo mesmo
 * _field.php do Conteúdo do site; o admin.js junta tudo no campo "fields" ao salvar. As molduras
 * dos blocos não têm data-field, então não mudam o JSON. catalogo.js sugere as subcategorias.
 * @var array $post  @var array|null $item  @var array $template  @var array $values  @var array $blocos
 * @var array $subcategorias  [linha => [nomes]]  @var array $falta  @var array $revisions
 */
$isPublic = $item && Posts::isPublic($item);
$campo = fn(string $key) => render_file(APP_DIR . '/views/admin/_field.php', ['key' => $key, 'field' => $template['fields'][$key], 'value' => $values[$key] ?? null]);
$voltar = url('/admin/catalogo') . '?linha=' . rawurlencode((string) $values['pilar']);
$prefixo = absolute_url($template['path'] ?: '/');
?>
<link rel="stylesheet" href="<?= e($css) ?>">
<div class="page-head">
  <h1><?= e($title) ?></h1>
  <div class="head-actions">
    <a class="btn btn-ghost" href="<?= e($voltar) ?>">← Catálogo</a>
    <a class="btn btn-ghost" href="<?= e($isPublic ? post_url($post) : url('/admin/preview/' . $post['id'])) ?>" target="_blank" rel="noopener"><?= $isPublic ? 'Ver no site ↗' : 'Pré-visualizar ↗' ?></a>
  </div>
</div>

<?php if ($falta): ?>
  <div class="alert alert-warning cat-aviso">Para publicar este produto, falta: <?= e(implode('; ', $falta)) ?>.</div>
<?php endif ?>
<?php if (trim($values['pendencia']) !== ''): ?>
  <?php // Own form, outside the product form: catalogo.js sends it without leaving the page. ?>
  <form method="post" class="alert alert-warning cat-aviso cat-aviso-pendencia" data-dispensar-pendencia
        action="<?= e(url('/admin/catalogo/' . $post['id'] . '/pendencia')) ?>">
    <?= csrf_field() ?>
    <div><strong>Pendência:</strong> <?= e($values['pendencia']) ?>
      <span class="hint">Anotação interna. Já resolveu? Dispense o aviso: só a anotação é apagada.</span>
    </div>
    <button class="btn btn-sm">Dispensar aviso</button>
  </form>
<?php endif ?>

<form method="post" class="cf-form cat-form" data-content-form data-catalogo-form
      data-subcategorias="<?= e(json_encode($subcategorias, JSON_UNESCAPED_UNICODE)) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="fields" value="">

  <fieldset class="cf-group">
    <legend>Produto</legend>
    <label class="field">Nome do produto
      <input name="title" value="<?= e($post['title']) ?>" maxlength="150" required autocomplete="off">
      <span class="hint">Como aparece no cartão, no alto da página do produto e no Google. Ex.: Deck WPC Modaza 14 x 2,90 m, Imbuia.</span>
    </label>
    <div class="cat-linha">
      <label class="field">Endereço
        <?php // Enquanto está em rascunho e o endereço não foi mexido, ele acompanha o nome (admin.js). ?>
        <input name="slug" value="<?= e($post['slug']) ?>" maxlength="120" pattern="[a-z0-9\-]+" autocomplete="off"
               data-auto="<?= $post['status'] !== 'published' && ($post['slug'] === slugify($post['title']) || str_starts_with($post['slug'], slugify($post['title']) . '-')) ? '1' : '' ?>">
        <span class="hint"><?= e($prefixo) ?><strong><?= e($post['slug']) ?></strong>/ · só letras minúsculas, números e hífens. Se mudar depois de publicado, o endereço antigo continua levando para cá.</span>
      </label>
      <label class="field">Situação
        <select name="status">
          <option value="published"<?= $post['status'] === 'published' ? ' selected' : '' ?>>Publicado: aparece no site</option>
          <option value="draft"<?= $post['status'] !== 'published' ? ' selected' : '' ?>>Rascunho: fora do site</option>
        </select>
      </label>
    </div>
  </fieldset>

  <?php foreach ($blocos as $bloco): ?>
    <fieldset class="cf-group cat-bloco<?= count($bloco['campos']) === 1 ? ' cat-bloco-unico' : '' ?>">
      <legend><?= e($bloco['titulo']) ?></legend>
      <?php foreach ($bloco['campos'] as $key): ?><?= $campo($key) ?><?php endforeach ?>
    </fieldset>
  <?php endforeach ?>

  <fieldset class="cf-group">
    <legend>No Google</legend>
    <label class="field">Descrição para o Google
      <textarea name="seo_description" rows="2" maxlength="300"><?= e($post['seo_description']) ?></textarea>
      <span class="hint">Uma ou duas frases sobre o produto (até uns 160 caracteres), mostradas abaixo do título nos resultados de busca. Vazio: o começo do texto de abertura.</span>
    </label>
  </fieldset>

  <div class="cf-save">
    <button class="btn btn-primary" data-busy="Salvando…">Salvar</button>
    <span class="hint"><?= $isPublic ? 'Entra no ar assim que você salva.' : 'Rascunho: só aparece no site quando a situação for "Publicado".' ?>
      Última alteração: <?= e(format_date($post['updated_at'], true)) ?>.</span>
  </div>
</form>

<?php if ($revisions): ?>
  <details class="cf-group cf-revisions">
    <summary><strong>Versões anteriores (<?= count($revisions) ?>)</strong> <span class="muted">· cada vez que alguém salva, a versão que estava antes fica guardada aqui</span></summary>
    <ul>
      <?php foreach ($revisions as $rev): ?>
        <li>
          <span><?= e(format_date($rev['date'], true)) ?></span>
          <form method="post" action="<?= e(url('/admin/catalogo/' . $post['id'] . '/versao')) ?>" data-confirm="Voltar para esta versão? A versão de agora continua na lista.">
            <?= csrf_field() ?>
            <input type="hidden" name="revision" value="<?= e($rev['name']) ?>">
            <button class="link">Restaurar</button>
          </form>
        </li>
      <?php endforeach ?>
    </ul>
  </details>
<?php endif ?>

<form method="post" class="cat-lixeira" action="<?= e(url('/admin/catalogo/' . $post['id'] . '/lixeira')) ?>"
      data-confirm="Mandar “<?= e($post['title']) ?>” para a lixeira? Sai do site na hora; dá para restaurar em Páginas → Lixeira.">
  <?= csrf_field() ?>
  <button class="link danger">Mandar o produto para a lixeira</button>
</form>

<script src="<?= e($js) ?>" defer></script>
