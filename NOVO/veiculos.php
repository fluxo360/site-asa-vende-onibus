<?php
require_once __DIR__ . '/inc/site.php';

$where = ["v.status <> 'vendido'"];
$params = [];
$tipoNome = '';
if (($t = int_ou_null(get('tipo'))) !== null) {
    $where[] = 'v.tipo_id = ?';
    $params[] = $t;
    $tipoNome = (string)valor('SELECT nome FROM tipos WHERE id = ?', [$t]);
}
if (($c = int_ou_null(get('chassi'))) !== null) {
    $where[] = 'v.chassi_id = ?';
    $params[] = $c;
}
if (($c = int_ou_null(get('carroceria'))) !== null) {
    $where[] = 'v.carroceria_id = ?';
    $params[] = $c;
}
if (($a = int_ou_null(get('ano'))) !== null) {
    $where[] = 'GREATEST(COALESCE(v.ano_chassi, 0), COALESCE(v.ano_carroceria, 0)) >= ?';
    $params[] = $a;
}
$faixas = faixas_preco();
if (isset($faixas[get('preco')])) {
    $f = $faixas[get('preco')];
    if ($f[1] !== null) {
        $where[] = 'v.preco >= ?';
        $params[] = $f[1];
    }
    if ($f[2] !== null) {
        $where[] = 'v.preco <= ?';
        $params[] = $f[2];
    }
}
if (($b = get('busca')) !== '') {
    $where[] = '(v.titulo LIKE ? OR v.caracteristicas LIKE ?)';
    array_push($params, "%$b%", "%$b%");
}

$ordens = [
    'recentes'    => ['Mais recentes', 'v.ordem, v.id DESC'],
    'menor-preco' => ['Menor preço', 'v.preco IS NULL, v.preco ASC'],
    'maior-preco' => ['Maior preço', 'v.preco DESC'],
    'mais-novo'   => ['Ano mais novo', 'GREATEST(COALESCE(v.ano_chassi,0), COALESCE(v.ano_carroceria,0)) DESC, v.id DESC'],
];
$ordem = isset($ordens[get('ordem')]) ? get('ordem') : 'recentes';

$w = 'WHERE ' . implode(' AND ', $where);
$total = (int)valor("SELECT COUNT(*) FROM veiculos v $w", $params);
$porPagina = 12;
$paginas = max(1, (int)ceil($total / $porPagina));
$pag = min($paginas, max(1, (int)get('pagina', 1)));
$lista = linhas(sql_veiculos() . " $w ORDER BY " . $ordens[$ordem][1] . ' LIMIT ' . (($pag - 1) * $porPagina) . ", $porPagina", $params);

function link_pagina($n)
{
    $q = $_GET;
    $q['pagina'] = $n;
    return url('veiculos.php?' . http_build_query($q));
}

$titulo = $tipoNome !== '' ? 'Ônibus ' . $tipoNome : 'Veículos à venda';
$descricao = 'Veja os ' . $total . ' ônibus à venda na ASA: rodoviários, urbanos e micro-ônibus seminovos, com fotos, ficha técnica e preço.';
$pagina = 'veiculos';
$busca_titulo = 'Filtrar veículos';
require __DIR__ . '/inc/partes/topo.php';
?>
<section class="pagina-topo">
  <div class="container">
    <h1><?= h($titulo) ?></h1>
    <p>Ônibus seminovos do Grupo 1001 e de outras empresas, com procedência.</p>
  </div>
</section>

<div class="container"><?php include __DIR__ . '/inc/partes/busca.php'; ?></div>

<section class="secao">
  <div class="container">
    <nav class="abas-tipo" aria-label="Tipos de ônibus">
      <a href="<?= h(url('veiculos.php')) ?>"<?= $t === null ? ' aria-current="page"' : '' ?>>Todos</a>
      <?php foreach (opcoes('tipos') as $o): ?>
        <a href="<?= h(url('veiculos.php?tipo=' . $o['id'])) ?>"<?= $t === (int)$o['id'] ? ' aria-current="page"' : '' ?>><?= h($o['nome']) ?></a>
      <?php endforeach; ?>
    </nav>

    <div class="resultado-info">
      <span><?= $total === 1 ? '1 veículo encontrado' : $total . ' veículos encontrados' ?></span>
      <form method="get" data-auto>
        <?php foreach ($_GET as $k => $v): if (in_array($k, ['ordem', 'pagina'], true) || is_array($v)) continue; ?>
          <input type="hidden" name="<?= h($k) ?>" value="<?= h($v) ?>">
        <?php endforeach; ?>
        <label class="campo" style="display:flex;align-items:center;gap:8px">Ordenar por
          <select name="ordem" style="margin:0;width:auto">
            <?php foreach ($ordens as $k => $o): ?><option value="<?= $k ?>"<?= $ordem === $k ? ' selected' : '' ?>><?= h($o[0]) ?></option><?php endforeach; ?>
          </select>
        </label>
        <noscript><button class="botao botao-pequeno" type="submit">Ordenar</button></noscript>
      </form>
    </div>

    <?php if (!$lista): ?>
      <div class="vazio">
        <p><strong>Nenhum veículo com esses filtros.</strong></p>
        <p>Tente outros filtros ou <a href="<?= h(url('procurados.php#formulario')) ?>">publique o ônibus que você procura</a>.</p>
      </div>
    <?php else: ?>
      <div class="cards"><?php foreach ($lista as $v) echo card_veiculo($v); ?></div>
    <?php endif; ?>

    <?php if ($paginas > 1): ?>
      <nav class="paginacao" aria-label="Páginas">
        <?php for ($i = 1; $i <= $paginas; $i++): ?>
          <?php if ($i === $pag): ?><span aria-current="page"><?= $i ?></span><?php else: ?><a href="<?= h(link_pagina($i)) ?>"><?= $i ?></a><?php endif; ?>
        <?php endfor; ?>
      </nav>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/inc/partes/rodape.php'; ?>
