<?php
/* Recebe todos os formulários do site */
require_once __DIR__ . '/inc/site.php';

if (!e_post()) {
    redirecionar(url('index.php'));
}

// Para onde voltar (só páginas deste site)
$voltar = post('voltar');
if ($voltar === '' || strpos($voltar, SITE_PATH . '/') !== 0 || strpos($voltar, '//') !== false || preg_match('/[\r\n]/', $voltar)) {
    $voltar = url('index.php');
}

function erro_volta($msg, $voltar)
{
    $_SESSION['form_antigo'] = array_map(function ($v) { return is_string($v) ? mb_substr($v, 0, 5000) : ''; }, $_POST);
    msg_site('erro', $msg);
    redirecionar($voltar . '#formulario');
}

$motivo = form_verificar();
if ($motivo === 'robo') {
    msg_site('ok', 'Recebemos sua mensagem. Obrigado!');
    redirecionar($voltar);
}
if ($motivo !== '') {
    erro_volta($motivo, $voltar);
}

$tipo = post('tipo_form');
$nome = post('nome');
$email = post('email');
$telefone = post('telefone');
$empresa = post('empresa');
$emailOk = $email === '' || filter_var($email, FILTER_VALIDATE_EMAIL);

if (!$emailOk) {
    erro_volta('O e-mail não parece válido. Confira e envie de novo.', $voltar);
}

switch ($tipo) {
    case 'novidades':
        if ($nome === '' || $email === '') {
            erro_volta('Preencha seu nome e e-mail.', $voltar);
        }
        try {
            q('DELETE FROM descadastros WHERE email = ?', [mb_strtolower($email)]);
        } catch (Exception $e) {
        }
        registrar_contato(['origem' => 'novidades', 'nome' => $nome, 'email' => $email, 'empresa' => $empresa, 'assunto' => 'Quer receber novidades']);
        enviar_aviso('Novo cadastro para receber novidades', ['Nome' => $nome, 'E-mail' => $email, 'Empresa' => $empresa], $email);
        msg_site('ok', 'Pronto! Você vai receber as novidades da ASA.');
        break;

    case 'contato':
        if ($nome === '' || $telefone === '' || post('mensagem') === '') {
            erro_volta('Preencha nome, telefone e mensagem.', $voltar);
        }
        registrar_contato(['origem' => 'contato', 'nome' => $nome, 'email' => $email, 'telefone' => $telefone, 'empresa' => $empresa,
                           'cidade' => post('cidade'), 'assunto' => post('assunto') ?: 'Contato pelo site', 'mensagem' => post('mensagem')]);
        enviar_aviso('Fale Conosco: ' . (post('assunto') ?: $nome), ['Nome' => $nome, 'Empresa' => $empresa, 'Telefone' => $telefone, 'E-mail' => $email,
                     'Cidade' => post('cidade'), 'Assunto' => post('assunto'), 'Mensagem' => "\n" . post('mensagem')], $email);
        msg_site('ok', 'Mensagem enviada! Retornaremos em breve.');
        break;

    case 'interesse':
        $v = linha("SELECT id, titulo, ref FROM veiculos WHERE id = ? AND status <> 'vendido'", [(int)post('veiculo_id')]);
        if (!$v) {
            erro_volta('Este veículo não está mais disponível.', $voltar);
        }
        if ($nome === '' || $telefone === '') {
            erro_volta('Preencha seu nome e telefone.', $voltar);
        }
        $assunto = 'Interesse: ' . $v['titulo'] . ($v['ref'] !== '' ? ' (ref. ' . $v['ref'] . ')' : '');
        registrar_contato(['origem' => 'interesse', 'nome' => $nome, 'email' => $email, 'telefone' => $telefone, 'empresa' => $empresa,
                           'cidade' => post('cidade'), 'assunto' => $assunto, 'mensagem' => post('mensagem'), 'referencia_id' => $v['id']]);
        enviar_aviso($assunto, ['Veículo' => $v['titulo'], 'Link' => url_absoluta('veiculo.php?id=' . $v['id']), 'Nome' => $nome, 'Empresa' => $empresa,
                     'Telefone' => $telefone, 'E-mail' => $email, 'Cidade' => post('cidade'), 'Mensagem' => "\n" . post('mensagem')], $email);
        msg_site('ok', 'Recebemos seu interesse! Um vendedor vai entrar em contato.');
        break;

    case 'oferta':
        $p = linha("SELECT id, descricao FROM procurados WHERE id = ? AND status = 'publicado'", [(int)post('procurado_id')]);
        if (!$p) {
            erro_volta('Este pedido não está mais aberto.', $voltar);
        }
        if ($nome === '' || $telefone === '' || post('mensagem') === '') {
            erro_volta('Preencha nome, telefone e a descrição do ônibus que você oferece.', $voltar);
        }
        registrar_contato(['origem' => 'oferta', 'nome' => $nome, 'email' => $email, 'telefone' => $telefone, 'empresa' => $empresa,
                           'cidade' => post('cidade'), 'assunto' => 'Oferta para o pedido nº ' . $p['id'], 'mensagem' => post('mensagem'), 'referencia_id' => $p['id']]);
        enviar_aviso('Oferta para ônibus procurado nº ' . $p['id'], ['Pedido' => mb_strimwidth($p['descricao'], 0, 200, '…'), 'Nome' => $nome, 'Empresa' => $empresa,
                     'Telefone' => $telefone, 'E-mail' => $email, 'Oferta' => "\n" . post('mensagem')], $email);
        msg_site('ok', 'Oferta enviada! A ASA vai analisar e falar com você.');
        break;

    case 'procurado':
        if ($nome === '' || $telefone === '' || post('descricao') === '') {
            erro_volta('Preencha nome, telefone e o que você procura.', $voltar);
        }
        $tipoId = int_ou_null(post('tipo_id'));
        if ($tipoId && !valor('SELECT id FROM tipos WHERE id = ?', [$tipoId])) {
            $tipoId = null;
        }
        $ano = int_ou_null(post('ano_minimo'));
        if ($ano !== null && ($ano < 1960 || $ano > (int)date('Y') + 1)) {
            $ano = null;
        }
        q('INSERT INTO procurados (nome, empresa, email, telefone, cidade, tipo_id, ano_minimo, preco_maximo, descricao) VALUES (?,?,?,?,?,?,?,?,?)', [
            mb_substr($nome, 0, 100), mb_substr($empresa, 0, 150), mb_substr($email, 0, 150), mb_substr($telefone, 0, 40),
            mb_substr(post('cidade'), 0, 100), $tipoId, $ano, preco_db(post('preco_maximo')), mb_substr(post('descricao'), 0, 3000),
        ]);
        $pid = (int)db()->lastInsertId();
        enviar_aviso('Novo pedido de ônibus procurado (aguardando aprovação)', ['Nome' => $nome, 'Empresa' => $empresa, 'Telefone' => $telefone,
                     'E-mail' => $email, 'Cidade' => post('cidade'), 'Procura' => "\n" . post('descricao'),
                     'Aprovar no admin' => url_absoluta('admin/procurados.php?ver=' . $pid)], $email);
        msg_site('ok', 'Pedido recebido! Depois de aprovado, ele aparece na lista de ônibus procurados.');
        break;

    default:
        redirecionar(url('index.php'));
}

redirecionar($voltar);
