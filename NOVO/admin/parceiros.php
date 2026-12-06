<?php
require __DIR__ . '/inc/inicio.php';
$titulo = 'Parceiros';
$menu = 'site';
$pasta = UPLOADS_DIR . '/parceiros';
$url = UPLOADS_URL . '/parceiros/';

if (e_post()) {
    $acao = post('acao');
    $id = (int)post('id');
    try {
        if ($acao === 'salvar') {
            if (post('nome') === '') {
                throw new RuntimeException('Preencha o nome da empresa.');
            }
            $link = post('link');
            if ($link !== '' && !preg_match('~^https?://~i', $link)) {
                $link = 'https://' . $link;
            }
            $arqs = lista_uploads('logo');
            $logo = $arqs ? salvar_imagem($arqs[0], $pasta, 'parceiro-', 400, 'manter') : null;
            $dados = [post('nome'), $link, (int)post('ordem'), post('ativo') ? 1 : 0];
            if ($id) {
                $antigo = linha('SELECT logo FROM parceiros WHERE id = ?', [$id]);
                q('UPDATE parceiros SET nome = ?, link = ?, ordem = ?, ativo = ? WHERE id = ?', array_merge($dados, [$id]));
                if ($logo) {
                    q('UPDATE parceiros SET logo = ? WHERE id = ?', [$logo, $id]);
                    if ($antigo && $antigo['logo']) {
                        apagar_arquivo($pasta, $antigo['logo']);
                    }
                }
            } else {
                q('INSERT INTO parceiros (nome, link, ordem, ativo, logo) VALUES (?, ?, ?, ?, ?)', array_merge($dados, [$logo ?: '']));
            }
            aviso('ok', 'Parceiro salvo.');
        } elseif ($acao === 'excluir') {
            $p = linha('SELECT logo FROM parceiros WHERE id = ?', [$id]);
            if ($p) {
                if ($p['logo']) {
                    apagar_arquivo($pasta, $p['logo']);
                }
                q('DELETE FROM parceiros WHERE id = ?', [$id]);
                aviso('ok', 'Parceiro excluído.');
            }
        }
    } catch (Exception $e) {
        aviso('erro', $e->getMessage());
    }
    redirecionar('parceiros.php');
}

$lista = linhas('SELECT * FROM parceiros ORDER BY ordem, nome');
$ed = (int)get('editar');
$atual = $ed ? linha('SELECT * FROM parceiros WHERE id = ?', [$ed]) : null;
require __DIR__ . '/inc/topo.php';
?>
<div class="cabecalho"><h1>Empresas parceiras</h1></div>

<form method="post" enctype="multipart/form-data" class="form cartao">
  <?= csrf_campo() ?><input type="hidden" name="acao" value="salvar"><input type="hidden" name="id" value="<?= $atual ? (int)$atual['id'] : 0 ?>">
  <h2><?= $atual ? 'Editar parceiro' : 'Novo parceiro' ?></h2>
  <div class="form-colunas">
    <label>Nome *<input type="text" name="nome" value="<?= h($atual['nome'] ?? '') ?>" required maxlength="100"></label>
    <label>Site (opcional)<input type="text" name="link" value="<?= h($atual['link'] ?? '') ?>" placeholder="https://…"></label>
    <label>Ordem<input type="number" name="ordem" value="<?= (int)($atual['ordem'] ?? 0) ?>"></label>
    <label class="check" style="align-self:center"><input type="checkbox" name="ativo" value="1"<?= !$atual || $atual['ativo'] ? ' checked' : '' ?>> Mostrar no site</label>
  </div>
  <label>Logo<?= $atual && $atual['logo'] ? ' (envie só se quiser trocar)' : '' ?><input type="file" name="logo" accept="image/png,image/jpeg,image/webp">
    <span class="dica">De preferência PNG com fundo transparente.</span></label>
  <div class="acoes">
    <button class="botao botao-primario" type="submit">Salvar</button>
    <?php if ($atual): ?><a class="botao" href="parceiros.php">Cancelar</a><?php endif; ?>
  </div>
</form>

<div class="tabela-box">
<?php if (!$lista): ?><div class="vazio">Nenhum parceiro cadastrado.</div><?php else: ?>
<table class="tabela">
  <tr><th>Logo</th><th>Nome</th><th>Ordem</th><th>No site</th><th>Ações</th></tr>
  <?php foreach ($lista as $p): ?>
  <tr>
    <td><?php if ($p['logo']): ?><img src="<?= h($url . rawurlencode($p['logo'])) ?>" alt="" style="max-width:120px;max-height:60px;display:block"><?php else: ?><div class="sem-foto">sem logo</div><?php endif; ?></td>
    <td><?= h($p['nome']) ?><?= $p['link'] ? '<br><span class="muted">' . h($p['link']) . '</span>' : '' ?></td>
    <td><?= (int)$p['ordem'] ?></td>
    <td><?= $p['ativo'] ? 'Sim' : 'Não' ?></td>
    <td><div class="acoes">
      <a class="botao botao-pequeno" href="parceiros.php?editar=<?= $p['id'] ?>">Editar</a>
      <form class="inline" method="post" data-confirmar="Excluir este parceiro?"><?= csrf_campo() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="botao botao-pequeno botao-perigo" type="submit">Excluir</button></form>
    </div></td>
  </tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>
</div>
<?php require __DIR__ . '/inc/rodape.php'; ?>
