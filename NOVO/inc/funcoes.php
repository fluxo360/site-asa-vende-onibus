<?php
/* ---------- Texto e formatação ---------- */

function h($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/** 280000 -> "R$ 280.000,00" */
function preco_br($v, $comSimbolo = true)
{
    if ($v === null || $v === '') {
        return 'Consulte';
    }
    $t = number_format((float)$v, 2, ',', '.');
    return $comSimbolo ? 'R$ ' . $t : $t;
}

/** "280.000,00", "280000" ou "R$ 280.000" -> 280000.00 (ou null) */
function preco_db($s)
{
    $s = trim(str_replace(['R$', ' '], '', (string)$s));
    if ($s === '') {
        return null;
    }
    if (strpos($s, ',') !== false) {
        $s = str_replace('.', '', $s);
        $s = str_replace(',', '.', $s);
    } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
        $s = str_replace('.', '', $s);
    }
    return is_numeric($s) ? round((float)$s, 2) : null;
}

function data_br($dt, $comHora = true)
{
    if (!$dt) {
        return '';
    }
    $t = strtotime($dt);
    return $comHora ? date('d/m/Y H:i', $t) : date('d/m/Y', $t);
}

/* ---------- Requisição ---------- */

function post($k, $padrao = '')
{
    return isset($_POST[$k]) && !is_array($_POST[$k]) ? trim((string)$_POST[$k]) : $padrao;
}

function get($k, $padrao = '')
{
    return isset($_GET[$k]) && !is_array($_GET[$k]) ? trim((string)$_GET[$k]) : $padrao;
}

function int_ou_null($v)
{
    $v = trim((string)$v);
    return ($v === '' || !preg_match('/^-?\d+$/', $v)) ? null : (int)$v;
}

function redirecionar($url)
{
    header('Location: ' . $url);
    exit;
}

function e_post()
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

/* ---------- Proteção de formulários (CSRF) ---------- */

function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo()
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function csrf_verificar()
{
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(400);
        exit('Sessão expirada. Volte, recarregue a página e tente de novo.');
    }
}

/* ---------- Mensagens entre páginas ---------- */

function aviso($tipo, $msg)
{
    $_SESSION['avisos'][] = ['tipo' => $tipo, 'msg' => $msg];
}

function avisos_html()
{
    $html = '';
    foreach ($_SESSION['avisos'] ?? [] as $a) {
        $html .= '<div class="aviso aviso-' . h($a['tipo']) . '">' . h($a['msg']) . '</div>';
    }
    unset($_SESSION['avisos']);
    return $html;
}

/* ---------- Configurações do site ---------- */

function config($chave, $padrao = '')
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (linhas('SELECT chave, valor FROM configuracoes') as $r) {
                $cache[$r['chave']] = $r['valor'];
            }
        } catch (Exception $e) {
            $cache = [];
        }
    }
    return array_key_exists($chave, $cache) && $cache[$chave] !== null ? $cache[$chave] : $padrao;
}

function config_salvar($chave, $valor)
{
    q('INSERT INTO configuracoes (chave, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)', [$chave, $valor]);
}

/* ---------- Login ---------- */

function usuario_logado()
{
    return $_SESSION['usuario'] ?? null;
}

function exigir_login()
{
    if (empty($_SESSION['usuario']['id'])) {
        redirecionar('login.php');
    }
    // sessão expira após 4 horas sem uso
    if (!empty($_SESSION['ultimo_uso']) && time() - $_SESSION['ultimo_uso'] > 14400) {
        $_SESSION = [];
        session_destroy();
        redirecionar('login.php?expirou=1');
    }
    $_SESSION['ultimo_uso'] = time();
}

/* ---------- Opções (tipos, chassis, motores, carrocerias) ---------- */

function tabelas_opcoes()
{
    return [
        'tipos'       => ['titulo' => 'Tipos',       'singular' => 'tipo',       'coluna' => 'tipo_id'],
        'chassis'     => ['titulo' => 'Chassis',     'singular' => 'chassi',     'coluna' => 'chassi_id'],
        'motores'     => ['titulo' => 'Motores',     'singular' => 'motor',      'coluna' => 'motor_id'],
        'carrocerias' => ['titulo' => 'Carrocerias', 'singular' => 'carroceria', 'coluna' => 'carroceria_id'],
    ];
}

function opcoes($tabela)
{
    $t = tabelas_opcoes();
    if (!isset($t[$tabela])) {
        return [];
    }
    $ordem = $tabela === 'tipos' ? 'ordem, nome' : 'nome';
    return linhas("SELECT id, nome FROM $tabela ORDER BY $ordem");
}

function status_veiculo()
{
    return ['disponivel' => 'Disponível', 'reservado' => 'Reservado', 'vendido' => 'Vendido'];
}

function origens_contato()
{
    return [
        'contato'   => 'Fale Conosco',
        'novidades' => 'Receber novidades',
        'interesse' => 'Interesse em veículo',
        'oferta'    => 'Oferta para ônibus procurado',
    ];
}

function status_procurado()
{
    return ['pendente' => 'Aguardando aprovação', 'publicado' => 'Publicado', 'encerrado' => 'Encerrado'];
}

/** Endereço público da foto de um veículo */
function foto_url($arquivo)
{
    return FOTOS_URL . '/' . rawurlencode((string)$arquivo);
}
