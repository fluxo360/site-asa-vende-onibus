<?php
require __DIR__ . '/inc/inicio.php';
$titulo = 'Painel';
$menu = 'painel';

$disp = (int)valor("SELECT COUNT(*) FROM veiculos WHERE status <> 'vendido'");
$vendidos = (int)valor("SELECT COUNT(*) FROM veiculos WHERE status = 'vendido'");
$destaques = (int)valor("SELECT COUNT(*) FROM veiculos WHERE destaque = 1 AND status <> 'vendido'");
$semFoto = (int)valor("SELECT COUNT(*) FROM veiculos v WHERE status <> 'vendido' AND NOT EXISTS (SELECT 1 FROM veiculo_fotos f WHERE f.veiculo_id = v.id)");
$naoLidos = (int)valor('SELECT COUNT(*) FROM contatos WHERE lido = 0');
$pendentes = (int)valor("SELECT COUNT(*) FROM procurados WHERE status = 'pendente'");
$ultimos = linhas('SELECT id, origem, nome, assunto, criado_em, lido FROM contatos ORDER BY criado_em DESC LIMIT 6');
$origens = origens_contato();

require __DIR__ . '/inc/topo.php';
?>
<div class="cabecalho">
  <h1>Olá, <?= h(usuario_logado()['nome']) ?></h1>
  <a class="botao botao-primario" href="veiculo.php">+ Adicionar veículo</a>
</div>

<?php if ($destaques < 4): ?>
  <div class="aviso aviso-alerta">Há <?= $destaques ?> veículo(s) em destaque. A página inicial mostra 4: <a href="veiculos.php">marque mais destaques</a>.</div>
<?php endif; ?>
<?php if ($semFoto): ?>
  <div class="aviso aviso-info"><?= $semFoto ?> veículo(s) à venda estão sem foto. <a href="veiculos.php?sem_foto=1">Ver quais</a>.</div>
<?php endif; ?>

<div class="grade">
  <a class="cartao" href="veiculos.php" style="text-decoration:none"><div class="numero"><?= $disp ?></div><div class="numero-legenda">veículos à venda</div></a>
  <a class="cartao" href="veiculos.php?status=vendido" style="text-decoration:none"><div class="numero"><?= $vendidos ?></div><div class="numero-legenda">marcados como vendidos</div></a>
  <a class="cartao" href="contatos.php?lido=0" style="text-decoration:none"><div class="numero"><?= $naoLidos ?></div><div class="numero-legenda">contatos não lidos</div></a>
  <a class="cartao" href="procurados.php?status=pendente" style="text-decoration:none"><div class="numero"><?= $pendentes ?></div><div class="numero-legenda">pedidos de ônibus aguardando aprovação</div></a>
</div>

<div class="cartao">
  <h2>Últimos contatos</h2>
  <?php if (!$ultimos): ?>
    <p class="muted">Nenhum contato recebido ainda.</p>
  <?php else: ?>
    <div class="tabela-box"><table class="tabela">
      <tr><th>Data</th><th>Origem</th><th>Nome</th><th>Assunto</th></tr>
      <?php foreach ($ultimos as $c): ?>
        <tr class="<?= $c['lido'] ? '' : 'nao-lido' ?>">
          <td><?= h(data_br($c['criado_em'])) ?></td>
          <td><?= h($origens[$c['origem']] ?? $c['origem']) ?></td>
          <td><a href="contatos.php?ver=<?= (int)$c['id'] ?>"><?= h($c['nome']) ?></a></td>
          <td><?= h($c['assunto']) ?></td>
        </tr>
      <?php endforeach; ?>
    </table></div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/inc/rodape.php'; ?>
