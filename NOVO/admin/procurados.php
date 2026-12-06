<?php
require __DIR__ . '/inc/inicio.php';
$titulo = 'Ônibus Procurado';
$menu = 'procurados';
$sts = status_procurado();

if (e_post()) {
    $acao = post('acao');
    $id = (int)post('id');
    if ($acao === 'status' && isset($sts[post('status')])) {
        q('UPDATE procurados SET status = ? WHERE id = ?', [post('status'), $id]);
        aviso('ok', 'Situação alterada para "' . $sts[post('status')] . '".');
    } elseif ($acao === 'excluir') {
        q('DELETE FROM procurados WHERE id = ?', [$id]);
        aviso('ok', 'Pedido excluído.');
        redirecionar('procurados.php');
    } elseif ($acao === 'salvar') {
        $d = [post('nome'), post('empresa'), post('email'), post('telefone'), post('cidade'), int_ou_null(post('tipo_id')),
              int_ou_null(post('ano_minimo')), preco_db(post('preco_maximo')), post('descricao'),
              isset($sts[post('status')]) ? post('status') : 'pendente'];
        if (post('nome') === '' || post('descricao') === '') {
            aviso('erro', 'Preencha pelo menos o nome e o que o cliente procura.');
            redirecionar('procurados.php?ver=' . ($id ?: 'novo'));
        }
        if ($id) {
            q('UPDATE procurados SET nome=?, empresa=?, email=?, telefone=?, cidade=?, tipo_id=?, ano_minimo=?, preco_maximo=?, descricao=?, status=? WHERE id=?', array_merge($d, [$id]));
        } else {
            q('INSERT INTO procurados (nome, empresa, email, telefone, cidade, tipo_id, ano_minimo, preco_maximo, descricao, status) VALUES (?,?,?,?,?,?,?,?,?,?)', $d);
            $id = (int)db()->lastInsertId();
        }
        aviso('ok', 'Pedido salvo.');
    }
    redirecionar('procurados.php?ver=' . $id);
}

$ver = get('ver');
require __DIR__ . '/inc/topo.php';

if ($ver !== ''):
    $p = $ver === 'novo' ? null : linha('SELECT * FROM procurados WHERE id = ?', [(int)$ver]);
    if ($ver !== 'novo' && !$p) {
        echo '<div class="aviso aviso-erro">Pedido não encontrado.</div>';
        require __DIR__ . '/inc/rodape.php';
        exit;
    }
    $p = $p ?: ['id' => 0, 'nome' => '', 'empresa' => '', 'email' => '', 'telefone' => '', 'cidade' => '', 'tipo_id' => null,
                'ano_minimo' => null, 'preco_maximo' => null, 'descricao' => '', 'status' => 'publicado', 'criado_em' => null];
    $ofertas = $p['id'] ? linhas("SELECT * FROM contatos WHERE origem = 'oferta' AND referencia_id = ? ORDER BY criado_em DESC", [$p['id']]) : [];
?>
<div class="cabecalho">
  <h1><?= $p['id'] ? 'Pedido de ônibus' : 'Novo pedido de ônibus' ?></h1>
  <a class="botao" href="procurados.php">Voltar à lista</a>
</div>
<?php if ($p['id']): ?>
<div class="cartao">
  <p style="margin-top:0">Recebido em <?= h(data_br($p['criado_em'])) ?> · Situação: <span class="etiqueta e-<?= h($p['status']) ?>"><?= h($sts[$p['status']]) ?></span></p>
  <div class="acoes">
    <?php foreach ($sts as $k => $n): if ($k === $p['status']) continue; ?>
      <form class="inline" method="post"><?= csrf_campo() ?><input type="hidden" name="acao" value="status"><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="status" value="<?= $k ?>">
        <button class="botao<?= $k === 'publicado' ? ' botao-primario' : '' ?>" type="submit"><?= $k === 'publicado' ? 'Publicar no site' : ($k === 'encerrado' ? 'Encerrar' : 'Voltar para aprovação') ?></button></form>
    <?php endforeach; ?>
    <form class="inline" method="post" data-confirmar="Excluir este pedido?"><?= csrf_campo() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?= $p['id'] ?>">
      <button class="botao botao-perigo" type="submit">Excluir</button></form>
  </div>
  <p class="muted" style="margin-bottom:0">No site aparecem só o que o cliente procura, a cidade e a data. Nome, telefone e e-mail ficam visíveis apenas aqui.</p>
</div>
<?php endif; ?>

