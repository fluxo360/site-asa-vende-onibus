<?php
/* Endereço do site antigo (cadastro de novidades) */
require_once __DIR__ . '/inc/config.php';
header('Location: ' . SITE_PATH . '/fale-conosco.php', true, 301);
exit;
