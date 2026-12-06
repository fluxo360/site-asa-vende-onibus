<?php
/* Funções do site público */
require_once __DIR__ . '/bootstrap.php';

try {
    db();
} catch (Exception $e) {
    http_response_code(503);
    exit('Site em manutenção. Tente de novo em alguns minutos.');
}

/** Endereço de uma página do site: url('veiculo.php?id=4') */
function url($caminho = '')
{
    return SITE_PATH . '/' . ltrim($caminho, '/');
}

/** "https://www.asavendeonibus.com.br" */
function url_host()
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $host = preg_replace('/[^a-z0-9.\-:]/i', '', (string)($_SERVER['HTTP_HOST'] ?? '')) ?: 'www.asavendeonibus.com.br';
    return ($https ? 'https://' : 'http://') . $host;
}

function url_absoluta($caminho = '')
{
    return url_host() . url($caminho);
}

function asset($arquivo)
{
    $c = dirname(__DIR__) . '/assets/' . $arquivo;
    return url('assets/' . $arquivo) . (is_file($c) ? '?v=' . filemtime($c) : '');
}

function whatsapp_link($mensagem = '')
{
    $n = preg_replace('/\D/', '', config('whatsapp', '5521997600934'));
    return 'https://wa.me/' . $n . ($mensagem !== '' ? '?text=' . rawurlencode($mensagem) : '');
}

function tel_link($tel)
{
    $n = preg_replace('/\D/', '', $tel);
    return 'tel:+' . (strlen($n) <= 11 ? '55' : '') . $n;
}

/* ---------- Veículos ---------- */

function sql_veiculos()
{
    return "SELECT v.*, t.nome AS tipo, c.nome AS chassi, m.nome AS motor, ca.nome AS carroceria,
              COALESCE(fp.arquivo_mini, (SELECT f.arquivo_mini FROM veiculo_fotos f WHERE f.veiculo_id = v.id ORDER BY f.ordem, f.id LIMIT 1)) AS foto_mini,
              COALESCE(fp.arquivo_full, (SELECT f.arquivo_full FROM veiculo_fotos f WHERE f.veiculo_id = v.id ORDER BY f.ordem, f.id LIMIT 1)) AS foto_full
            FROM veiculos v
            LEFT JOIN tipos t ON t.id = v.tipo_id
            LEFT JOIN chassis c ON c.id = v.chassi_id
            LEFT JOIN motores m ON m.id = v.motor_id
            LEFT JOIN carrocerias ca ON ca.id = v.carroceria_id
            LEFT JOIN veiculo_fotos fp ON fp.id = v.foto_principal_id";
}

function faixas_preco()
{
    return [
        'ate100'   => ['Até R$ 100 mil', null, 100000],
        '100a300'  => ['R$ 100 mil a R$ 300 mil', 100000, 300000],
        '300a600'  => ['R$ 300 mil a R$ 600 mil', 300000, 600000],
        '600a1000' => ['R$ 600 mil a R$ 1 milhão', 600000, 1000000],
        'acima1000' => ['Acima de R$ 1 milhão', 1000000, null],
    ];
}

function card_veiculo(array $v)
{
    $link = h(url('veiculo.php?id=' . $v['id']));
    ob_start(); ?>
    <article class="card">
      <a href="<?= $link ?>" class="card-foto">
        <?php if (!empty($v['foto_mini'])): ?>
          <img src="<?= h(foto_url($v['foto_mini'])) ?>" alt="<?= h($v['titulo']) ?>" loading="lazy" width="480" height="320">
        <?php else: ?>
          <span class="card-sem-foto">Foto em breve</span>
        <?php endif; ?>
        <?php if ($v['status'] === 'reservado'): ?><span class="selo-reservado">Reservado</span><?php endif; ?>
        <?php if (!empty($v['tipo'])): ?><span class="selo-tipo"><?= h($v['tipo']) ?></span><?php endif; ?>
      </a>
      <div class="card-corpo">
        <h3><a href="<?= $link ?>"><?= h($v['titulo']) ?></a></h3>
        <dl class="card-ficha">
          <div><dt>Chassi</dt><dd><?= h(trim(($v['chassi'] ?? '') . ' / ' . ($v['ano_chassi'] ?? ''), ' /')) ?: '—' ?></dd></div>
          <div><dt>Carroceria</dt><dd><?= h(trim(($v['carroceria'] ?? '') . ' / ' . ($v['ano_carroceria'] ?? ''), ' /')) ?: '—' ?></dd></div>
          <div><dt>Motor</dt><dd><?= h($v['motor'] ?: '—') ?></dd></div>
          <div><dt>Lugares</dt><dd><?= h($v['lotacao'] ?: '—') ?></dd></div>
        </dl>
        <div class="card-rodape">
          <strong class="preco"><?= h(preco_br($v['preco'])) ?></strong>
          <a class="botao botao-pequeno" href="<?= $link ?>">Ver detalhes</a>
        </div>
      </div>
    </article>
    <?php
    return ob_get_clean();
}

