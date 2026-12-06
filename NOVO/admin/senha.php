<?php
require __DIR__ . '/inc/inicio.php';
$titulo = 'Trocar minha senha';
$menu = 'conta';
$erro = '';

if (e_post()) {
    $u = linha('SELECT * FROM usuarios WHERE id = ?', [usuario_logado()['id']]);
    $nova = $_POST['nova'] ?? '';
    if (!$u || !password_verify($_POST['atual'] ?? '', $u['senha_hash'])) {
        $erro = 'A senha atual está errada.';
    } elseif (strlen($nova) < 8) {
        $erro = 'A nova senha precisa ter pelo menos 8 caracteres.';
    } elseif ($nova !== ($_POST['nova2'] ?? '')) {
        $erro = 'As duas senhas novas não são iguais.';
    } else {
        q('UPDATE usuarios SET senha_hash = ? WHERE id = ?', [password_hash($nova, PASSWORD_DEFAULT), $u['id']]);
        aviso('ok', 'Senha alterada.');
        redirecionar('index.php');
    }
}
require __DIR__ . '/inc/topo.php';
?>
<div class="cabecalho"><h1>Trocar minha senha</h1></div>
<?php if ($erro): ?><div class="aviso aviso-erro"><?= h($erro) ?></div><?php endif; ?>
<form method="post" class="form cartao" style="max-width:420px">
  <?= csrf_campo() ?>
  <label>Senha atual<input type="password" name="atual" required autocomplete="current-password"></label>
  <label>Nova senha (mínimo 8 caracteres)<input type="password" name="nova" required minlength="8" autocomplete="new-password"></label>
  <label>Repita a nova senha<input type="password" name="nova2" required minlength="8" autocomplete="new-password"></label>
  <button class="botao botao-primario" type="submit">Salvar nova senha</button>
</form>
<?php require __DIR__ . '/inc/rodape.php'; ?>
