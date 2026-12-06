<?php
require __DIR__ . '/inc/inicio.php';
$titulo = 'Usuários';
$menu = 'conta';
$eu = (int)usuario_logado()['id'];

if (e_post()) {
    $acao = post('acao');
    $id = (int)post('id');
    if ($acao === 'criar') {
        $login = post('login');
        $senha = $_POST['senha'] ?? '';
        if (post('nome') === '' || !preg_match('/^[a-zA-Z0-9._-]{3,60}$/', $login)) {
            aviso('erro', 'Preencha o nome e um usuário com 3 a 60 letras ou números, sem espaços.');
        } elseif (strlen($senha) < 8) {
            aviso('erro', 'A senha precisa ter pelo menos 8 caracteres.');
        } elseif (valor('SELECT id FROM usuarios WHERE login = ?', [$login])) {
            aviso('erro', 'Já existe um usuário "' . $login . '".');
        } else {
            q('INSERT INTO usuarios (nome, login, email, senha_hash) VALUES (?, ?, ?, ?)', [post('nome'), $login, post('email'), password_hash($senha, PASSWORD_DEFAULT)]);
            aviso('ok', 'Usuário criado. Passe a senha para a pessoa e peça que ela troque no primeiro acesso.');
        }
    } elseif ($acao === 'ativo' && $id !== $eu) {
        q('UPDATE usuarios SET ativo = 1 - ativo WHERE id = ?', [$id]);
        aviso('ok', 'Usuário atualizado.');
    } elseif ($acao === 'senha' && $id) {
        $senha = $_POST['senha'] ?? '';
        if (strlen($senha) < 8) {
            aviso('erro', 'A senha precisa ter pelo menos 8 caracteres.');
        } else {
            q('UPDATE usuarios SET senha_hash = ? WHERE id = ?', [password_hash($senha, PASSWORD_DEFAULT), $id]);
            aviso('ok', 'Senha redefinida.');
        }
    } elseif ($acao === 'excluir' && $id !== $eu) {
        q('DELETE FROM usuarios WHERE id = ?', [$id]);
        aviso('ok', 'Usuário excluído.');
    }
    redirecionar('usuarios.php');
}

$lista = linhas('SELECT id, nome, login, email, ativo, ultimo_login FROM usuarios ORDER BY nome');
require __DIR__ . '/inc/topo.php';
?>
<div class="cabecalho"><h1>Usuários do admin</h1></div>

<div class="tabela-box" style="margin-bottom:20px">
<table class="tabela">
  <tr><th>Nome</th><th>Usuário</th><th>E-mail</th><th>Último acesso</th><th>Situação</th><th>Ações</th></tr>
  <?php foreach ($lista as $u): ?>
  <tr>
    <td><?= h($u['nome']) ?><?= (int)$u['id'] === $eu ? ' <span class="muted">(você)</span>' : '' ?></td>
    <td><?= h($u['login']) ?></td>
    <td><?= h($u['email']) ?></td>
    <td><?= h(data_br($u['ultimo_login'])) ?: '—' ?></td>
    <td><?= $u['ativo'] ? 'Ativo' : 'Bloqueado' ?></td>
    <td><div class="acoes">
      <?php if ((int)$u['id'] !== $eu): ?>
        <form class="inline" method="post"><?= csrf_campo() ?><input type="hidden" name="acao" value="ativo"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="botao botao-pequeno" type="submit"><?= $u['ativo'] ? 'Bloquear' : 'Desbloquear' ?></button></form>
        <form class="inline filtros" method="post" style="margin:0"><?= csrf_campo() ?><input type="hidden" name="acao" value="senha"><input type="hidden" name="id" value="<?= $u['id'] ?>">
          <input type="password" name="senha" placeholder="Nova senha" minlength="8" required style="min-width:0;width:140px;margin:0" aria-label="Nova senha de <?= h($u['nome']) ?>" autocomplete="new-password"><button class="botao botao-pequeno" type="submit">Redefinir</button></form>
        <form class="inline" method="post" data-confirmar="Excluir este usuário?"><?= csrf_campo() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="botao botao-pequeno botao-perigo" type="submit">Excluir</button></form>
      <?php else: ?>
        <a class="botao botao-pequeno" href="senha.php">Trocar minha senha</a>
      <?php endif; ?>
    </div></td>
  </tr>
  <?php endforeach; ?>
</table>
</div>

<form method="post" class="form cartao" style="max-width:640px">
  <?= csrf_campo() ?><input type="hidden" name="acao" value="criar">
  <h2>Novo usuário</h2>
  <div class="form-colunas">
    <label>Nome<input type="text" name="nome" required></label>
    <label>Usuário (para entrar)<input type="text" name="login" required autocomplete="off"></label>
    <label>E-mail (opcional)<input type="email" name="email"></label>
    <label>Senha inicial<input type="password" name="senha" required minlength="8" autocomplete="new-password"></label>
  </div>
  <button class="botao botao-primario" type="submit">Criar usuário</button>
</form>
<?php require __DIR__ . '/inc/rodape.php'; ?>
