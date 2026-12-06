<?php
require __DIR__ . '/inc/inicio.php';
$titulo = 'Veículos';
$menu = 'veiculos';

if (e_post()) {
    $id = (int)post('id');
    $acao = post('acao');
    if ($acao === 'destaque') {
        q('UPDATE veiculos SET destaque = 1 - destaque WHERE id = ?', [$id]);
        aviso('ok', 'Destaque atualizado.');
    } elseif ($acao === 'excluir') {
        foreach (linhas("SELECT arquivo_mini, arquivo_full FROM veiculo_fotos WHERE veiculo_id = ? AND origem = 'novo'", [$id]) as $f) {
            apagar_arquivo(FOTOS_DIR, $f['arquivo_mini']);
            apagar_arquivo(FOTOS_DIR, $f['arquivo_full']);
        }
        q('DELETE FROM veiculos WHERE id = ?', [$id]);
        aviso('ok', 'Veículo excluído.');
    }
    redirecionar('veiculos.php' . (empty($_SERVER['QUERY_STRING']) ? '' : '?' . $_SERVER['QUERY_STRING']));
}

$where = [];
$params = [];
if (($b = get('busca')) !== '') {
    $where[] = '(v.titulo LIKE ? OR v.ref = ? OR v.caracteristicas LIKE ?)';
    array_push($params, "%$b%", $b, "%$b%");
}
if (($t = int_ou_null(get('tipo'))) !== null) {
    $where[] = 'v.tipo_id = ?';
    $params[] = $t;
}
$status = get('status');
if (isset(status_veiculo()[$status])) {
    $where[] = 'v.status = ?';
    $params[] = $status;
} elseif ($status !== 'todos') {
    $where[] = "v.status <> 'vendido'";
}
if (get('destaque')) {
    $where[] = 'v.destaque = 1';
}
if (get('sem_foto')) {
    $where[] = 'NOT EXISTS (SELECT 1 FROM veiculo_fotos f2 WHERE f2.veiculo_id = v.id)';
}

$sql = "SELECT v.*, t.nome AS tipo, c.nome AS chassi, m.nome AS motor, ca.nome AS carroceria,
          COALESCE(fp.arquivo_mini, (SELECT f.arquivo_mini FROM veiculo_fotos f WHERE f.veiculo_id = v.id ORDER BY f.ordem, f.id LIMIT 1)) AS foto,
          (SELECT COUNT(*) FROM veiculo_fotos f WHERE f.veiculo_id = v.id) AS qtd_fotos
        FROM veiculos v
        LEFT JOIN tipos t ON t.id = v.tipo_id
        LEFT JOIN chassis c ON c.id = v.chassi_id
        LEFT JOIN motores m ON m.id = v.motor_id
        LEFT JOIN carrocerias ca ON ca.id = v.carroceria_id
        LEFT JOIN veiculo_fotos fp ON fp.id = v.foto_principal_id
        " . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . "
        ORDER BY FIELD(v.status, 'disponivel', 'reservado', 'vendido'), v.ordem, v.id DESC";
$veiculos = linhas($sql, $params);
$st = status_veiculo();

require __DIR__ . '/inc/topo.php';
?>
<div class="cabecalho">
  <h1>Veículos</h1>
  <a class="botao botao-primario" href="veiculo.php">+ Adicionar veículo</a>
</div>

<form class="filtros" method="get">
  <label>Buscar<input type="text" name="busca" value="<?= h(get('busca')) ?>" placeholder="Título, referência…"></label>
  <label>Tipo
    <select name="tipo"><option value="">Todos</option>
      <?php foreach (opcoes('tipos') as $o): ?><option value="<?= $o['id'] ?>"<?= get('tipo') == $o['id'] ? ' selected' : '' ?>><?= h($o['nome']) ?></option><?php endforeach; ?>
    </select>
  </label>
  <label>Situação
    <select name="status">
      <option value="">À venda (disponível e reservado)</option>
      <?php foreach ($st as $k => $n): ?><option value="<?= $k ?>"<?= $status === $k ? ' selected' : '' ?>><?= h($n) ?></option><?php endforeach; ?>
      <option value="todos"<?= $status === 'todos' ? ' selected' : '' ?>>Todos</option>
    </select>
  </label>
  <button class="botao" type="submit">Filtrar</button>
  <?php if ($_GET): ?><a class="botao" href="veiculos.php">Limpar</a><?php endif; ?>
</form>

<div class="tabela-box">
<?php if (!$veiculos): ?>
  <div class="vazio">Nenhum veículo encontrado.</div>
<?php else: ?>
<table class="tabela">
  <tr><th>Foto</th><th>Ref.</th><th>Veículo</th><th>Tipo</th><th>Anos</th><th>Lugares</th><th>Preço</th><th>Situação</th><th>Ações</th></tr>
  <?php foreach ($veiculos as $v): ?>
  <tr>
    <td>
      <?php if ($v['foto']): ?><img class="miniatura" src="<?= h(foto_url($v['foto'])) ?>" alt="" loading="lazy">
      <?php else: ?><div class="sem-foto">sem foto</div><?php endif; ?>
    </td>
    <td><?= h($v['ref']) ?></td>
    <td>
      <strong><?= h($v['titulo']) ?></strong><br>
      <span class="muted"><?= h(trim($v['chassi'] . ' · ' . $v['motor'] . ' · ' . $v['carroceria'], ' ·')) ?></span>
    </td>
    <td><?= h($v['tipo']) ?></td>
    <td><?= h($v['ano_chassi']) ?>/<?= h($v['ano_carroceria']) ?></td>
    <td><?= h($v['lotacao']) ?></td>
    <td style="white-space:nowrap"><?= h(preco_br($v['preco'])) ?></td>
    <td>
      <span class="etiqueta e-<?= h($v['status']) ?>"><?= h($st[$v['status']]) ?></span>
      <?php if ($v['destaque']): ?><br><span class="etiqueta e-destaque">★ Destaque</span><?php endif; ?>
    </td>
    <td>
      <div class="acoes">
        <a class="botao botao-pequeno" href="veiculo.php?id=<?= $v['id'] ?>">Editar</a>
        <a class="botao botao-pequeno" href="fotos.php?id=<?= $v['id'] ?>">Fotos (<?= (int)$v['qtd_fotos'] ?>)</a>
        <form class="inline" method="post"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= $v['id'] ?>"><input type="hidden" name="acao" value="destaque">
          <button class="botao botao-pequeno" type="submit"><?= $v['destaque'] ? 'Tirar destaque' : '★ Destacar' ?></button></form>
        <form class="inline" method="post" data-confirmar="Excluir este veículo e todas as fotos dele? Isso não pode ser desfeito."><?= csrf_campo() ?><input type="hidden" name="id" value="<?= $v['id'] ?>"><input type="hidden" name="acao" value="excluir">
          <button class="botao botao-pequeno botao-perigo" type="submit">Excluir</button></form>
      </div>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>
</div>
<p class="muted">Dica: para tirar um ônibus do site sem perder o cadastro, edite e marque como <strong>Vendido</strong>.</p>
<?php require __DIR__ . '/inc/rodape.php'; ?>
