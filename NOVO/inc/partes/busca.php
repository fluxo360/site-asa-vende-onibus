<?php
/* Formulário de busca de veículos. $busca_titulo opcional. */
$__anos = range((int)date('Y') + 1, 1960);
?>
<form class="busca" method="get" action="<?= h(url('veiculos.php')) ?>" role="search">
  <h2><?= h($busca_titulo ?? 'Encontre seu ônibus') ?></h2>
  <div class="busca-campos">
    <label class="campo">Tipo
      <select name="tipo"><option value="">Todos</option>
        <?php foreach (opcoes('tipos') as $o): ?><option value="<?= $o['id'] ?>"<?= get('tipo') == $o['id'] ? ' selected' : '' ?>><?= h($o['nome']) ?></option><?php endforeach; ?>
      </select></label>
    <label class="campo">Chassi
      <select name="chassi"><option value="">Todos</option>
        <?php foreach (linhas('SELECT DISTINCT c.id, c.nome FROM chassis c JOIN veiculos v ON v.chassi_id = c.id AND v.status <> \'vendido\' ORDER BY c.nome') as $o): ?><option value="<?= $o['id'] ?>"<?= get('chassi') == $o['id'] ? ' selected' : '' ?>><?= h($o['nome']) ?></option><?php endforeach; ?>
      </select></label>
    <label class="campo">Carroceria
      <select name="carroceria"><option value="">Todas</option>
        <?php foreach (linhas('SELECT DISTINCT c.id, c.nome FROM carrocerias c JOIN veiculos v ON v.carroceria_id = c.id AND v.status <> \'vendido\' ORDER BY c.nome') as $o): ?><option value="<?= $o['id'] ?>"<?= get('carroceria') == $o['id'] ? ' selected' : '' ?>><?= h($o['nome']) ?></option><?php endforeach; ?>
      </select></label>
    <label class="campo">Ano a partir de
      <select name="ano"><option value="">Qualquer</option>
        <?php foreach ($__anos as $a): ?><option<?= get('ano') == $a ? ' selected' : '' ?>><?= $a ?></option><?php endforeach; ?>
      </select></label>
    <label class="campo">Faixa de preço
      <select name="preco"><option value="">Qualquer valor</option>
        <?php foreach (faixas_preco() as $k => $f): ?><option value="<?= $k ?>"<?= get('preco') === $k ? ' selected' : '' ?>><?= h($f[0]) ?></option><?php endforeach; ?>
      </select></label>
    <button class="botao botao-vermelho" type="submit">Buscar</button>
  </div>
</form>
