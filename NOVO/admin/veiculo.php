<?php
require __DIR__ . '/inc/inicio.php';
$menu = 'veiculos';

$id = (int)get('id');
$v = $id ? linha('SELECT * FROM veiculos WHERE id = ?', [$id]) : null;
if ($id && !$v) {
    aviso('erro', 'Veículo não encontrado.');
    redirecionar('veiculos.php');
}
$titulo = $v ? 'Editar veículo' : 'Adicionar veículo';
$erros = [];

if (e_post()) {
    $d = [
        'titulo'          => post('titulo'),
        'ref'             => post('ref'),
        'tipo_id'         => int_ou_null(post('tipo_id')),
        'chassi_id'       => int_ou_null(post('chassi_id')),
        'ano_chassi'      => int_ou_null(post('ano_chassi')),
        'motor_id'        => int_ou_null(post('motor_id')),
        'carroceria_id'   => int_ou_null(post('carroceria_id')),
        'ano_carroceria'  => int_ou_null(post('ano_carroceria')),
        'lotacao'         => int_ou_null(post('lotacao')),
        'preco'           => preco_db(post('preco')),
        'status'          => isset(status_veiculo()[post('status')]) ? post('status') : 'disponivel',
        'destaque'        => post('destaque') ? 1 : 0,
        'ordem'           => (int)post('ordem'),
        'caracteristicas' => post('caracteristicas'),
    ];
    if ($d['titulo'] === '') {
        $erros[] = 'Preencha o título.';
    }
    if (!$d['tipo_id']) {
        $erros[] = 'Escolha o tipo.';
    }
    if (post('preco') !== '' && $d['preco'] === null) {
        $erros[] = 'O preço não está num formato válido. Exemplo: 280.000,00';
    }

    if (!$erros) {
        $cols = array_keys($d);
        if ($v) {
            $set = implode(', ', array_map(function ($c) { return "$c = ?"; }, $cols));
            q("UPDATE veiculos SET $set WHERE id = ?", array_merge(array_values($d), [$id]));
        } else {
            q('INSERT INTO veiculos (' . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')', array_values($d));
            $id = (int)db()->lastInsertId();
        }

        // Fotos enviadas junto com o cadastro
        $falhas = [];
        $ordem = (int)valor('SELECT COALESCE(MAX(ordem), 0) FROM veiculo_fotos WHERE veiculo_id = ?', [$id]);
        foreach (lista_uploads('fotos') as $arq) {
            try {
                $f = salvar_foto_veiculo($arq);
                q("INSERT INTO veiculo_fotos (veiculo_id, arquivo_mini, arquivo_full, ordem, origem) VALUES (?, ?, ?, ?, 'novo')", [$id, $f['mini'], $f['full'], ++$ordem]);
            } catch (Exception $e) {
                $falhas[] = $e->getMessage();
            }
        }
        if (!valor('SELECT foto_principal_id FROM veiculos WHERE id = ?', [$id])) {
            $primeira = valor('SELECT id FROM veiculo_fotos WHERE veiculo_id = ? ORDER BY ordem, id LIMIT 1', [$id]);
            if ($primeira) {
                q('UPDATE veiculos SET foto_principal_id = ? WHERE id = ?', [$primeira, $id]);
            }
        }
        foreach ($falhas as $f) {
            aviso('erro', $f);
        }
        aviso('ok', $v ? 'Veículo atualizado.' : 'Veículo cadastrado.');
        redirecionar(post('ir_fotos') ? 'fotos.php?id=' . $id : 'veiculos.php');
    }
    $v = array_merge($v ?: [], $d);
    $v['preco_txt'] = post('preco');
}

if (!$v) {
    $proxRef = (int)valor("SELECT COALESCE(MAX(CAST(ref AS UNSIGNED)), 0) + 1 FROM veiculos WHERE ref REGEXP '^[0-9]+$'");
    $v = ['titulo' => '', 'ref' => (string)$proxRef, 'tipo_id' => null, 'chassi_id' => null, 'ano_chassi' => null, 'motor_id' => null,
          'carroceria_id' => null, 'ano_carroceria' => null, 'lotacao' => null, 'preco' => null, 'status' => 'disponivel',
          'destaque' => 0, 'ordem' => 0, 'caracteristicas' => ''];
}
$precoTxt = $v['preco_txt'] ?? ($v['preco'] !== null ? preco_br($v['preco'], false) : '');
$anos = range((int)date('Y') + 1, 1960);

