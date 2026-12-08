<?php
/* Cabeçalho do admin. Defina $titulo e $menu antes de incluir. */
$__u = usuario_logado();
$__naoLidos = 0;
$__pendentes = 0;
try {
    $__naoLidos = (int)valor('SELECT COUNT(*) FROM contatos WHERE lido = 0');
    $__pendentes = (int)valor("SELECT COUNT(*) FROM procurados WHERE status = 'pendente'");
} catch (Exception $e) {
}
$menu = $menu ?? '';
function __ativo($m, $atual) { return $m === $atual ? ' class="ativo"' : ''; }
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= h($titulo ?? 'Admin') ?> · ASA Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Archivo:wght@700;900&family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/admin.css?v=1">
</head>
<body>
<header class="topo">
  <div class="topo-in">
    <a href="index.php" class="topo-logo"><?php $logo_claro = true; include __DIR__ . '/logo.php'; ?><span>Admin</span></a>
    <button type="button" class="menu-botao" aria-expanded="false" aria-controls="menu-admin">Menu</button>
    <nav id="menu-admin" class="menu">
      <a href="index.php"<?= __ativo('painel', $menu) ?>>Painel</a>
      <a href="veiculos.php"<?= __ativo('veiculos', $menu) ?>>Veículos</a>
      <div class="submenu">
        <button type="button"<?= __ativo('opcoes', $menu) ?>>Opções</button>
        <div>
          <a href="opcoes.php?t=tipos">Tipos</a>
          <a href="opcoes.php?t=chassis">Chassis</a>
          <a href="opcoes.php?t=motores">Motores</a>
          <a href="opcoes.php?t=carrocerias">Carrocerias</a>
        </div>
      </div>
      <a href="procurados.php"<?= __ativo('procurados', $menu) ?>>Ônibus Procurado<?php if ($__pendentes): ?> <b class="selo"><?= $__pendentes ?></b><?php endif; ?></a>
      <a href="contatos.php"<?= __ativo('contatos', $menu) ?>>Contatos<?php if ($__naoLidos): ?> <b class="selo"><?= $__naoLidos ?></b><?php endif; ?></a>
      <div class="submenu">
        <button type="button"<?= (in_array($menu, ['site', 'novidades'], true) ? ' class="ativo"' : '') ?>>Site</button>
        <div>
          <a href="novidades.php">Enviar novidades</a>
          <a href="banners.php">Banners</a>
          <a href="parceiros.php">Parceiros</a>
          <a href="configuracoes.php">Textos e contatos</a>
          <a href="<?= h(SITE_PATH) ?>/" target="_blank" rel="noopener">Ver o site ↗</a>
        </div>
      </div>
      <div class="submenu">
        <button type="button"<?= __ativo('conta', $menu) ?>><?= h($__u['nome'] ?? 'Conta') ?></button>
        <div>
          <a href="senha.php">Trocar minha senha</a>
          <a href="usuarios.php">Usuários</a>
          <a href="sair.php">Sair</a>
        </div>
      </div>
    </nav>
  </div>
</header>
<main class="conteudo">
<?= avisos_html() ?>
