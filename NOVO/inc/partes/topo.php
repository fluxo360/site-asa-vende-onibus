<?php
/* Cabeçalho do site. Variáveis: $titulo, $descricao, $pagina, $og_imagem */
$__titulo = isset($titulo) && $titulo !== '' ? $titulo . ' · ASA Vende Ônibus' : 'ASA Vende Ônibus · Ônibus usados do Grupo 1001';
$__desc = $descricao ?? 'Ônibus rodoviários, urbanos e micro-ônibus seminovos. Representante oficial do Grupo 1001 desde 1991, em Niterói-RJ.';
$pagina = $pagina ?? '';
$__menu = [
    'inicio'     => ['Início', 'index.php'],
    'quem'       => ['Quem Somos', 'quem-somos.php'],
    'veiculos'   => ['Veículos', 'veiculos.php'],
    'tabela'     => ['Tabela de Preços', 'tabela.php'],
    'procurados' => ['Ônibus Procurado', 'procurados.php'],
    'contato'    => ['Fale Conosco', 'fale-conosco.php'],
];
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($__titulo) ?></title>
<meta name="description" content="<?= h($__desc) ?>">
<?php if (!indexavel()): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
<meta property="og:type" content="website">
<meta property="og:title" content="<?= h($__titulo) ?>">
<meta property="og:description" content="<?= h($__desc) ?>">
<?php if (!empty($og_imagem)): ?><meta property="og:image" content="<?= h($og_imagem) ?>"><?php endif; ?>
<link rel="icon" href="<?= h(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Archivo:wght@700;800;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= h(asset('css/site.css')) ?>">
</head>
<body>
<a class="pular" href="#conteudo">Pular para o conteúdo</a>
<div class="faixa-contato">
  <div class="container">
    <span><?= h(config('empresa_slogan')) ?></span>
    <span class="faixa-tels">
      <?php foreach ([1, 2] as $__n): if (config("telefone$__n") === '') continue; ?>
        <a href="<?= h(tel_link(config("telefone$__n"))) ?>"><?= h(config("telefone{$__n}_nome")) ?>: <?= h(config("telefone$__n")) ?></a>
      <?php endforeach; ?>
    </span>
  </div>
</div>
<header class="topo">
  <div class="container topo-in">
    <a class="topo-logo" href="<?= h(url('index.php')) ?>" aria-label="ASA Vende Ônibus - página inicial"><?php $logo_claro = true; include __DIR__ . '/logo.php'; ?></a>
    <button type="button" class="menu-botao" aria-expanded="false" aria-controls="menu-site">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg> Menu
    </button>
    <nav id="menu-site" class="menu" aria-label="Menu principal">
      <?php foreach ($__menu as $__k => $__m): ?>
        <a href="<?= h(url($__m[1])) ?>"<?= $pagina === $__k ? ' aria-current="page"' : '' ?>><?= h($__m[0]) ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
</header>
<main id="conteudo">
<?php $__msg = msg_site_html(); if ($__msg): ?><div class="container msg-topo"><?= $__msg ?></div><?php endif; ?>
