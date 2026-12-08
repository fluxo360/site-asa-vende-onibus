<?php
/* Montagem e envio do e-mail "Novidades" */

/** "https://www.asavendeonibus.com.br" */
function novidades_host()
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $host = preg_replace('/[^a-z0-9.\-:]/i', '', (string)($_SERVER['HTTP_HOST'] ?? '')) ?: 'www.asavendeonibus.com.br';
    return ($https ? 'https://' : 'http://') . $host;
}

function novidades_link($caminho)
{
    return novidades_host() . SITE_PATH . '/' . ltrim($caminho, '/');
}

/** Chave secreta do site (criada na primeira vez) para assinar os links de descadastro. */
function segredo_site()
{
    $s = config('segredo_site');
    if ($s === '') {
        $s = bin2hex(random_bytes(32));
        config_salvar('segredo_site', $s);
    }
    return $s;
}

function link_descadastro($email)
{
    $email = mb_strtolower(trim($email));
    $t = substr(hash_hmac('sha256', $email, segredo_site()), 0, 32);
    return novidades_link('descadastrar.php?e=' . rawurlencode($email) . '&t=' . $t);
}

function token_descadastro_ok($email, $token)
{
    $email = mb_strtolower(trim($email));
    return hash_equals(substr(hash_hmac('sha256', $email, segredo_site()), 0, 32), (string)$token);
}

/** Inscritos ativos (e-mails únicos, sem os descadastrados). */
function inscritos_novidades()
{
    $lista = [];
    foreach (linhas("SELECT nome, email FROM contatos WHERE origem = 'novidades' AND email <> '' ORDER BY criado_em DESC") as $r) {
        $e = mb_strtolower(trim($r['email']));
        if (!filter_var($e, FILTER_VALIDATE_EMAIL) || isset($lista[$e])) {
            continue;
        }
        $lista[$e] = $r['nome'];
    }
    foreach (linhas('SELECT email FROM descadastros') as $d) {
        unset($lista[mb_strtolower($d['email'])]);
    }
    return $lista;
}

