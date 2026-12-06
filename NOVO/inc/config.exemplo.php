<?php
/*
 * Configuração do site ASA Vende Ônibus.
 * Preencha a senha do banco em DB_PASS (a mesma que você criou no cPanel
 * para o usuário asavende_onbus75).
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'asavende_onbus75');
define('DB_USER', 'asavende_onbus75');
define('DB_PASS', 'COLOQUE_A_SENHA_AQUI');

// Mostrar erros na tela? Deixe false com o site no ar.
define('MODO_DEBUG', false);

// Pastas de imagens. Ficam na raiz do public_html, assim funcionam
// tanto agora (site em /NOVO) quanto depois da troca.
$__raiz = rtrim(str_replace('\\', '/', (string)($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
if ($__raiz === '') {
    $__raiz = str_replace('\\', '/', dirname(__DIR__, 2));
}
define('FOTOS_DIR', $__raiz . '/fotos');      // fotos dos veículos (a mesma pasta do site antigo)
define('FOTOS_URL', '/fotos');
define('UPLOADS_DIR', $__raiz . '/uploads');  // banners e logos de parceiros
define('UPLOADS_URL', '/uploads');

// Caminho do site a partir da raiz do domínio ("/NOVO" agora, "" depois da troca).
$__site = str_replace('\\', '/', (string)realpath(dirname(__DIR__)));
$__raizReal = str_replace('\\', '/', (string)realpath($__raiz));
define('SITE_PATH', ($__raizReal !== '' && strpos($__site, $__raizReal) === 0) ? rtrim(substr($__site, strlen($__raizReal)), '/') : '');
unset($__raiz, $__site, $__raizReal);
