<?php
require __DIR__ . '/inc/inicio.php';
$titulo = 'Contatos recebidos';
$menu = 'contatos';
$origens = origens_contato();

if (e_post()) {
    $id = (int)post('id');
    $acao = post('acao');
    if ($acao === 'excluir') {
        q('DELETE FROM contatos WHERE id = ?', [$id]);
        aviso('ok', 'Contato excluído.');
        redirecionar('contatos.php');
    }
    if ($acao === 'nao_lido') {
        q('UPDATE contatos SET lido = 0 WHERE id = ?', [$id]);
        aviso('ok', 'Marcado como não lido.');
        redirecionar('contatos.php');
    }
    if ($acao === 'todos_lidos') {
        q('UPDATE contatos SET lido = 1');
        aviso('ok', 'Todos marcados como lidos.');
        redirecionar('contatos.php');
    }
}

$where = [];
$params = [];
$origem = get('origem');
if (isset($origens[$origem])) {
    $where[] = 'origem = ?';
    $params[] = $origem;
}
if (get('lido') === '0') {
    $where[] = 'lido = 0';
}
if (($b = get('busca')) !== '') {
    $where[] = '(nome LIKE ? OR email LIKE ? OR empresa LIKE ? OR telefone LIKE ?)';
    array_push($params, "%$b%", "%$b%", "%$b%", "%$b%");
}
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Exportar para Excel (CSV)
if (get('exportar')) {
    $lista = linhas("SELECT * FROM contatos $w ORDER BY criado_em DESC", $params);
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="contatos-asa-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Data', 'Origem', 'Nome', 'Empresa', 'E-mail', 'Telefone', 'Cidade', 'Assunto', 'Mensagem'], ';');
    foreach ($lista as $c) {
        $linha = [data_br($c['criado_em']), $origens[$c['origem']] ?? $c['origem'], $c['nome'], $c['empresa'], $c['email'], $c['telefone'], $c['cidade'], $c['assunto'], $c['mensagem']];
        // evita que o Excel interprete texto como fórmula
        $linha = array_map(function ($v) { return preg_match('/^[=+\-@]/', (string)$v) ? "'" . $v : $v; }, $linha);
        fputcsv($out, $linha, ';');
    }
    fclose($out);
    exit;
}

$ver = (int)get('ver');
if ($ver > 0) {
    $c = linha('SELECT * FROM contatos WHERE id = ?', [$ver]);
    if ($c && !$c['lido']) {
        q('UPDATE contatos SET lido = 1 WHERE id = ?', [$ver]);
    }
}
require __DIR__ . '/inc/topo.php';

if ($ver > 0):
?>
<div class="cabecalho"><h1>Contato</h1><a class="botao" href="contatos.php">Voltar à lista</a></div>
<?php if (!$c): ?>
  <div class="aviso aviso-erro">Contato não encontrado.</div>
<?php else:
    $ref = '';
    if ($c['origem'] === 'interesse' && $c['referencia_id']) {
        $rv = linha('SELECT id, titulo FROM veiculos WHERE id = ?', [$c['referencia_id']]);
        $ref = $rv ? '<a href="veiculo.php?id=' . $rv['id'] . '">' . h($rv['titulo']) . '</a>' : '';
    } elseif ($c['origem'] === 'oferta' && $c['referencia_id']) {
        $ref = '<a href="procurados.php?ver=' . (int)$c['referencia_id'] . '">Ver o pedido</a>';
    }
    $zap = preg_replace('/\D/', '', $c['telefone']);
    if ($zap && strlen($zap) <= 11) {
        $zap = '55' . $zap;
    }
