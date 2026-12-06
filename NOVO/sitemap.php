<?php
/* Mapa do site para o Google */
require_once __DIR__ . '/inc/site.php';
header('Content-Type: application/xml; charset=UTF-8');
$paginas = ['index.php', 'veiculos.php', 'tabela.php', 'quem-somos.php', 'procurados.php', 'fale-conosco.php'];
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($paginas as $p) {
    echo '  <url><loc>' . h(url_absoluta($p)) . "</loc></url>\n";
}
foreach (linhas("SELECT id, atualizado_em FROM veiculos WHERE status <> 'vendido' ORDER BY id") as $v) {
    echo '  <url><loc>' . h(url_absoluta('veiculo.php?id=' . $v['id'])) . '</loc><lastmod>' . date('Y-m-d', strtotime($v['atualizado_em'])) . "</lastmod></url>\n";
}
echo "</urlset>\n";
