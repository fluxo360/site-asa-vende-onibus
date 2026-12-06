<?php
/* Endereço do site antigo: result.php?tipo=31... -> veiculos.php?tipo=31 */
require_once __DIR__ . '/inc/config.php';
$q = [];
if (isset($_GET['tipo']) && ctype_digit((string)$_GET['tipo'])) {
    $q['tipo'] = (int)$_GET['tipo'];
}
if (isset($_GET['ano_inicio']) && ctype_digit((string)$_GET['ano_inicio']) && (int)$_GET['ano_inicio'] > 1960) {
    $q['ano'] = (int)$_GET['ano_inicio'];
}
header('Location: ' . SITE_PATH . '/veiculos.php' . ($q ? '?' . http_build_query($q) : ''), true, 301);
exit;
