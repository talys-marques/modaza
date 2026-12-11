<?php
/**
 * Formulário de contato. Envia para o formulário da Emarsys de "Contatos, revendas e rodapé"
 * → Formulário de contato, por um iframe escondido (assets/script.js), como a pesquisa de
 * satisfação. Sem o ID do formulário, abre um e-mail para o endereço de contato.
 * @var array $geral  conteúdo de modaza_geral()
 */
$form = $geral['formulario'] ?? ['tipos' => '', 'emarsys_form' => '', 'emarsys_campos' => ''];
$tipos = array_values(array_filter(array_map('trim', preg_split('/\R/', $form['tipos']) ?: [])));
$ids = array_pad(array_map('trim', explode(',', $form['emarsys_campos'])), 5, '');
$config = [
    // Endereço e conta da Emarsys, os mesmos da pesquisa de satisfação (partials/nps.php)
    'action' => 'https://link.taqi.com.br/u/register.php',
    'cid' => '1091684449',
    'formId' => trim($form['emarsys_form']),
    'email' => $geral['contato']['email'] ?? '',
    'campos' => array_combine(['nome', 'email', 'telefone', 'tipo', 'mensagem'], array_slice($ids, 0, 5)),
];
?>
<form class="contact-form" data-contact-form data-config="<?= e(json_encode($config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?>" novalidate>
  <div class="field">
    <label for="cf-tipo">Assunto</label>
    <select class="select" id="cf-tipo" name="tipo" required>
      <option value="" disabled selected>Selecione</option>
      <?php foreach ($tipos as $t): ?><option><?= e($t) ?></option><?php endforeach ?>
    </select>
  </div>
  <div class="contact-form__row">
    <div class="field">
      <label for="cf-nome">Nome</label>
      <input class="input" id="cf-nome" name="nome" autocomplete="name" required>
    </div>
    <div class="field">
      <label for="cf-telefone">Telefone ou WhatsApp</label>
      <input class="input" id="cf-telefone" name="telefone" type="tel" autocomplete="tel" inputmode="tel">
    </div>
  </div>
  <div class="field">
    <label for="cf-email">E-mail</label>
    <input class="input" id="cf-email" name="email" type="email" autocomplete="email" required>
  </div>
  <div class="field">
    <label for="cf-mensagem">Mensagem</label>
    <textarea class="textarea" id="cf-mensagem" name="mensagem" required placeholder="Se for sobre um produto, informe o nome ou o código (SKU)."></textarea>
  </div>
  <p class="contact-form__legal">Usamos seus dados apenas para responder a esta mensagem.</p>
  <p class="contact-form__error" role="alert" hidden data-error></p>
  <button class="btn" type="submit" data-submit>Enviar mensagem <?= modaza_icone('arrow-right') ?></button>
  <div class="contact-form__done" hidden data-done role="status">
    <?= modaza_icone('check') ?>
    <p data-done-text></p>
  </div>
</form>
