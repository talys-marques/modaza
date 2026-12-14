<?php
/**
 * /admin/mais-vistos: páginas mais vistas no período (até 100).
 * @var int $dias  @var array $tipos  @var string $tipo  @var array $linhas  [['item', 'visitas', 'produto'], ...]  @var int $total
 */
$editar = function (array $l): string {
    if ($l['produto'] && class_exists('CatalogoPainel')) {
        return url('/admin/catalogo/' . $l['item']['id']);
    }
    return url(($l['item']['template'] ?? '') !== '' ? '/admin/content/' . $l['item']['id'] : '/admin/posts/' . $l['item']['id']);
};
?>
<div class="page-head">
  <h1><?= e($title) ?></h1>
</div>

<p class="muted">Quantas vezes cada página foi aberta no site. A seção "Mais vistos" da página inicial usa estes números (os produtos). A contagem não usa cookie nem guarda dados de quem visita; robôs de busca ficam de fora.</p>

<form class="toolbar" method="get" action="<?= e(url('/admin/mais-vistos')) ?>">
  <select name="tipo" aria-label="O que mostrar">
    <?php foreach ($tipos as $chave => $rotulo): ?>
      <option value="<?= e($chave) ?>"<?= $chave === $tipo ? ' selected' : '' ?>><?= e($rotulo) ?></option>
    <?php endforeach ?>
  </select>
  <select name="dias" aria-label="Período">
    <?php foreach (MaisVistos::PERIODOS as $n => $rotulo): ?>
      <option value="<?= e((string) $n) ?>"<?= (int) $n === $dias ? ' selected' : '' ?>><?= e($rotulo) ?></option>
    <?php endforeach ?>
  </select>
  <button class="btn btn-sm">Mostrar</button>
</form>

<?php if (!$linhas): ?>
  <div class="empty">
    <p>Nenhuma visita contada neste período ainda. A contagem começa quando o site recebe visitas.</p>
  </div>
<?php else: ?>
  <p class="hint"><?= (int) $total ?> visita(s) em <?= count($linhas) ?> página(s)<?= count($linhas) === 100 ? ' (as 100 primeiras)' : '' ?></p>
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>#</th>
          <th>Página</th>
          <th>Visitas</th>
          <th class="col-actions"><span class="sr-only">Ações</span></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($linhas as $i => $l): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td class="col-title">
              <a href="<?= e($editar($l)) ?>"><?= e($l['item']['title']) ?></a>
              <?php if ($l['produto'] && ($l['item']['data']['sku'] ?? '') !== ''): ?><div class="row-meta">SKU <?= e($l['item']['data']['sku']) ?></div><?php endif ?>
            </td>
            <td><?= (int) $l['visitas'] ?></td>
            <td class="col-actions">
              <a href="<?= e($editar($l)) ?>">Editar</a>
              <?php if (Posts::isPublic($l['item'])): ?><a href="<?= e(post_url($l['item'])) ?>" target="_blank" rel="noopener">Ver no site</a><?php endif ?>
            </td>
          </tr>
        <?php endforeach ?>
      </tbody>
    </table>
  </div>
<?php endif ?>