/* ---------- Formulários públicos ---------- */

/** Campos escondidos contra robôs: armadilha + horário em que o formulário abriu. */
function form_protecao()
{
    $t = time();
    $assinatura = hash_hmac('sha256', (string)$t, csrf_token());
    return csrf_campo()
        . '<input type="hidden" name="_t" value="' . $t . '"><input type="hidden" name="_s" value="' . $assinatura . '">'
        . '<div class="armadilha" aria-hidden="true"><label>Não preencha<input type="text" name="site_url" tabindex="-1" autocomplete="off"></label></div>';
}

/** Devolve '' se está tudo certo, ou o motivo da recusa. */
function form_verificar()
{
    $t = (int)post('_t');
    if (post('site_url') !== '') {
        return 'robo';
    }
    if (!hash_equals(hash_hmac('sha256', (string)$t, csrf_token()), post('_s'))) {
        return 'Sua sessão expirou. Recarregue a página e envie de novo.';
    }
    if (time() - $t < 3) {
        return 'robo';
    }
    $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    q("DELETE FROM tentativas_login WHERE quando < (NOW() - INTERVAL 1 DAY)");
    $recentes = (int)valor("SELECT COUNT(*) FROM tentativas_login WHERE ip = ? AND quando > (NOW() - INTERVAL 1 HOUR)", ['form:' . $ip]);
    if ($recentes >= 10) {
        return 'Você enviou muitas mensagens em pouco tempo. Tente de novo mais tarde ou chame no WhatsApp.';
    }
    q('INSERT INTO tentativas_login (ip) VALUES (?)', ['form:' . $ip]);
    return '';
}

/** Envia um e-mail simples de aviso para a ASA. */
function enviar_aviso($assunto, array $campos, $responderPara = '')
{
    $para = config('email_aviso', config('email_principal'));
    if ($para === '' || !filter_var($para, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $host = preg_replace('/^www\./', '', (string)($_SERVER['HTTP_HOST'] ?? 'asavendeonibus.com.br'));
    $host = preg_replace('/[^a-z0-9.\-]/i', '', $host) ?: 'asavendeonibus.com.br';
    $corpo = '';
    foreach ($campos as $rotulo => $valor) {
        if ((string)$valor !== '') {
            $corpo .= $rotulo . ': ' . $valor . "\n";
        }
    }
    $corpo .= "\n--\nEnviado pelo site em " . date('d/m/Y H:i') . ".\nVeja todos os contatos no admin: " . url_absoluta('admin/contatos.php') . "\n";

    $cab = 'From: =?UTF-8?B?' . base64_encode('Site ASA Vende Ônibus') . "?= <no-reply@$host>\r\n";
    if ($responderPara !== '' && filter_var($responderPara, FILTER_VALIDATE_EMAIL)) {
        $cab .= 'Reply-To: ' . $responderPara . "\r\n";
    }
    $cab .= "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n";
    $assunto = '=?UTF-8?B?' . base64_encode(str_replace(["\r", "\n"], ' ', $assunto)) . '?=';
    return @mail($para, $assunto, $corpo, $cab, '-fno-reply@' . $host);
}

function registrar_contato(array $d)
{
    $padrao = ['origem' => 'contato', 'nome' => '', 'empresa' => '', 'email' => '', 'telefone' => '', 'cidade' => '', 'assunto' => '', 'mensagem' => '', 'referencia_id' => null];
    $d = array_merge($padrao, array_intersect_key($d, $padrao));
    foreach (['nome' => 100, 'empresa' => 150, 'email' => 150, 'telefone' => 40, 'cidade' => 100, 'assunto' => 200] as $k => $max) {
        $d[$k] = mb_substr((string)$d[$k], 0, $max);
    }
    $d['mensagem'] = mb_substr((string)$d['mensagem'], 0, 5000);
    q('INSERT INTO contatos (origem, nome, empresa, email, telefone, cidade, assunto, mensagem, referencia_id) VALUES (?,?,?,?,?,?,?,?,?)', array_values($d));
    return (int)db()->lastInsertId();
}

/* ---------- Mensagens após envio ---------- */

function msg_site($tipo, $texto)
{
    $_SESSION['msg_site'] = ['tipo' => $tipo, 'texto' => $texto];
}

function msg_site_html()
{
    if (empty($_SESSION['msg_site'])) {
        return '';
    }
    $m = $_SESSION['msg_site'];
    unset($_SESSION['msg_site']);
    return '<div class="alerta alerta-' . h($m['tipo']) . '" role="status">' . h($m['texto']) . '</div>';
}

/** Valor digitado antes de um erro, para não perder o que a pessoa escreveu. */
function antigo($campo)
{
    static $dados = null;
    if ($dados === null) {
        $dados = $_SESSION['form_antigo'] ?? [];
        unset($_SESSION['form_antigo']);
    }
    return isset($dados[$campo]) ? (string)$dados[$campo] : '';
}

/** Pode indexar no Google? Só depois que o site sair da pasta de teste. */
function indexavel()
{
    return SITE_PATH === '';
}
