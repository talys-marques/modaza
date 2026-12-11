<?php /** @var string|null $error  @var string $email */ ?>
<h1>Código de verificação</h1>
<p class="muted">Enviamos um código de 6 dígitos para <strong><?= e($email) ?></strong>. Ele vale por <?= TwoFactor::CODE_MINUTES ?> minutos.</p>
<?php if (Mail::testMode()): ?>
  <div class="alert alert-warning">Teste no seu computador: o e-mail não é enviado de verdade. O código está no arquivo <code>data/logs/emails-teste.txt</code>.</div>
<?php endif ?>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif ?>
<form method="post" class="stack">
  <?= csrf_field() ?>
  <label class="field">Código
    <input name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" required autofocus class="code-input">
  </label>
  <button class="btn btn-primary btn-block">Entrar</button>
</form>
<form method="post">
  <?= csrf_field() ?>
  <p class="hint">Não chegou? Confira o spam ou <button class="link" name="action" value="resend">envie outro código</button>.</p>
</form>
<p class="hint"><a href="<?= e(url('/admin/login')) ?>">Entrar com outro usuário</a></p>
