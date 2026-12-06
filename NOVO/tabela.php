<?php
require_once __DIR__ . '/inc/site.php';

$veiculos = linhas(sql_veiculos() . " WHERE v.status <> 'vendido' ORDER BY v.preco IS NULL, v.preco ASC");
$tipos = opcoes('tipos');
$grupos = [];
foreach ($tipos as $t) {
    $grupos[$t['id']] = ['nome' => $t['nome'], 'itens' => []];
}
$grupos[0] = ['nome' => 'Outros', 'itens' => []];
foreach ($veiculos as $v) {
    $k = isset($grupos[$v['tipo_id']]) ? $v['tipo_id'] : 0;
    $grupos[$k]['itens'][] = $v;
}
$atualizado = valor("SELECT MAX(atualizado_em) FROM veiculos WHERE status <> 'vendido'");

$titulo = 'Tabela de Preços';
$descricao = 'Tabela de preços dos ônibus seminovos à venda na ASA: rodoviários, urbanos e micro-ônibus, com ano, motor, carroceria e lotação.';
$pagina = 'tabela';
require __DIR__ . '/inc/partes/topo.php';
?>
<section class="pagina-topo">
  <div class="container">
    <h1>Tabela de Preços</h1>
    <p><?= count($veiculos) ?> veículos à venda<?= $atualizado ? ' · atualizada em ' . h(data_br($atualizado, false)) : '' ?></p>
  </div>
</section>

<section class="secao">
  <div class="container">
    <div class="resultado-info">
      <label class="campo" style="display:flex;align-items:center;gap:8px">Ordenar por
        <select id="ordem-tabela" style="margin:0;width:auto">
          <option value="preco">Menor preço</option>
          <option value="preco-desc">Maior preço</option>
          <option value="ano-desc">Ano mais novo</option>
          <option value="lot-desc">Mais lugares</option>
        </select>
      </label>
      <button type="button" class="botao botao-contorno botao-pequeno" onclick="window.print()">Imprimir tabela</button>
    </div>

    <?php foreach ($grupos as $g): if (!$g['itens']) continue; ?>
    <div class="tabela-box">
      <table class="tabela">
        <caption><?= h($g['nome']) ?> (<?= count($g['itens']) ?>)</caption>
        <thead>
          <tr>
            <th scope="col">Ref.</th><th scope="col">Veículo</th><th scope="col">Chassi</th><th scope="col">Ano do chassi</th>
            <th scope="col">Motor</th><th scope="col">Carroceria</th><th scope="col">Ano da carroceria</th>
            <th scope="col">Lugares</th><th scope="col" class="num">Preço</th><th scope="col">Fotos</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($g['itens'] as $v): $ano = max((int)$v['ano_chassi'], (int)$v['ano_carroceria']); ?>
          <tr data-preco="<?= $v['preco'] !== null ? (float)$v['preco'] : 999999999 ?>" data-ano="<?= $ano ?>" data-lot="<?= (int)$v['lotacao'] ?>">
            <td><?= h($v['ref']) ?></td>
            <td><a href="<?= h(url('veiculo.php?id=' . $v['id'])) ?>"><?= h($v['titulo']) ?></a><?= $v['status'] === 'reservado' ? ' <span class="selo-reservado" style="position:static">Reservado</span>' : '' ?></td>
            <td><?= h($v['chassi']) ?></td>
            <td><?= h($v['ano_chassi']) ?></td>
            <td><?= h($v['motor']) ?></td>
            <td><?= h($v['carroceria']) ?></td>
            <td><?= h($v['ano_carroceria']) ?></td>
            <td><?= h($v['lotacao']) ?></td>
            <td class="num"><strong class="preco"><?= h(preco_br($v['preco'])) ?></strong></td>
            <td><?= $v['foto_mini'] ? '<a href="' . h(url('veiculo.php?id=' . $v['id'])) . '">Ver fotos</a>' : '<span class="muted">Em breve</span>' ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endforeach; ?>

    <?php if (!$veiculos): ?><div class="vazio">Nenhum veículo à venda no momento.</div><?php endif; ?>

    <div class="caixa">
      <p style="margin:0"><?= nl2br(h(config('tabela_observacao'))) ?>
        <?php if (config('telefone1')): ?><br><strong><?= h(config('telefone1_nome')) ?>: <a href="<?= h(tel_link(config('telefone1'))) ?>"><?= h(config('telefone1')) ?></a></strong><?php endif; ?>
        <?php if (config('telefone2')): ?> · <strong><?= h(config('telefone2_nome')) ?>: <a href="<?= h(tel_link(config('telefone2'))) ?>"><?= h(config('telefone2')) ?></a></strong><?php endif; ?>
      </p>
    </div>
  </div>
</section>
<?php require __DIR__ . '/inc/partes/rodape.php'; ?>
