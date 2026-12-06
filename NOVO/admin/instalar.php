<?php
/* Cria o primeiro usuário do admin. Depois que existe um usuário, esta página fica bloqueada. */
require_once dirname(__DIR__) . '/inc/bootstrap.php';
header('X-Robots-Tag: noindex, nofollow');

$checks = [];
$conectou = false;
$tabelas = false;
$temUsuario = false;
try {
    db();
    $conectou = true;
    $tabelas = (bool)valor("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'usuarios'");
    if ($tabelas) {
        $temUsuario = (int)valor('SELECT COUNT(*) FROM usuarios') > 0;
    }
} catch (Exception $e) {
}

if ($temUsuario) {
    exit('A instalação já foi feita. Use a página de login.');
}

$checks[] = ['Conexão com o banco de dados', $conectou, 'Confira o nome, o usuário e a senha do banco no arquivo inc/config.php.'];
$checks[] = ['Tabelas criadas', $tabelas, 'Importe o arquivo asa_novo.sql no phpMyAdmin, dentro do banco ' . DB_NAME . '.'];
$checks[] = ['Biblioteca de imagens (GD)', function_exists('imagecreatetruecolor'), 'As fotos vão funcionar, mas sem redução automática de tamanho. Peça ao suporte do servidor para ativar a extensão GD do PHP.'];
$fotosOk = is_dir(FOTOS_DIR) && is_writable(FOTOS_DIR);
$checks[] = ['Pasta de fotos com gravação (' . FOTOS_URL . ')', $fotosOk, 'No FileZilla, clique com o botão direito na pasta public_html/fotos, escolha "Permissões de arquivo" e coloque 755.'];

$erro = '';
if (e_post() && $conectou && $tabelas) {
    csrf_verificar();
    $nome = post('nome');
    $login = post('login');
    $senha = $_POST['senha'] ?? '';
    if ($nome === '' || !preg_match('/^[a-zA-Z0-9._-]{3,60}$/', $login)) {
        $erro = 'Preencha o nome e um usuário com 3 a 60 letras ou números, sem espaços.';
    } elseif (strlen($senha) < 8) {
        $erro = 'A senha precisa ter pelo menos 8 caracteres.';
    } elseif ($senha !== ($_POST['senha2'] ?? '')) {
        $erro = 'As duas senhas não são iguais.';
    } else {
        q('INSERT INTO usuarios (nome, login, email, senha_hash) VALUES (?, ?, ?, ?)', [$nome, $login, post('email'), password_hash($senha, PASSWORD_DEFAULT)]);
        aviso('ok', 'Usuário criado. Agora entre com ele.');
        redirecionar('login.php');
    }
}
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Instalação · ASA Admin</title>
<link rel="stylesheet" href="assets/admin.css?v=1">
</head>
<body class="pagina-login">
<main class="caixa-login caixa-larga">
  <h1>Instalação do admin</h1>
  <ul class="checklist">
    <?php foreach ($checks as $c): ?>
      <li class="<?= $c[1] ? 'ok' : 'falha' ?>">
        <strong><?= $c[1] ? '✔' : '✖' ?> <?= h($c[0]) ?></strong>
        <?php if (!$c[1]): ?><span><?= h($c[2]) ?></span><?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
  <?php if ($conectou && $tabelas): ?>
    <h2>Crie o seu usuário</h2>
    <?php if ($erro): ?><div class="aviso aviso-erro"><?= h($erro) ?></div><?php endif; ?>
    <form method="post" class="form">
      <?= csrf_campo() ?>
      <label>Seu nome<input type="text" name="nome" value="<?= h(post('nome')) ?>" required></label>
      <label>Usuário (para entrar)<input type="text" name="login" value="<?= h(post('login')) ?>" required autocomplete="username"></label>
      <label>E-mail (opcional)<input type="email" name="email" value="<?= h(post('email')) ?>"></label>
      <label>Senha (mínimo 8 caracteres)<input type="password" name="senha" required minlength="8" autocomplete="new-password"></label>
      <label>Repita a senha<input type="password" name="senha2" required minlength="8" autocomplete="new-password"></label>
      <button type="submit" class="botao botao-primario botao-largo">Criar usuário</button>
    </form>
  <?php else: ?>
    <p>Resolva os itens marcados com ✖ e recarregue esta página.</p>
  <?php endif; ?>
</main>
</body>
</html>
