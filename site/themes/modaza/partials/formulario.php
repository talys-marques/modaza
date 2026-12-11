<?php
/**
 * Formulário de contato. Os campos vêm de Conteúdo do site → Atendimento ao cliente → Formulário
 * (fields/atendimento.php). Envia para o formulário da Emarsys por um iframe escondido
 * (assets/script.js), como a pesquisa de satisfação; sem o ID do formulário, abre um e-mail
 * para o endereço de contato de "Contatos, revendas e rodapé".
 * @var array $form   campo 'formulario' da página Atendimento ao cliente
 * @var array $geral  conteúdo de modaza_geral()
 */
$config = [
    // Endereço e conta da Emarsys, os mesmos da pesquisa de satisfação (partials/nps.php)
    'action' => 'https://link.taqi.com.br/u/register.php',
    'cid' => '1091684449',
    'formId' => trim($form['emarsys_form'] ?? ''),
    'email' => $geral['contato']['email'] ?? '',
];

// Campos válidos: visível precisa de rótulo; lista precisa de opções; oculto precisa de ID da Emarsys
$visiveis = [];
$ocultos = [];
foreach ($form['campos'] ?? [] as $i => $c) {
    $c['id'] = 'cf-' . $i;
    $c['name'] = 'c' . $i;
    $c['emarsys'] = trim($c['emarsys']);
    if ($c['tipo'] === 'oculto') {
        if ($c['emarsys'] !== '') {
            $ocultos[] = $c;
        }
        continue;
    }
    if ($c['tipo'] === 'lista') {
        // "Texto" ou "Texto | código": o texto aparece, o código (se houver) vai para a Emarsys
        $c['lista'] = [];
        foreach (preg_split('/\R/', $c['opcoes']) ?: [] as $linha) {
            [$texto, $codigo] = array_map('trim', explode('|', $linha, 2)) + [1 => ''];
            if ($texto !== '') {
                $c['lista'][] = [$texto, $codigo !== '' ? $codigo : $texto];
            }
        }
        if (!$c['lista']) {
            continue;
        }
    }
    if (trim($c['rotulo']) !== '') {
        $visiveis[] = $c;
    }
}

// Atributos comuns: nome, rótulo (para o e-mail e as mensagens de erro), ID da Emarsys, obrigatório
$attrs = function (array $c): string {
    return 'id="' . e($c['id']) . '" name="' . e($c['name']) . '" data-label="' . e($c['rotulo']) . '"'
        . ($c['emarsys'] !== '' ? ' data-emarsys="' . e($c['emarsys']) . '"' : '')
        . ($c['obrigatorio'] === 'sim' ? ' required' : '');
};
$campo = function (array $c) use ($attrs): string {
    ob_start();
    if ($c['tipo'] === 'caixa'): ?>
      <div class="field">
        <label class="check"><input type="checkbox" value="<?= e($c['valor'] !== '' ? $c['valor'] : 'Sim') ?>" <?= $attrs($c) ?>> <span><?= e($c['rotulo']) ?></span></label>
      </div>
    <?php else: ?>
      <div class="field">
        <label for="<?= e($c['id']) ?>"><?= e($c['rotulo']) ?></label>
        <?php if ($c['tipo'] === 'lista'): ?>
          <select class="select" <?= $attrs($c) ?>>
            <option value="" selected<?= $c['obrigatorio'] === 'sim' ? ' disabled' : '' ?>><?= e($c['exemplo'] !== '' ? $c['exemplo'] : 'Selecione') ?></option>
            <?php foreach ($c['lista'] as [$texto, $codigo]): ?><option value="<?= e($codigo) ?>"><?= e($texto) ?></option><?php endforeach ?>
          </select>
        <?php elseif ($c['tipo'] === 'texto_longo'): ?>
          <textarea class="textarea" <?= $attrs($c) ?><?= $c['exemplo'] !== '' ? ' placeholder="' . e($c['exemplo']) . '"' : '' ?>></textarea>
        <?php else:
            $tipo = ['email' => 'email', 'telefone' => 'tel'][$c['tipo']] ?? 'text';
            // Preenchimento automático do navegador: e-mail, telefone e o campo de nome
            $auto = ['email' => 'email', 'tel' => 'tel'][$tipo] ?? (str_starts_with(normalize_text($c['rotulo']), 'nome') ? 'name' : ''); ?>
          <input class="input" type="<?= $tipo ?>" <?= $attrs($c) ?><?= $auto !== '' ? ' autocomplete="' . $auto . '"' : '' ?><?= $tipo === 'tel' ? ' inputmode="tel"' : '' ?><?= $c['exemplo'] !== '' ? ' placeholder="' . e($c['exemplo']) . '"' : '' ?>>
        <?php endif ?>
      </div>
    <?php endif;
    return (string) ob_get_clean();
};
?>
<form class="contact-form" data-contact-form data-config="<?= e(json_encode($config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?>" novalidate>
  <?php for ($i = 0; $i < count($visiveis); $i++):
      $c = $visiveis[$i];
      // Dois campos seguidos de meia linha ficam lado a lado
      if ($c['largura'] === 'meia' && ($visiveis[$i + 1]['largura'] ?? '') === 'meia'): ?>
    <div class="contact-form__row">
      <?= $campo($c) ?>
      <?= $campo($visiveis[++$i]) ?>
    </div>
    <?php else: ?>
      <?= $campo($c) ?>
    <?php endif ?>
  <?php endfor ?>
  <?php foreach ($ocultos as $c): ?>
    <input type="hidden" name="<?= e($c['name']) ?>" value="<?= e($c['valor']) ?>" data-label="<?= e($c['rotulo']) ?>" data-emarsys="<?= e($c['emarsys']) ?>">
  <?php endforeach ?>
  <p class="contact-form__legal">Usamos seus dados apenas para responder a esta mensagem.</p>
  <p class="contact-form__error" role="alert" hidden data-error></p>
  <button class="btn" type="submit" data-submit>Enviar mensagem <?= modaza_icone('arrow-right') ?></button>
  <div class="contact-form__done" hidden data-done role="status">
    <?= modaza_icone('check') ?>
    <p data-done-text></p>
  </div>
</form>