?>
<div class="cartao">
  <p class="muted" style="margin-top:0"><?= h(data_br($c['criado_em'])) ?> · <?= h($origens[$c['origem']] ?? $c['origem']) ?><?= $ref ? ' · ' . $ref : '' ?></p>
  <h2><?= h($c['nome']) ?><?= $c['empresa'] ? ' · ' . h($c['empresa']) : '' ?></h2>
  <p>
    <?php if ($c['telefone']): ?>Telefone: <strong><?= h($c['telefone']) ?></strong><?php if ($zap): ?> · <a href="https://wa.me/<?= h($zap) ?>" target="_blank" rel="noopener">Abrir no WhatsApp</a><?php endif; ?><br><?php endif; ?>
    <?php if ($c['email']): ?>E-mail: <a href="mailto:<?= h($c['email']) ?>"><?= h($c['email']) ?></a><br><?php endif; ?>
    <?php if ($c['cidade']): ?>Cidade: <?= h($c['cidade']) ?><br><?php endif; ?>
    <?php if ($c['assunto']): ?>Assunto: <?= h($c['assunto']) ?><?php endif; ?>
  </p>
  <?php if ($c['mensagem']): ?><div class="mensagem-texto"><?= h($c['mensagem']) ?></div><?php endif; ?>
  <div class="acoes" style="margin-top:16px">
    <form class="inline" method="post"><?= csrf_campo() ?><input type="hidden" name="acao" value="nao_lido"><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="botao" type="submit">Marcar como não lido</button></form>
    <form class="inline" method="post" data-confirmar="Excluir este contato?"><?= csrf_campo() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="botao botao-perigo" type="submit">Excluir</button></form>
  </div>
</div>
<?php endif; ?>

<?php else:
    $lista = linhas("SELECT * FROM contatos $w ORDER BY criado_em DESC LIMIT 500", $params);
    $qs = http_build_query(array_filter(['origem' => $origem, 'lido' => get('lido'), 'busca' => get('busca')], 'strlen'));
?>
<div class="cabecalho">
  <h1>Contatos recebidos</h1>
  <div class="acoes">
    <a class="botao" href="contatos.php?<?= h($qs) ?>&amp;exportar=1">Exportar para Excel</a>
    <form class="inline" method="post"><?= csrf_campo() ?><input type="hidden" name="acao" value="todos_lidos"><button class="botao" type="submit">Marcar todos como lidos</button></form>
  </div>
</div>
<form class="filtros" method="get">
  <label>Buscar<input type="text" name="busca" value="<?= h(get('busca')) ?>" placeholder="Nome, e-mail, telefone…"></label>
  <label>Origem<select name="origem"><option value="">Todas</option>
    <?php foreach ($origens as $k => $n): ?><option value="<?= $k ?>"<?= $origem === $k ? ' selected' : '' ?>><?= h($n) ?></option><?php endforeach; ?></select></label>
  <label class="check" style="margin-bottom:8px"><input type="checkbox" name="lido" value="0"<?= get('lido') === '0' ? ' checked' : '' ?>> Só não lidos</label>
  <button class="botao" type="submit">Filtrar</button>
</form>
<div class="tabela-box">
<?php if (!$lista): ?><div class="vazio">Nenhum contato encontrado.</div><?php else: ?>
<table class="tabela">
  <tr><th>Data</th><th>Origem</th><th>Nome</th><th>Telefone</th><th>E-mail</th><th>Assunto</th></tr>
  <?php foreach ($lista as $c): ?>
  <tr class="<?= $c['lido'] ? '' : 'nao-lido' ?>">
    <td style="white-space:nowrap"><?= h(data_br($c['criado_em'])) ?></td>
    <td><?= h($origens[$c['origem']] ?? $c['origem']) ?></td>
    <td><a href="contatos.php?ver=<?= $c['id'] ?>"><?= h($c['nome'] ?: '(sem nome)') ?></a><?= $c['lido'] ? '' : ' <span class="etiqueta e-pendente">novo</span>' ?></td>
    <td><?= h($c['telefone']) ?></td>
    <td><?= h($c['email']) ?></td>
    <td><?= h(mb_strimwidth($c['assunto'], 0, 60, '…')) ?></td>
  </tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>
</div>
<p class="muted">Aqui chegam as mensagens do Fale Conosco, os pedidos para receber novidades, o interesse em um veículo e as ofertas para ônibus procurados.</p>
<?php endif; ?>
<?php require __DIR__ . '/inc/rodape.php'; ?>
