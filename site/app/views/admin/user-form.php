<?php /** @var array $values  @var bool $editing  @var bool $self  @var string|null $error */ ?>
<div class="page-head">
  <h1><?= e($title) ?></h1>
  <a class="btn btn-ghost" href="<?= e(url('/admin/users')) ?>">← Voltar</a>
</div>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif ?>

<form method="post" class="panel stack narrow-form">
  <?= csrf_field() ?>
  <label class="field">Nome (aparece nos posts)
    <input name="name" value="<?= e($values['name']) ?>" required>
  </label>
  <label class="field">Usuário para entrar
    <input name="username" value="<?= e($values['username']) ?>" required pattern="[a-z0-9][a-z0-9._\-]{2,31}" autocapitalize="none" autocomplete="off">
    <span class="hint">Letras minúsculas, números, ponto ou hífen.<?= $editing ? ' Ao trocar, a pessoa passa a entrar com o login novo, os posts vão junto e o endereço antigo do autor redireciona para o novo.' : '' ?></span>
  </label>
  <label class="field">E-mail
    <input type="email" name="email" value="<?= e($values['email']) ?>" required autocomplete="off">
  </label>
  <?php if ($self): ?>
    <p class="field">Papel: <strong><?= e(Auth::ROLES[$values['role']] ?? 'Autor') ?></strong> <span class="hint">Você não pode mudar o próprio papel. Outro administrador pode.</span></p>
  <?php else: ?>
    <label class="field">Papel
      <select name="role">
        <?php foreach (Auth::ROLES as $role => $label): ?>
          <option value="<?= e($role) ?>"<?= $role === $values['role'] ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach ?>
      </select>
      <span class="hint">Administrador controla tudo, inclusive usuários e configurações. Autor cuida só do conteúdo.<?= $editing ? ' Trocar o papel desconecta a pessoa, que entra de novo com a mesma senha.' : '' ?></span>
    </label>
  <?php endif ?>
  <label class="field"><?= $editing ? 'Nova senha (deixe vazio para manter)' : 'Senha' ?>
    <input type="password" name="password" minlength="8" autocomplete="new-password"<?= $editing ? '' : ' required' ?>>
  </label>
  <label class="field">Repita a senha
    <input type="password" name="password_confirm" minlength="8" autocomplete="new-password"<?= $editing ? '' : ' required' ?>>
  </label>
  <div><button class="btn btn-primary"><?= $editing ? 'Salvar' : 'Criar usuário' ?></button></div>
</form>
