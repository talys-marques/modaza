<?php
/**
 * Painel → Scripts e cookies: o único lugar onde entram scripts de terceiros (analytics, pixels, chat...)
 * e o aviso de cookies. Campos e formatos em app/Consent.php. @var array $s  configurações
 */
$categories = Consent::categories();
$active = Consent::active();
$unguarded = Consent::unguarded();
$host = (string) preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '');
$defaults = Consent::defaults();
$categoryName = ['analytics' => 'Estatísticas', 'marketing' => 'Marketing', 'both' => 'Estatísticas e marketing'];
// Situação: [estado (good|ok|bad), HTML]. Textos dinâmicos passam por e().
$status = [
    $active
        ? ['good', 'O aviso de cookies aparece no site. As ferramentas com consentimento só carregam depois que o visitante aceita a categoria delas (' . e(implode(' e ', array_map(fn($c) => $categoryName[$c], array_keys(array_filter($categories))))) . ').']
        : ['ok', 'Nenhuma ferramenta com consentimento configurada: o site não mostra aviso de cookies.'],
    $active && $s['consent_policy'] === ''
        ? ['bad', 'Coloque o link da política de cookies ou de privacidade: o aviso precisa dizer como os dados são usados (LGPD).']
        : null,
    $unguarded
        ? ['bad', 'O código de ' . e(implode(', ', $unguarded)) . ' está em <a href="#sempre">Sempre carregam</a> e carrega <strong>sem consentimento</strong>. Passe para o campo da ferramenta ou para Estatísticas/Marketing.']
        : null,
    $s['tag_gtm'] !== ''
        ? ['ok', 'Tag Manager: os tags do Google, Clarity, Bing (UET), Meta Pixel e Emarsys do container seguem a escolha do visitante. Outros tags personalizados (HTML) precisam de “Configurações de consentimento → Exigir consentimento adicional” no GTM (<code>analytics_storage</code> ou <code>ad_storage</code>).']
        : null,
    $s['tag_emarsys_push'] !== '' && !Consent::push()
        ? ['bad', 'Web Push da Emarsys sem a chave pública VAPID: as notificações não funcionam sem ela.']
        : null,
    Consent::push()
        ? ['good', 'Web Push da Emarsys ativo, com o service worker em <a href="' . e(url('/service-worker.js')) . '" target="_blank" rel="noopener">/service-worker.js</a>.']
        : null,
    $active && Consent::isLocal()
        ? ['ok', 'Neste endereço de testes (' . e($host) . ') o aviso aparece, mas as ferramentas não carregam: nada vai para Google, Meta ou Emarsys. No site publicado elas funcionam.']
        : null,
];
?>
<div class="page-head"><h1>Scripts e cookies</h1></div>
<p class="muted">Todo script de terceiros do site entra só aqui: o código do site e dos temas não carrega nenhum por conta própria.
  Assim esta tela mostra tudo o que o site carrega.</p>

