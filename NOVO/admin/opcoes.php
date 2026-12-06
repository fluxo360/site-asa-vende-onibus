<?php
require __DIR__ . '/inc/inicio.php';
$menu = 'opcoes';

$tabs = tabelas_opcoes();
$t = get('t');
if (!isset($tabs[$t])) {
    redirecionar('opcoes.php?t=tipos');
}
$cfg = $tabs[$t];
$coluna = $cfg['coluna'];
$titulo = $cfg['titulo'];
$volta = 'opcoes.php?t=' . $t;

if (e_post()) {
    $acao = post('acao');
    $nome = post('nome');
    $id = (int)post('id');

    if (($acao === 'adicionar' || $acao === 'salvar') && $nome === '') {
        aviso('erro', 'Preencha o nome.');
    } elseif ($acao === 'adicionar') {
        if (valor("SELECT id FROM $t WHERE nome = ?", [$nome])) {
            aviso('erro', "\"$nome\" já existe.");
        } else {
            if ($t === 'tipos') {
                q('INSERT INTO tipos (nome, ordem) VALUES (?, ?)', [$nome, (int)post('ordem')]);
            } else {
                q("INSERT INTO $t (nome) VALUES (?)", [$nome]);
            }
            aviso('ok', "\"$nome\" adicionado.");
        }
    } elseif ($acao === 'salvar') {
        if (valor("SELECT id FROM $t WHERE nome = ? AND id <> ?", [$nome, $id])) {
            aviso('erro', "Já existe outro item com o nome \"$nome\".");
        } else {
            if ($t === 'tipos') {
                q('UPDATE tipos SET nome = ?, ordem = ? WHERE id = ?', [$nome, (int)post('ordem'), $id]);
            } else {
                q("UPDATE $t SET nome = ? WHERE id = ?", [$nome, $id]);
            }
            aviso('ok', 'Alteração salva.');
        }
    } elseif ($acao === 'excluir') {
        $uso = (int)valor("SELECT COUNT(*) FROM veiculos WHERE $coluna = ?", [$id]);
        if ($t === 'tipos') {
            $uso += (int)valor('SELECT COUNT(*) FROM procurados WHERE tipo_id = ?', [$id]);
        }
        if ($uso) {
            aviso('erro', "Não dá para excluir: está em uso em $uso cadastro(s). Troque nos veículos primeiro.");
        } else {
            q("DELETE FROM $t WHERE id = ?", [$id]);
            aviso('ok', 'Item excluído.');
        }
    }
    redirecionar($volta);
}

$itens = linhas("SELECT o.*, (SELECT COUNT(*) FROM veiculos v WHERE v.$coluna = o.id) AS uso FROM $t o ORDER BY " . ($t === 'tipos' ? 'o.ordem, o.nome' : 'o.nome'));
$editar = (int)get('editar');

// nomes repetidos (ignorando maiúsculas e espaços)
$contagem = [];
foreach ($itens as $i) {
    $k = mb_strtolower(preg_replace('/\s+/', '', $i['nome']));
    $contagem[$k] = ($contagem[$k] ?? 0) + 1;
}

require __DIR__ . '/inc/topo.php';
?>
<div class="cabecalho">
  <h1><?= h($cfg['titulo']) ?></h1>
  <div class="acoes">
    <?php foreach ($tabs as $k => $o): ?>
      <a class="botao<?= $k === $t ? ' botao-primario' : '' ?>" href="opcoes.php?t=<?= $k ?>"><?= h($o['titulo']) ?></a>
    <?php endforeach; ?>
  </div>
</div>

<form method="post" class="form cartao filtros">
  <?= csrf_campo() ?><input type="hidden" name="acao" value="adicionar">
  <label style="flex:1;margin:0">Novo <?= h($cfg['singular']) ?><input type="text" name="nome" required maxlength="60"></label>
  <?php if ($t === 'tipos'): ?><label style="margin:0">Ordem<input type="number" name="ordem" value="0" style="width:90px;min-width:0"></label><?php endif; ?>
  <button class="botao botao-primario" type="submit">Adicionar</button>
</form>

<div class="tabela-box">
<table class="tabela">
  <tr><th>Nome</th><?php if ($t === 'tipos'): ?><th>Ordem</th><?php endif; ?><th>Usado em</th><th>Ações</th></tr>
  <?php foreach ($itens as $i): $rep = $contagem[mb_strtolower(preg_replace('/\s+/', '', $i['nome']))] > 1; ?>
  <tr>
    <?php if ($editar === (int)$i['id']): ?>
      <td colspan="<?= $t === 'tipos' ? 4 : 3 ?>">
        <form method="post" class="filtros" style="margin:0">
          <?= csrf_campo() ?><input type="hidden" name="acao" value="salvar"><input type="hidden" name="id" value="<?= $i['id'] ?>">
          <input type="text" name="nome" value="<?= h($i['nome']) ?>" required maxlength="60" aria-label="Nome">
          <?php if ($t === 'tipos'): ?><input type="number" name="ordem" value="<?= (int)$i['ordem'] ?>" style="width:90px;min-width:0" aria-label="Ordem"><?php endif; ?>
          <button class="botao botao-primario botao-pequeno" type="submit">Salvar</button>
          <a class="botao botao-pequeno" href="<?= h($volta) ?>">Cancelar</a>
        </form>
      </td>
    <?php else: ?>
      <td><?= h($i['nome']) ?><?php if ($rep): ?> <span class="etiqueta e-pendente">repetido</span><?php endif; ?></td>
      <?php if ($t === 'tipos'): ?><td><?= (int)$i['ordem'] ?></td><?php endif; ?>
      <td><?= $i['uso'] ? '<a href="veiculos.php?status=todos' . ($t === 'tipos' ? '&tipo=' . $i['id'] : '') . '">' . (int)$i['uso'] . ' veículo(s)</a>' : '<span class="muted">nenhum</span>' ?></td>
      <td><div class="acoes">
        <a class="botao botao-pequeno" href="<?= h($volta) ?>&editar=<?= $i['id'] ?>">Editar</a>
        <?php if (!$i['uso']): ?>
        <form class="inline" method="post" data-confirmar="Excluir &quot;<?= h($i['nome']) ?>&quot;?"><?= csrf_campo() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?= $i['id'] ?>">
          <button class="botao botao-pequeno botao-perigo" type="submit">Excluir</button></form>
        <?php endif; ?>
      </div></td>
    <?php endif; ?>
  </tr>
  <?php endforeach; ?>
</table>
</div>
<p class="muted">Só dá para excluir itens que nenhum veículo usa. Os marcados como "repetido" têm o mesmo nome de outro item.</p>
<?php require __DIR__ . '/inc/rodape.php'; ?>
