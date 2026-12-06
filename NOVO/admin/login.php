<?php
require_once dirname(__DIR__) . '/inc/bootstrap.php';
header('X-Robots-Tag: noindex, nofollow');

if (!empty($_SESSION['usuario']['id'])) {
    redirecionar('index.php');
}

$erro = '';
$ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);

try {
    if ((int)valor('SELECT COUNT(*) FROM usuarios') === 0) {
        redirecionar('instalar.php');
    }
} catch (Exception $e) {
    exit('Não foi possível conectar ao banco de dados. Confira a senha em inc/config.php e se o arquivo SQL foi importado.');
}

if (e_post()) {
    csrf_verificar();
    q('DELETE FROM tentativas_login WHERE quando < (NOW() - INTERVAL 1 DAY)');
    $falhas = (int)valor('SELECT COUNT(*) FROM tentativas_login WHERE ip = ? AND quando > (NOW() - INTERVAL 15 MINUTE)', [$ip]);

    if ($falhas >= 5) {
        $erro = 'Muitas tentativas erradas. Aguarde 15 minutos e tente de novo.';
    } else {
        $u = linha('SELECT * FROM usuarios WHERE login = ? AND ativo = 1', [post('login')]);
        if ($u && password_verify(post('senha'), $u['senha_hash'])) {
            session_regenerate_id(true);
            $_SESSION['usuario'] = ['id' => (int)$u['id'], 'nome' => $u['nome'], 'login' => $u['login']];
            $_SESSION['ultimo_uso'] = time();
            q('UPDATE usuarios SET ultimo_login = NOW() WHERE id = ?', [$u['id']]);
            q('DELETE FROM tentativas_login WHERE ip = ?', [$ip]);
            if (password_needs_rehash($u['senha_hash'], PASSWORD_DEFAULT)) {
                q('UPDATE usuarios SET senha_hash = ? WHERE id = ?', [password_hash(post('senha'), PASSWORD_DEFAULT), $u['id']]);
            }
            redirecionar('index.php');
        }
        q('INSERT INTO tentativas_login (ip) VALUES (?)', [$ip]);
        usleep(800000);
        $erro = 'Usuário ou senha incorretos.';
    }
}
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Entrar · ASA Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Archivo:wght@700;900&family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/admin.css?v=1">
</head>
<body class="pagina-login">
<main class="caixa-login">
  <?php include __DIR__ . '/inc/logo.php'; ?>
  <h1>Área administrativa</h1>
  <?php if (get('expirou')): ?><div class="aviso aviso-info">Sua sessão expirou. Entre de novo.</div><?php endif; ?>
  <?php if ($erro): ?><div class="aviso aviso-erro"><?= h($erro) ?></div><?php endif; ?>
  <form method="post" class="form">
    <?= csrf_campo() ?>
    <label>Usuário<input type="text" name="login" value="<?= h(post('login')) ?>" required autofocus autocomplete="username"></label>
    <label>Senha<input type="password" name="senha" required autocomplete="current-password"></label>
    <button type="submit" class="botao botao-primario botao-largo">Entrar</button>
  </form>
</main>
</body>
</html>