<form method="post" class="settings">
  <?= csrf_field() ?>

  <div class="panel sections">
    <section class="section">
      <header class="section-head">
        <h2>Situação</h2>
        <p>Antes do aceite, nenhuma ferramenta com consentimento carrega e nenhum cookie dela é gravado. A escolha fica guardada no navegador do visitante por um ano.</p>
      </header>
      <ul class="seo-checks">
        <?php foreach (array_filter($status) as [$state, $html]): ?><li data-state="<?= e($state) ?>"><?= $html ?></li><?php endforeach ?>
      </ul>
    </section>

    <section class="section">
      <header class="section-head">
        <h2>Aviso de cookies</h2>
        <p>Aparece no canto da tela até o visitante escolher, com Aceitar todos, Recusar e Configurar (por categoria). O rodapé ganha o link “Preferências de cookies” para mudar a escolha.</p>
      </header>
      <div class="stack">
        <label class="field">Texto do aviso
          <textarea name="consent_text" rows="3" maxlength="400" placeholder="<?= e($defaults['consent_text']) ?>"><?= e($s['consent_text']) ?></textarea>
          <span class="hint">Vazio = o texto de exemplo.</span>
        </label>
        <label class="field">Link da política de cookies ou de privacidade
          <input name="consent_policy" value="<?= e($s['consent_policy']) ?>" placeholder="/politica-de-cookies/ ou https://...">
          <span class="hint">Página do site, PDF enviado em Mídia ou endereço completo. Aparece como “Política de cookies” no aviso.</span>
        </label>
        <label class="field">Estatísticas: o que fazem
          <textarea name="consent_analytics" rows="2" maxlength="400" placeholder="<?= e($defaults['consent_analytics']) ?>"><?= e($s['consent_analytics']) ?></textarea>
        </label>
        <label class="field">Marketing: o que fazem
          <textarea name="consent_marketing" rows="2" maxlength="400" placeholder="<?= e($defaults['consent_marketing']) ?>"><?= e($s['consent_marketing']) ?></textarea>
          <span class="hint">Citar as ferramentas ajuda o visitante a decidir (ex.: Google Ads, Meta, Microsoft Advertising, Emarsys).</span>
        </label>
      </div>
    </section>

    <section class="section">
      <header class="section-head">
        <h2>Ferramentas (com consentimento)</h2>
        <p>Cole só o código ou o script inteiro que a ferramenta fornece: o painel separa o código. Deixe vazio o que não usa.</p>
      </header>
      <div class="stack">
        <?php foreach (Consent::services() as $key => [$label, $category, $example, $hint]): ?>
          <label class="field"><?= e($label) ?> <span class="muted">· <?= e($categoryName[$category]) ?></span>
            <input name="<?= e($key) ?>" value="<?= e($s[$key]) ?>" placeholder="<?= e($example) ?>" autocomplete="off" spellcheck="false" class="mono">
            <span class="hint"><?= e($hint) ?></span>
          </label>
        <?php endforeach ?>
      </div>
    </section>

    <section class="section">
      <header class="section-head">
        <h2>Web Push da Emarsys (com consentimento)</h2>
        <p>Notificações no navegador (Marketing). Os dados estão em Emarsys → Mobile Engage → Web Push. O site responde em <code>/service-worker.js</code>.</p>
      </header>
      <div class="grid-2">
        <?php foreach (Consent::pushFields() as $key => [$label, $example]): ?>
          <label class="field"><?= e($label) ?>
            <input name="<?= e($key) ?>" value="<?= e($s[$key]) ?>" placeholder="<?= e($example) ?>" autocomplete="off" spellcheck="false" class="mono">
          </label>
        <?php endforeach ?>
      </div>
    </section>

    <section class="section">
      <header class="section-head">
        <h2>Outros códigos (com consentimento)</h2>
        <p>Qualquer outra ferramenta que rastreie (pixel, mapa de calor, chat com cookies...). Carrega no fim da página, só depois que o visitante aceita a categoria.
          Para mais de uma ferramenta, cole os códigos um embaixo do outro no mesmo campo.</p>
      </header>
      <div class="stack">
        <label class="field">Estatísticas
          <textarea name="tag_analytics_code" rows="4" class="mono" spellcheck="false" placeholder="&lt;script&gt;...&lt;/script&gt;"><?= e($s['tag_analytics_code']) ?></textarea>
        </label>
        <label class="field">Marketing
          <textarea name="tag_marketing_code" rows="4" class="mono" spellcheck="false" placeholder="&lt;script&gt;...&lt;/script&gt;"><?= e($s['tag_marketing_code']) ?></textarea>
        </label>
      </div>
    </section>

    <section class="section" id="sempre" tabindex="-1">
      <header class="section-head">
        <h2>Sempre carregam (sem consentimento)</h2>
        <p>Só o que não rastreia o visitante: verificação de domínio, chat de atendimento sem cookies, fontes. Vai em todas as páginas públicas, sem perguntar.
          Para mais de um, cole os códigos um embaixo do outro no mesmo campo.</p>
      </header>
      <div class="stack">
        <label class="field">Código no &lt;head&gt;
          <textarea name="head_code" rows="4" class="mono" spellcheck="false" placeholder="Códigos que não dependem de consentimento"><?= e($s['head_code']) ?></textarea>
          <span class="hint">A verificação do Search Console tem campo próprio em <a href="<?= e(url('/admin/seo')) ?>">SEO</a>.</span>
        </label>
        <label class="field">Código antes do &lt;/body&gt;
          <textarea name="body_code" rows="3" class="mono" spellcheck="false" placeholder="Chat, widgets..."><?= e($s['body_code']) ?></textarea>
        </label>
      </div>
    </section>
  </div>

  <div class="sticky-actions"><button class="btn btn-primary">Salvar</button></div>
</form>
