<?php
require __DIR__ . '/inc/inicio.php';
require_once dirname(__DIR__) . '/inc/email_novidades.php';
$titulo = 'Enviar novidades';
$menu = 'novidades';

// As tabelas desta tela vêm do arquivo novidades.sql
$instalado = (bool)valor("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'envios_novidades'");
if (!$instalado) {
    require __DIR__ . '/inc/topo.php';
    echo '<h1>Enviar novidades</h1><div class="aviso aviso-alerta">Falta um passo: importe o arquivo <strong>novidades.sql</strong> no phpMyAdmin (banco ' . h(DB_NAME) . ', aba Importar) e recarregue esta página.</div>';
    require __DIR__ . '/inc/rodape.php';
    exit;
}

$limiteHora = max(1, (int)config('novidades_limite_hora', '100'));

function veiculos_escolhidos(array $ids)
{
    $ids = array_slice(array_values(array_unique(array_map('intval', $ids))), 0, 12);
    if (!$ids) {
        return [];
    }
    $lista = linhas("SELECT v.*, t.nome AS tipo, c.nome AS chassi, ca.nome AS carroceria,
            COALESCE(fp.arquivo_mini, (SELECT f.arquivo_mini FROM veiculo_fotos f WHERE f.veiculo_id = v.id ORDER BY f.ordem, f.id LIMIT 1)) AS foto_mini
        FROM veiculos v
        LEFT JOIN tipos t ON t.id = v.tipo_id
        LEFT JOIN chassis c ON c.id = v.chassi_id
        LEFT JOIN carrocerias ca ON ca.id = v.carroceria_id
        LEFT JOIN veiculo_fotos fp ON fp.id = v.foto_principal_id
        WHERE v.status <> 'vendido' AND v.id IN (" . implode(',', $ids) . ')');
    // mantém a ordem escolhida
    $porId = [];
    foreach ($lista as $v) {
        $porId[$v['id']] = $v;
    }
    $ordenados = [];
    foreach ($ids as $id) {
        if (isset($porId[$id])) {
            $ordenados[] = $porId[$id];
        }
    }
    return $ordenados;
}

function enviados_ultima_hora()
{
    return (int)valor("SELECT COUNT(*) FROM envios_destinatarios WHERE status IN ('enviado','falha') AND enviado_em > (NOW() - INTERVAL 1 HOUR)");
}

if (e_post()) {
    $acao = post('acao');

    // Lote de envio (chamado pela página de progresso)
    if ($acao === 'lote') {
        header('Content-Type: application/json');
        $envio = linha('SELECT * FROM envios_novidades WHERE id = ?', [(int)post('envio')]);
        if (!$envio) {
            echo json_encode(['erro' => 'Envio não encontrado.']);
            exit;
        }
        $livres = $limiteHora - enviados_ultima_hora();
        $pausa = false;
        if ($livres > 0) {
            @set_time_limit(120);
            foreach (linhas("SELECT id, email FROM envios_destinatarios WHERE envio_id = ? AND status = 'pendente' ORDER BY id LIMIT " . min(10, $livres), [$envio['id']]) as $d) {
                $ok = enviar_email_novidades($d['email'], $envio['assunto'], $envio['html'], $envio['texto']);
                q('UPDATE envios_destinatarios SET status = ?, enviado_em = NOW() WHERE id = ?', [$ok ? 'enviado' : 'falha', $d['id']]);
            }
        } else {
            $pausa = true;
        }
        $enviados = (int)valor("SELECT COUNT(*) FROM envios_destinatarios WHERE envio_id = ? AND status = 'enviado'", [$envio['id']]);
        $falhas = (int)valor("SELECT COUNT(*) FROM envios_destinatarios WHERE envio_id = ? AND status = 'falha'", [$envio['id']]);
        $pendentes = (int)valor("SELECT COUNT(*) FROM envios_destinatarios WHERE envio_id = ? AND status = 'pendente'", [$envio['id']]);
        $status = $pendentes ? 'enviando' : 'concluido';
        q('UPDATE envios_novidades SET enviados = ?, falhas = ?, status = ? WHERE id = ?', [$enviados, $falhas, $status, $envio['id']]);
        echo json_encode(['enviados' => $enviados, 'falhas' => $falhas, 'pendentes' => $pendentes, 'total' => (int)$envio['total'],
                          'concluido' => !$pendentes, 'pausa_limite' => $pausa]);
        exit;
    }

    $assunto = post('assunto') ?: 'Novos ônibus à venda na ASA';
    $intro = post('introducao');
    $veiculos = veiculos_escolhidos((array)($_POST['veiculos'] ?? []));
    if (count((array)($_POST['veiculos'] ?? [])) > 12 && $acao !== 'previa') {
        aviso('info', 'Foram marcados mais de 12 veículos; o e-mail leva só os 12 primeiros da lista.');
    }

    if (!$veiculos) {
        aviso('erro', 'Escolha pelo menos um veículo para o e-mail.');
        $_SESSION['novidades_form'] = $_POST;
        redirecionar('novidades.php');
    }
    $msg = montar_email_novidades($assunto, $intro, $veiculos);

    if ($acao === 'previa') {
        header('Content-Type: text/html; charset=UTF-8');
        echo str_replace('{{DESCADASTRO}}', '#', $msg['html']);
        exit;
    }

    if ($acao === 'teste') {
        $para = post('email_teste');
        if (!filter_var($para, FILTER_VALIDATE_EMAIL)) {
            aviso('erro', 'Digite um e-mail válido para o teste.');
        } elseif (enviar_email_novidades($para, '[TESTE] ' . $assunto, $msg['html'], $msg['texto'])) {
            aviso('ok', "E-mail de teste enviado para $para. Confira a caixa de entrada e o spam.");
        } else {
            aviso('erro', 'O servidor não aceitou o envio. Confira se o PHP pode enviar e-mails nesta hospedagem.');
        }
        $_SESSION['novidades_form'] = $_POST;
        redirecionar('novidades.php');
    }

    if ($acao === 'enviar') {
        $inscritos = inscritos_novidades();
        if (!$inscritos) {
            aviso('erro', 'Ainda não há ninguém cadastrado para receber novidades.');
            redirecionar('novidades.php');
        }
        db()->beginTransaction();
        q('INSERT INTO envios_novidades (assunto, html, texto, total, criado_por) VALUES (?, ?, ?, ?, ?)',
          [$assunto, $msg['html'], $msg['texto'], count($inscritos), usuario_logado()['nome']]);
        $envioId = (int)db()->lastInsertId();
        foreach ($inscritos as $email => $nome) {
            q('INSERT INTO envios_destinatarios (envio_id, email, nome) VALUES (?, ?, ?)', [$envioId, $email, mb_substr((string)$nome, 0, 100)]);
        }
        db()->commit();
        unset($_SESSION['novidades_form']);
        redirecionar('novidades.php?envio=' . $envioId);
    }
    redirecionar('novidades.php');
}

/* ---------- Página de progresso de um envio ---------- */
if (($envioId = (int)get('envio')) > 0) {
    $envio = linha('SELECT * FROM envios_novidades WHERE id = ?', [$envioId]);
    if (!$envio) {
        redirecionar('novidades.php');
    }
    require __DIR__ . '/inc/topo.php';
    ?>
    <div class="cabecalho"><h1>Enviando: <?= h($envio['assunto']) ?></h1><a class="botao" href="novidades.php">Voltar</a></div>
    <div class="cartao" id="progresso-envio" data-envio="<?= $envioId ?>" data-concluido="<?= $envio['status'] === 'concluido' ? '1' : '0' ?>">
      <div class="barra-progresso"><div style="width:<?= $envio['total'] ? round(($envio['enviados'] + $envio['falhas']) / $envio['total'] * 100) : 0 ?>%"></div></div>
      <p id="progresso-texto" role="status"><?= (int)$envio['enviados'] ?> de <?= (int)$envio['total'] ?> enviados<?= $envio['falhas'] ? ' · ' . (int)$envio['falhas'] . ' com falha' : '' ?></p>
      <p class="muted">Deixe esta página aberta até terminar. O envio vai em lotes pequenos para respeitar o limite do servidor (<?= $limiteHora ?> e-mails por hora). Se você fechar a página, é só voltar e clicar em "Continuar envio".</p>
    </div>
    <?php
    require __DIR__ . '/inc/rodape.php';
    exit;
}

/* ---------- Página principal ---------- */
$inscritos = inscritos_novidades();
$form = $_SESSION['novidades_form'] ?? [];
unset($_SESSION['novidades_form']);
$disponiveis = linhas("SELECT v.id, v.titulo, v.ref, v.preco, v.criado_em, t.nome AS tipo,
        (SELECT COUNT(*) FROM veiculo_fotos f WHERE f.veiculo_id = v.id) AS fotos
    FROM veiculos v LEFT JOIN tipos t ON t.id = v.tipo_id
    WHERE v.status <> 'vendido' ORDER BY v.id DESC");
$marcados = isset($form['veiculos']) ? array_map('intval', (array)$form['veiculos']) : array_map('intval', array_column(array_filter($disponiveis, function ($v) {
    return strtotime($v['criado_em']) > strtotime('-15 days');
}), 'id'));
$envios = linhas('SELECT id, assunto, total, enviados, falhas, status, criado_por, criado_em FROM envios_novidades ORDER BY id DESC LIMIT 20');
$introPadrao = "Olá!\n\nChegaram novos ônibus à venda na ASA. Confira abaixo e fale com a gente pelo WhatsApp ou telefone.";

require __DIR__ . '/inc/topo.php';
?>
<div class="cabecalho">
  <h1>Enviar novidades</h1>
  <a class="botao" href="contatos.php?origem=novidades">Ver inscritos</a>
</div>

<div class="grade" style="margin-bottom:20px">
  <div class="cartao"><div class="numero"><?= count($inscritos) ?></div><div class="numero-legenda">pessoas inscritas para receber novidades</div></div>
  <div class="cartao"><div class="numero"><?= (int)valor('SELECT COUNT(*) FROM descadastros') ?></div><div class="numero-legenda">pediram para não receber mais</div></div>
  <div class="cartao"><div class="numero"><?= $limiteHora ?></div><div class="numero-legenda">e-mails por hora (limite do servidor)</div></div>
</div>

<form method="post" class="form cartao" id="form-novidades">
  <?= csrf_campo() ?>
  <h2>1. Escreva a mensagem</h2>
  <label>Assunto do e-mail<input type="text" name="assunto" maxlength="200" value="<?= h($form['assunto'] ?? 'Novos ônibus à venda na ASA') ?>"></label>
  <label>Texto de abertura<textarea name="introducao" rows="5"><?= h($form['introducao'] ?? $introPadrao) ?></textarea></label>

  <h2>2. Escolha os ônibus (até 12)</h2>
  <p class="muted">Já vêm marcados os cadastrados nos últimos 15 dias.</p>
  <div class="tabela-box" style="max-height:420px;overflow:auto;margin-bottom:18px">
    <table class="tabela">
      <tr><th></th><th>Veículo</th><th>Tipo</th><th>Preço</th><th>Fotos</th><th>Cadastrado em</th></tr>
      <?php foreach ($disponiveis as $v): ?>
      <tr>
        <td><input type="checkbox" name="veiculos[]" value="<?= $v['id'] ?>" id="v<?= $v['id'] ?>"<?= in_array((int)$v['id'], $marcados, true) ? ' checked' : '' ?> style="width:20px;height:20px"></td>
        <td><label for="v<?= $v['id'] ?>" style="margin:0;font-weight:600"><?= h($v['titulo']) ?></label><?= $v['ref'] !== '' ? ' <span class="muted">ref. ' . h($v['ref']) . '</span>' : '' ?></td>
        <td><?= h($v['tipo']) ?></td>
        <td style="white-space:nowrap"><?= h(preco_br($v['preco'])) ?></td>
        <td><?= $v['fotos'] ? (int)$v['fotos'] : '<span class="etiqueta e-pendente">sem foto</span>' ?></td>
        <td><?= h(data_br($v['criado_em'], false)) ?></td>
      </tr>
      <?php endforeach; ?>
    </table>
  </div>

  <h2>3. Confira e envie</h2>
  <div class="acoes" style="align-items:flex-end;margin-bottom:16px">
    <button class="botao" type="submit" name="acao" value="previa" formtarget="_blank">Ver prévia do e-mail</button>
  </div>
  <div class="filtros" style="margin-bottom:16px">
    <label style="margin:0;flex:1;max-width:340px">Enviar um teste para<input type="email" name="email_teste" value="<?= h($form['email_teste'] ?? '') ?>" placeholder="seu@email.com"></label>
    <button class="botao" type="submit" name="acao" value="teste">Enviar teste</button>
  </div>
  <button class="botao botao-primario" type="submit" name="acao" value="enviar"<?= $inscritos ? '' : ' disabled' ?>
    data-confirmar-botao="Enviar este e-mail para <?= count($inscritos) ?> pessoa(s)? Depois de começar, não dá para desfazer.">Enviar para <?= count($inscritos) ?> inscrito(s)</button>
  <?php if (!$inscritos): ?><p class="muted">Ainda não há inscritos. Eles se cadastram no formulário "Receba os novos ônibus primeiro", no rodapé do site.</p><?php endif; ?>
</form>

<div class="cartao">
  <h2>Envios anteriores</h2>
  <?php if (!$envios): ?><p class="muted">Nenhum envio ainda.</p><?php else: ?>
  <div class="tabela-box"><table class="tabela">
    <tr><th>Data</th><th>Assunto</th><th>Enviados</th><th>Situação</th><th>Por</th><th></th></tr>
    <?php foreach ($envios as $e): ?>
    <tr>
      <td><?= h(data_br($e['criado_em'])) ?></td>
      <td><?= h($e['assunto']) ?></td>
      <td><?= (int)$e['enviados'] ?> de <?= (int)$e['total'] ?><?= $e['falhas'] ? ' · ' . (int)$e['falhas'] . ' falha(s)' : '' ?></td>
      <td><span class="etiqueta <?= $e['status'] === 'concluido' ? 'e-publicado' : 'e-pendente' ?>"><?= $e['status'] === 'concluido' ? 'Concluído' : 'Em andamento' ?></span></td>
      <td><?= h($e['criado_por']) ?></td>
      <td><?php if ($e['status'] !== 'concluido'): ?><a class="botao botao-pequeno" href="novidades.php?envio=<?= $e['id'] ?>">Continuar envio</a><?php endif; ?></td>
    </tr>
    <?php endforeach; ?>
  </table></div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/inc/rodape.php'; ?>
