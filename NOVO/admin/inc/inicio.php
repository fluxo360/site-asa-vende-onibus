<?php
/* Incluído no começo de toda página do admin que exige login. */
require_once dirname(__DIR__, 2) . '/inc/bootstrap.php';
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
try {
    db();
} catch (Exception $e) {
    http_response_code(500);
    exit('Não foi possível conectar ao banco de dados. Confira a senha em inc/config.php.');
}
exigir_login();
if (e_post()) {
    // Envio maior que o limite do servidor: o PHP descarta tudo
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        aviso('erro', 'O envio passou do limite do servidor (' . ini_get('post_max_size') . '). Envie menos fotos por vez.');
        redirecionar($_SERVER['REQUEST_URI'] ?? 'index.php');
    }
    csrf_verificar();
}