function select_opcoes($nome, $tabela, $atual, $vazio = 'Escolha')
{
    $h = '<select name="' . $nome . '"><option value="">' . h($vazio) . '</option>';
    foreach (opcoes($tabela) as $o) {
        $h .= '<option value="' . $o['id'] . '"' . ((string)$atual === (string)$o['id'] ? ' selected' : '') . '>' . h($o['nome']) . '</option>';
    }
    return $h . '</select>';
}
function select_ano($nome, $atual, $anos)
{
    $h = '<select name="' . $nome . '"><option value="">—</option>';
    foreach ($anos as $a) {
        $h .= '<option' . ((int)$atual === $a ? ' selected' : '') . '>' . $a . '</option>';
    }
    return $h . '</select>';
}

require __DIR__ . '/inc/topo.php';
?>
<div class="cabecalho">
  <h1><?= h($titulo) ?></h1>
  <div class="acoes">
    <?php if ($id): ?><a class="botao" href="fotos.php?id=<?= $id ?>">Fotos deste veículo</a><?php endif; ?>
    <a class="botao" href="veiculos.php">Voltar à lista</a>
  </div>
</div>

<?php foreach ($erros as $e): ?><div class="aviso aviso-erro"><?= h($e) ?></div><?php endforeach; ?>

<form method="post" enctype="multipart/form-data" class="form cartao">
  <?= csrf_campo() ?>
  <div class="form-colunas">
    <label style="grid-column:1/-1">Título do anúncio *<input type="text" name="titulo" value="<?= h($v['titulo']) ?>" required maxlength="150" placeholder="Ex.: OF1721 - Apache Vip IV"></label>
    <label>Tipo *<?= select_opcoes('tipo_id', 'tipos', $v['tipo_id']) ?></label>
    <label>Referência<input type="text" name="ref" value="<?= h($v['ref']) ?>" maxlength="20"></label>
    <label>Lotação (lugares)<input type="number" name="lotacao" value="<?= h($v['lotacao']) ?>" min="0" max="200"></label>
    <label>Chassi<?= select_opcoes('chassi_id', 'chassis', $v['chassi_id']) ?></label>
    <label>Ano do chassi<?= select_ano('ano_chassi', $v['ano_chassi'], $anos) ?></label>
    <label>Motor<?= select_opcoes('motor_id', 'motores', $v['motor_id']) ?></label>
    <label>Carroceria<?= select_opcoes('carroceria_id', 'carrocerias', $v['carroceria_id']) ?></label>
    <label>Ano da carroceria<?= select_ano('ano_carroceria', $v['ano_carroceria'], $anos) ?></label>
    <label>Preço (R$)<input type="text" name="preco" value="<?= h($precoTxt) ?>" data-preco inputmode="numeric" placeholder="280.000,00"><span class="dica">Deixe em branco para mostrar "Consulte".</span></label>
    <label>Situação
      <select name="status"><?php foreach (status_veiculo() as $k => $n): ?><option value="<?= $k ?>"<?= $v['status'] === $k ? ' selected' : '' ?>><?= h($n) ?></option><?php endforeach; ?></select>
    </label>
    <label>Ordem de exibição<input type="number" name="ordem" value="<?= (int)$v['ordem'] ?>"><span class="dica">Números menores aparecem primeiro. Deixe 0 para ordem normal.</span></label>
    <label class="check" style="align-self:center"><input type="checkbox" name="destaque" value="1"<?= $v['destaque'] ? ' checked' : '' ?>> Destaque na página inicial</label>
  </div>
  <label>Características<textarea name="caracteristicas" rows="8" placeholder="46 lugares, com ar, WC, eixo 6x2…"><?= h($v['caracteristicas']) ?></textarea></label>
  <label>Adicionar fotos<input type="file" name="fotos[]" accept="image/jpeg,image/png,image/webp" multiple>
    <span class="dica">Pode escolher várias de uma vez. Depois você organiza a ordem e escolhe a principal em "Fotos".</span></label>
  <div class="acoes">
    <button class="botao botao-primario" type="submit">Salvar</button>
    <button class="botao" type="submit" name="ir_fotos" value="1">Salvar e organizar fotos</button>
  </div>
</form>
<?php require __DIR__ . '/inc/rodape.php'; ?>
