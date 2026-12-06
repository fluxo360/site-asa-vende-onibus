<?php
require_once __DIR__ . '/inc/site.php';

$banners = linhas('SELECT * FROM banners WHERE ativo = 1 ORDER BY ordem, id');
$base = sql_veiculos();
$destaques = linhas("$base WHERE v.destaque = 1 AND v.status <> 'vendido' ORDER BY v.ordem, v.id DESC LIMIT 4");
if (count($destaques) < 4) {
    $ids = array_column($destaques, 'id') ?: [0];
    $extra = linhas("$base WHERE v.status <> 'vendido' AND v.id NOT IN (" . implode(',', array_map('intval', $ids)) . ") ORDER BY v.id DESC LIMIT " . (4 - count($destaques)));
    $destaques = array_merge($destaques, $extra);
}
$recentes = linhas("$base WHERE v.status <> 'vendido' AND v.id NOT IN (" . implode(',', array_map('intval', array_column($destaques, 'id') ?: [0])) . ") ORDER BY v.id DESC LIMIT 8");
$totalVenda = (int)valor("SELECT COUNT(*) FROM veiculos WHERE status <> 'vendido'");
$porTipo = linhas("SELECT t.id, t.nome, COUNT(v.id) AS qtd FROM tipos t JOIN veiculos v ON v.tipo_id = t.id AND v.status <> 'vendido' GROUP BY t.id, t.nome, t.ordem ORDER BY t.ordem, t.nome");
$procurados = (int)valor("SELECT COUNT(*) FROM procurados WHERE status = 'publicado'");

$titulo = '';
$pagina = 'inicio';
$og_imagem = !empty($destaques[0]['foto_full']) ? url_host() . foto_url($destaques[0]['foto_full']) : '';
require __DIR__ . '/inc/partes/topo.php';
?>

<?php if ($banners): ?>
<section class="banner" aria-label="Destaques">
  <?php foreach ($banners as $i => $b): ?>
    <div class="banner-slide<?= $i === 0 ? ' ativo' : '' ?>">
      <?php if ($b['link']): ?><a href="<?= h($b['link']) ?>"><?php endif; ?>
      <img src="<?= h(UPLOADS_URL . '/banners/' . rawurlencode($b['imagem'])) ?>" alt="<?= h($b['titulo']) ?>"<?= $i ? ' loading="lazy"' : '' ?> width="1920" height="600">
      <?php if ($b['link']): ?></a><?php endif; ?>
    </div>
  <?php endforeach; ?>
  <?php if (count($banners) > 1): ?>
    <div class="banner-pontos">
      <?php foreach ($banners as $i => $b): ?><button type="button" aria-label="Banner <?= $i + 1 ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>></button><?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php else: ?>
<section class="hero">
  <div class="container">
    <h1>Ônibus seminovos com a procedência do Grupo 1001</h1>
    <p>Rodoviários, urbanos e micro-ônibus revisados e prontos para rodar. Representante oficial do Grupo 1001 desde 1991.</p>
    <div class="hero-acoes">
      <a class="botao botao-ouro" href="<?= h(url('veiculos.php')) ?>">Ver os <?= $totalVenda ?> ônibus à venda</a>
      <a class="botao botao-contorno" style="border-color:#fff;color:#fff" href="<?= h(whatsapp_link('Olá! Vim pelo site da ASA Vende Ônibus e gostaria de mais informações.')) ?>" target="_blank" rel="noopener">Falar no WhatsApp</a>
    </div>
  </div>
</section>
<?php endif; ?>

<div class="container"><?php include __DIR__ . '/inc/partes/busca.php'; ?></div>

<?php if ($destaques): ?>
<section class="secao">
  <div class="container">
    <div class="secao-cabeca">
      <div><h2>Destaques</h2><p>Os ônibus que separamos para você.</p></div>
      <a class="botao botao-contorno" href="<?= h(url('veiculos.php')) ?>">Ver todos</a>
    </div>
    <div class="cards"><?php foreach ($destaques as $v) echo card_veiculo($v); ?></div>
  </div>
</section>
<?php endif; ?>

<?php if ($porTipo): ?>
<section class="secao secao-cinza">
  <div class="container">
    <div class="secao-cabeca"><h2>Escolha pelo tipo</h2></div>
    <div class="numeros">
      <?php foreach ($porTipo as $t): ?>
        <a href="<?= h(url('veiculos.php?tipo=' . $t['id'])) ?>" style="text-decoration:none"><div><strong><?= (int)$t['qtd'] ?></strong><?= h($t['nome']) ?></div></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($recentes): ?>
<section class="secao">
  <div class="container">
    <div class="secao-cabeca">
      <div><h2>Chegaram recentemente</h2></div>
      <a class="botao botao-contorno" href="<?= h(url('tabela.php')) ?>">Ver a tabela de preços</a>
    </div>
    <div class="cards"><?php foreach ($recentes as $v) echo card_veiculo($v); ?></div>
  </div>
</section>
<?php endif; ?>

<section class="secao secao-cinza">
  <div class="container duas-colunas">
    <div>
      <h2>Procura um ônibus que não está aqui?</h2>
      <p class="texto">Publique o que você precisa na lista de <strong>Ônibus Procurado</strong>. Empresas do setor consultam a lista e podem oferecer o veículo certo para você.</p>
      <div class="hero-acoes">
        <a class="botao" href="<?= h(url('procurados.php#formulario')) ?>">Publicar o que procuro</a>
        <a class="botao botao-contorno" href="<?= h(url('procurados.php')) ?>">Ver pedidos<?= $procurados ? " ($procurados)" : '' ?></a>
      </div>
    </div>
    <div class="caixa">
      <h3>Por que comprar com a ASA</h3>
      <ul>
        <li>Representante oficial do Grupo 1001 desde 1991</li>
        <li>Ônibus da 1001, Cometa, Catarinense, Rápido Ribeirão Preto e outras empresas do grupo</li>
        <li>Atendimento direto com quem conhece cada veículo</li>
      </ul>
      <p style="margin-bottom:0"><a href="<?= h(url('quem-somos.php')) ?>">Conheça nossa história</a></p>
    </div>
  </div>
</section>

<?php require __DIR__ . '/inc/partes/rodape.php'; ?>