/** Monta o e-mail. {{DESCADASTRO}} é trocado pelo link de cada pessoa na hora do envio. */
function montar_email_novidades($assunto, $introducao, array $veiculos)
{
    $azul = '#12306E';
    $vermelho = '#D62718';
    $logo = novidades_link('assets/img/logo-asa.png');
    $site = novidades_link('');
    $e = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };

    $cards = '';
    $texto = $assunto . "\n\n" . $introducao . "\n\n";
    foreach ($veiculos as $v) {
        $link = novidades_link('veiculo.php?id=' . $v['id']);
        $foto = !empty($v['foto_mini']) ? novidades_host() . FOTOS_URL . '/' . rawurlencode($v['foto_mini']) : '';
        $ficha = array_filter([
            $v['tipo'] ?? '',
            !empty($v['lotacao']) ? $v['lotacao'] . ' lugares' : '',
            trim(($v['chassi'] ?? '') . ' ' . ($v['ano_chassi'] ?? '')),
            trim(($v['carroceria'] ?? '') . ' ' . ($v['ano_carroceria'] ?? '')),
        ]);
        $cards .= '<tr><td style="padding:0 0 18px">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #DDE0E7;border-radius:10px;overflow:hidden;background:#ffffff">'
            . '<tr>'
            . ($foto ? '<td width="200" valign="top" style="width:200px"><a href="' . $e($link) . '"><img src="' . $e($foto) . '" width="200" alt="' . $e($v['titulo']) . '" style="display:block;width:200px;height:auto;border:0"></a></td>' : '')
            . '<td valign="top" style="padding:14px 16px;font-family:Arial,sans-serif;color:#1E2330">'
            . '<a href="' . $e($link) . '" style="font-size:17px;font-weight:bold;color:' . $azul . ';text-decoration:none">' . $e($v['titulo']) . '</a>'
            . '<p style="margin:6px 0 10px;font-size:14px;color:#5B6170">' . $e(implode(' · ', $ficha)) . '</p>'
            . '<p style="margin:0 0 12px;font-size:20px;font-weight:bold;color:' . $vermelho . '">' . $e(preco_br($v['preco'])) . '</p>'
            . '<a href="' . $e($link) . '" style="display:inline-block;background:' . $azul . ';color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;padding:10px 18px;border-radius:8px">Ver fotos e detalhes</a>'
            . '</td></tr></table></td></tr>';
        $texto .= '- ' . $v['titulo'] . ' | ' . implode(' | ', $ficha) . ' | ' . preco_br($v['preco']) . "\n  " . $link . "\n\n";
    }

    $contatos = [];
    foreach ([1, 2] as $n) {
        if (config("telefone$n") !== '') {
            $contatos[] = config("telefone{$n}_nome") . ': ' . config("telefone$n");
        }
    }
    $zap = 'https://wa.me/' . preg_replace('/\D/', '', config('whatsapp'));

    $html = '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>' . $e($assunto) . '</title></head>'
        . '<body style="margin:0;padding:0;background:#F3F4F7">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F3F4F7"><tr><td align="center" style="padding:24px 12px">'
        . '<table role="presentation" width="620" cellpadding="0" cellspacing="0" style="max-width:620px;width:100%">'
        . '<tr><td style="background:' . $azul . ';padding:18px 24px;border-radius:12px 12px 0 0">'
        . '<a href="' . $e($site) . '"><img src="' . $e($logo) . '" width="120" alt="ASA Vende Ônibus" style="display:block;border:0;border-radius:6px"></a></td></tr>'
        . '<tr><td style="background:#ffffff;padding:26px 24px 10px;font-family:Arial,sans-serif;color:#1E2330">'
        . '<h1 style="margin:0 0 12px;font-size:22px;color:' . $azul . '">' . $e($assunto) . '</h1>'
        . '<p style="margin:0 0 22px;font-size:15px;line-height:1.5;white-space:pre-line">' . nl2br($e($introducao)) . '</p>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0">' . $cards . '</table>'
        . '<p style="text-align:center;margin:6px 0 20px"><a href="' . $e(novidades_link('veiculos.php')) . '" style="color:' . $azul . ';font-weight:bold">Ver todos os ônibus à venda</a>'
        . ' &nbsp;·&nbsp; <a href="' . $e($zap) . '" style="color:' . $azul . ';font-weight:bold">Falar no WhatsApp</a></p>'
        . '</td></tr>'
        . '<tr><td style="background:#0B1F4A;padding:18px 24px;border-radius:0 0 12px 12px;font-family:Arial,sans-serif;font-size:13px;color:#C9D6F2;line-height:1.5">'
        . $e(config('empresa_nome')) . '<br>' . $e(config('endereco')) . '<br>' . $e(implode(' · ', $contatos))
        . '<br><br>Você recebe este e-mail porque se cadastrou no site da ASA. '
        . '<a href="{{DESCADASTRO}}" style="color:#ffffff">Não quero mais receber</a></td></tr>'
        . '</table></td></tr></table></body></html>';

    $texto .= "Ver todos: " . novidades_link('veiculos.php') . "\n\n--\n" . config('empresa_nome') . "\n" . implode(' | ', $contatos)
        . "\n\nPara não receber mais: {{DESCADASTRO}}\n";

    return ['html' => $html, 'texto' => $texto];
}

/** Envia uma mensagem (HTML + texto) para um endereço. */
function enviar_email_novidades($para, $assunto, $html, $texto)
{
    $desc = link_descadastro($para);
    $html = str_replace('{{DESCADASTRO}}', htmlspecialchars($desc, ENT_QUOTES, 'UTF-8'), $html);
    $texto = str_replace('{{DESCADASTRO}}', $desc, $texto);

    $host = preg_replace('/[^a-z0-9.\-]/i', '', preg_replace('/^www\./', '', explode(':', (string)($_SERVER['HTTP_HOST'] ?? ''))[0])) ?: 'asavendeonibus.com.br';
    $limite = 'asa-' . bin2hex(random_bytes(8));
    $cab = 'From: =?UTF-8?B?' . base64_encode('ASA Vende Ônibus') . "?= <no-reply@$host>\r\n";
    if (filter_var(config('email_principal'), FILTER_VALIDATE_EMAIL)) {
        $cab .= 'Reply-To: ' . config('email_principal') . "\r\n";
    }
    $cab .= 'List-Unsubscribe: <' . $desc . ">\r\nList-Unsubscribe-Post: List-Unsubscribe=One-Click\r\n";
    $cab .= "MIME-Version: 1.0\r\nContent-Type: multipart/alternative; boundary=\"$limite\"\r\n";

    $corpo = "--$limite\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($texto))
        . "--$limite\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($html))
        . "--$limite--\r\n";

    $assuntoCod = '=?UTF-8?B?' . base64_encode(str_replace(["\r", "\n"], ' ', $assunto)) . '?=';
    return @mail($para, $assuntoCod, $corpo, $cab, '-fno-reply@' . $host);
}
