<?php
require __DIR__ . '/inc/inicio.php';
$titulo = 'Banners';
$menu = 'site';
$pasta = UPLOADS_DIR . '/banners';
$url = UPLOADS_URL . '/banners/';

if (e_post()) {
    $acao = post('acao');
    $id = (int)post('id');
    try {
        if ($acao === 'salvar') {
            $link = post('link');
            if ($link !== '' && !preg_match('~^(https?://|/)~i', $link)) {
                $link = 'https://' . $link;
            }
            $arqs = lista_uploads('imagem');
            $img = $arqs ? salvar_imagem($arqs[0], $pasta, 'banner-', 1920, 'jpg') : null;
            if ($id) {
                $antigo = linha('SELECT imagem FROM banners WHERE id = ?', [$id]);
                q('UPDATE banners SET titulo = ?, link = ?, ordem = ?, ativo = ? WHERE id = ?', [post('titulo'), $link, (int)post('ordem'), post('ativo') ? 1 : 0, $id]);
                if ($img) {
                    q('UPDATE banners SET imagem = ? WHERE id = ?', [$img, $id]);
                    if ($antigo) {
                        apagar_arquivo($pasta, $antigo['imagem']);
                    }
                }
            } else {
                if (!$img) {
                    throw new RuntimeException('Escolha a imagem do banner.');
                }
                q('INSERT INTO banners (titulo, imagem, link, ordem, ativo) VALUES (?, ?, ?, ?, ?)', [post('titulo'), $img, $link, (int)post('ordem'), post('ativo') ? 1 : 0]);
            }
            aviso('ok', 'Banner salvo.');
        } elseif ($acao === 'excluir') {
            $b = linha('SELECT imagem FROM banners WHERE id = ?', [$id]);
            if ($b) {
                apagar_arquivo($pasta, $b['imagem']);
                q('DELETE FROM banners WHERE id = ?', [$id]);
                aviso('ok', 'Banner excluído.');
            }
        }
    } catch (Exception $e) {
        aviso('erro', $e->getMessage());
    }
    redirecionar('banners.php');
}

$banners = linhas('SELECT * FROM banners ORDER BY ordem, id');
$ed = (int)get('editar');
$atual = $ed ? linha('SELECT * FROM banners WHERE id = ?', [$ed]) : null;
require __DIR__ . '/inc/topo.php';
?>
<div class="cabecalho"><h1>Banners da página inicial</h1></div>

<form method="post" enctype="multipart/form-data" class="form cartao">
  <?= csrf_campo() ?><input type="hidden" name="acao" value="salvar"><input type="hidden" name="id" value="<?= $atual ? (int)$atual['id'] : 0 ?>">
  <h2><?= $atual ? 'Editar banner' : 'Novo banner' ?></h2>
  <div class="form-colunas">
    <label>Título (texto alternativo)<input type="text" name="titulo" value="<?= h($atual['titulo'] ?? '') ?>" maxlength="150"></label>
    <label>Link ao clicar (opcional)<input type="text" name="link" value="<?= h($atual['link'] ?? '') ?>" placeholder="https://…"></label>
    <label>Ordem<input type="number" name="ordem" value="<?= (int)($atual['ordem'] ?? 0) ?>"></label>
    <label class="check" style="align-self:center"><input type="checkbox" name="ativo" value="1"<?= !$atual || $atual['ativo'] ? ' checked' : '' ?>> Mostrar no site</label>
  </div>
  <label>Imagem<?= $atual ? ' (envie só se quiser trocar)' : ' *' ?><input type="file" name="imagem" accept="image/jpeg,image/png,image/webp"<?= $atual ? '' : ' required' ?>>
    <span class="dica">Tamanho ideal: 1920 × 600 pixels.</span></label>
  <div class="acoes">
    <button class="botao botao-primario" type="submit">Salvar</button>
    <?php if ($atual): ?><a class="botao" href="banners.php">Cancelar</a><?php endif; ?>
  </div>
</form>

<div class="tabela-box">
<?php if (!$banners): ?><div class="vazio">Nenhum banner cadastrado.</div><?php else: ?>
<table class="tabela">
  <tr><th>Imagem</th><th>Título</th><th>Ordem</th><th>No site</th><th>Ações</th></tr>
  <?php foreach ($banners as $b): ?>
  <tr>
    <td><img src="<?= h($url . rawurlencode($b['imagem'])) ?>" alt="" style="width:220px;height:auto;border-radius:6px;display:block"></td>
    <td><?= h($b['titulo']) ?><?= $b['link'] ? '<br><span class="muted">' . h($b['link']) . '</span>' : '' ?></td>
    <td><?= (int)$b['ordem'] ?></td>
    <td><?= $b['ativo'] ? 'Sim' : 'Não' ?></td>
    <td><div class="acoes">
      <a class="botao botao-pequeno" href="banners.php?editar=<?= $b['id'] ?>">Editar</a>
      <form class="inline" method="post" data-confirmar="Excluir este banner?"><?= csrf_campo() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?= $b['id'] ?>"><button class="botao botao-pequeno botao-perigo" type="submit">Excluir</button></form>
    </div></td>
  </tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>
</div>
<?php require __DIR__ . '/inc/rodape.php'; ?>
