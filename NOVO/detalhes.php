<?php
/* Endereço do site antigo: detalhes.php?id=N -> veiculo.php?id=N */
require_once __DIR__ . '/inc/config.php';
header('Location: ' . SITE_PATH . '/veiculo.php?id=' . (int)($_GET['id'] ?? 0), true, 301);
exit;