<form method="post" class="form cartao">
  <?= csrf_campo() ?><input type="hidden" name="acao" value="salvar"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
  <h2>Dados do cliente</h2>
  <div class="form-colunas">
    <label>Nome *<input type="text" name="nome" value="<?= h($p['nome']) ?>" required></label>
    <label>Empresa<input type="text" name="empresa" value="<?= h($p['empresa']) ?>"></label>
    <label>Telefone / WhatsApp<input type="tel" name="telefone" value="<?= h($p['telefone']) ?>"></label>
    <label>E-mail<input type="email" name="email" value="<?= h($p['email']) ?>"></label>
    <label>Cidade / UF<input type="text" name="cidade" value="<?= h($p['cidade']) ?>"></label>
  </div>
  <h2>O que procura</h2>
  <div class="form-colunas">
    <label>Tipo
      <select name="tipo_id"><option value="">Qualquer</option>
        <?php foreach (opcoes('tipos') as $o): ?><option value="<?= $o['id'] ?>"<?= (string)$p['tipo_id'] === (string)$o['id'] ? ' selected' : '' ?>><?= h($o['nome']) ?></option><?php endforeach; ?>
      </select></label>
    <label>Ano a partir de<input type="number" name="ano_minimo" value="<?= h($p['ano_minimo']) ?>" min="1960" max="<?= date('Y') + 1 ?>"></label>
    <label>Preço até (R$)<input type="text" name="preco_maximo" value="<?= $p['preco_maximo'] !== null ? h(preco_br($p['preco_maximo'], false)) : '' ?>" data-preco inputmode="numeric"></label>
    <?php if (!$p['id']): ?>
    <label>Situação<select name="status"><?php foreach ($sts as $k => $n): ?><option value="<?= $k ?>"<?= $p['status'] === $k ? ' selected' : '' ?>><?= h($n) ?></option><?php endforeach; ?></select></label>
    <?php else: ?><input type="hidden" name="status" value="<?= h($p['status']) ?>"><?php endif; ?>
  </div>
  <label>Descrição *<textarea name="descricao" required><?= h($p['descricao']) ?></textarea></label>
  <button class="botao botao-primario" type="submit">Salvar</button>
</form>

<?php if ($p['id']): ?>
<div class="cartao">
  <h2>Ofertas recebidas (<?= count($ofertas) ?>)</h2>
  <?php if (!$ofertas): ?><p class="muted">Nenhuma empresa ofereceu um ônibus para este pedido ainda.</p><?php endif; ?>
  <?php foreach ($ofertas as $o): ?>
    <div style="border-top:1px solid var(--borda);padding:12px 0">
      <strong><?= h($o['nome']) ?></strong><?= $o['empresa'] ? ' · ' . h($o['empresa']) : '' ?> · <?= h($o['telefone']) ?> · <?= h($o['email']) ?>
      <span class="muted"> — <?= h(data_br($o['criado_em'])) ?></span>
      <div class="mensagem-texto" style="margin-top:6px"><?= h($o['mensagem']) ?></div>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php else:
    $status = get('status');
    $where = isset($sts[$status]) ? 'WHERE p.status = ?' : '';
    $lista = linhas("SELECT p.*, t.nome AS tipo,
        (SELECT COUNT(*) FROM contatos c WHERE c.origem = 'oferta' AND c.referencia_id = p.id) AS ofertas
        FROM procurados p LEFT JOIN tipos t ON t.id = p.tipo_id $where
        ORDER BY FIELD(p.status, 'pendente', 'publicado', 'encerrado'), p.criado_em DESC", $where ? [$status] : []);
?>
<div class="cabecalho">
  <h1>Ônibus Procurado</h1>
  <a class="botao botao-primario" href="procurados.php?ver=novo">+ Cadastrar pedido</a>
</div>
<p class="muted">Clientes publicam no site o ônibus que procuram. Os pedidos novos chegam como "Aguardando aprovação" e só aparecem no site depois que você publica.</p>
<form class="filtros" method="get">
  <label>Situação<select name="status" onchange="this.form.submit()"><option value="">Todas</option>
    <?php foreach ($sts as $k => $n): ?><option value="<?= $k ?>"<?= $status === $k ? ' selected' : '' ?>><?= h($n) ?></option><?php endforeach; ?></select></label>
  <noscript><button class="botao" type="submit">Filtrar</button></noscript>
</form>
<div class="tabela-box">
<?php if (!$lista): ?><div class="vazio">Nenhum pedido.</div><?php else: ?>
<table class="tabela">
  <tr><th>Data</th><th>Cliente</th><th>Procura</th><th>Tipo</th><th>Ofertas</th><th>Situação</th><th></th></tr>
  <?php foreach ($lista as $p): ?>
  <tr>
    <td><?= h(data_br($p['criado_em'], false)) ?></td>
    <td><?= h($p['nome']) ?><?= $p['empresa'] ? '<br><span class="muted">' . h($p['empresa']) . '</span>' : '' ?></td>
    <td><?= h(mb_strimwidth($p['descricao'], 0, 90, '…')) ?></td>
    <td><?= h($p['tipo'] ?: 'Qualquer') ?></td>
    <td><?= (int)$p['ofertas'] ?></td>
    <td><span class="etiqueta e-<?= h($p['status']) ?>"><?= h($sts[$p['status']]) ?></span></td>
    <td><a class="botao botao-pequeno" href="procurados.php?ver=<?= $p['id'] ?>">Abrir</a></td>
  </tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/inc/rodape.php'; ?>
