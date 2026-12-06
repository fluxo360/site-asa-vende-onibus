<?php
require __DIR__ . '/inc/inicio.php';
$menu = 'veiculos';

$id = (int)get('id');
$v = linha('SELECT id, titulo, foto_principal_id FROM veiculos WHERE id = ?', [$id]);
if (!$v) {
    aviso('erro', 'Veículo não encontrado.');
    redirecionar('veiculos.php');
}

if (e_post()) {
    $acao = post('acao');

    if ($acao === 'ordem') {
        $ids = array_map('intval', (array)($_POST['ids'] ?? []));
        $n = 0;
        foreach ($ids as $fid) {
            q('UPDATE veiculo_fotos SET ordem = ? WHERE id = ? AND veiculo_id = ?', [++$n, $fid, $id]);
        }
        header('Content-Type: application/json');
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($acao === 'enviar') {
        $ordem = (int)valor('SELECT COALESCE(MAX(ordem), 0) FROM veiculo_fotos WHERE veiculo_id = ?', [$id]);
        $ok = 0;
        foreach (lista_uploads('fotos') as $arq) {
            try {
                $f = salvar_foto_veiculo($arq);
                q("INSERT INTO veiculo_fotos (veiculo_id, arquivo_mini, arquivo_full, ordem, origem) VALUES (?, ?, ?, ?, 'novo')", [$id, $f['mini'], $f['full'], ++$ordem]);
                $ok++;
            } catch (Exception $e) {
                aviso('erro', $e->getMessage());
            }
        }
        if ($ok) {
            aviso('ok', $ok === 1 ? '1 foto enviada.' : "$ok fotos enviadas.");
        } elseif (!lista_uploads('fotos')) {
            aviso('erro', 'Nenhuma foto escolhida. Se escolheu muitas de uma vez, tente enviar em partes menores.');
        }
    }

    if ($acao === 'principal') {
        $fid = (int)post('foto');
        if (valor('SELECT id FROM veiculo_fotos WHERE id = ? AND veiculo_id = ?', [$fid, $id])) {
            q('UPDATE veiculos SET foto_principal_id = ? WHERE id = ?', [$fid, $id]);
            aviso('ok', 'Foto principal definida.');
        }
    }

    if ($acao === 'excluir') {
        $f = linha('SELECT * FROM veiculo_fotos WHERE id = ? AND veiculo_id = ?', [(int)post('foto'), $id]);
        if ($f) {
            // Fotos do site antigo ficam no servidor até a troca definitiva do site.
            if ($f['origem'] === 'novo') {
                apagar_arquivo(FOTOS_DIR, $f['arquivo_mini']);
                apagar_arquivo(FOTOS_DIR, $f['arquivo_full']);
            }
            q('DELETE FROM veiculo_fotos WHERE id = ?', [$f['id']]);
            aviso('ok', 'Foto excluída.');
        }
    }

    // Garante que a foto principal existe
    $principal = valor('SELECT foto_principal_id FROM veiculos WHERE id = ?', [$id]);
    if (!$principal || !valor('SELECT id FROM veiculo_fotos WHERE id = ? AND veiculo_id = ?', [$principal, $id])) {
        $primeira = valor('SELECT id FROM veiculo_fotos WHERE veiculo_id = ? ORDER BY ordem, id LIMIT 1', [$id]);
        q('UPDATE veiculos SET foto_principal_id = ? WHERE id = ?', [$primeira ?: null, $id]);
    }
    redirecionar('fotos.php?id=' . $id);
}

$fotos = linhas('SELECT * FROM veiculo_fotos WHERE veiculo_id = ? ORDER BY ordem, id', [$id]);
$titulo = 'Fotos';
require __DIR__ . '/inc/topo.php';
?>
<div class="cabecalho">
  <div>
    <h1>Fotos</h1>
    <p class="muted" style="margin:0"><?= h($v['titulo']) ?></p>
  </div>
  <div class="acoes">
    <a class="botao" href="veiculo.php?id=<?= $id ?>">Editar dados</a>
    <a class="botao" href="veiculos.php">Voltar à lista</a>
  </div>
</div>

<form method="post" enctype="multipart/form-data" class="cartao zona-envio">
  <?= csrf_campo() ?><input type="hidden" name="acao" value="enviar">
  <p><strong>Enviar fotos</strong> — pode escolher várias de uma vez (JPG, PNG ou WebP).</p>
  <input type="file" name="fotos[]" accept="image/jpeg,image/png,image/webp" multiple required>
  <button class="botao botao-primario" type="submit">Enviar</button>
</form>

<?php if (!$fotos): ?>
  <div class="cartao vazio">Este veículo ainda não tem fotos.</div>
<?php else: ?>
  <p class="muted">Arraste as fotos para mudar a ordem. A foto com borda amarela é a principal, que aparece na lista e nos destaques. <span id="status-ordem" role="status"></span></p>
  <div class="galeria" data-ordem-url="fotos.php?id=<?= $id ?>">
    <?php foreach ($fotos as $f): $ehPrincipal = (int)$v['foto_principal_id'] === (int)$f['id']; ?>
      <div class="foto<?= $ehPrincipal ? ' principal' : '' ?>" draggable="true" data-id="<?= $f['id'] ?>">
        <a href="<?= h(foto_url($f['arquivo_full'])) ?>" target="_blank" rel="noopener" draggable="false"><img src="<?= h(foto_url($f['arquivo_mini'])) ?>" alt="" loading="lazy"></a>
        <div class="barra">
          <?php if ($ehPrincipal): ?>
            <span class="etiqueta e-destaque">★ Principal</span>
          <?php else: ?>
            <form class="inline" method="post"><?= csrf_campo() ?><input type="hidden" name="acao" value="principal"><input type="hidden" name="foto" value="<?= $f['id'] ?>">
              <button class="botao botao-pequeno" type="submit">Tornar principal</button></form>
          <?php endif; ?>
          <form class="inline" method="post" data-confirmar="Excluir esta foto?"><?= csrf_campo() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="foto" value="<?= $f['id'] ?>">
            <button class="botao botao-pequeno botao-perigo" type="submit" aria-label="Excluir foto">Excluir</button></form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/inc/rodape.php'; ?>
