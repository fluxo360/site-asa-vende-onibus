<?php
require_once __DIR__ . '/inc/site.php';

$paragrafos = array_filter(array_map('trim', preg_split("/\n\s*\n/", (string)config('quem_somos'))));
$anos = (int)date('Y') - 1991;
$aVenda = (int)valor("SELECT COUNT(*) FROM veiculos WHERE status <> 'vendido'");

$titulo = 'Quem Somos';
$descricao = 'A ASA é representante oficial do Grupo 1001 desde 1991 e vende ônibus seminovos da 1001, Cometa, Catarinense e outras empresas do Grupo JCA.';
$pagina = 'quem';
require __DIR__ . '/inc/partes/topo.php';
?>
<section class="pagina-topo">
  <div class="container">
    <h1>Quem Somos</h1>
    <p><?= h(config('empresa_slogan')) ?></p>
  </div>
</section>

<section class="secao">
  <div class="container duas-colunas">
    <div class="texto">
      <?php foreach ($paragrafos as $p): ?><p><?= nl2br(h($p)) ?></p><?php endforeach; ?>
      <div class="numeros">
        <div><strong>1991</strong>ano de fundação</div>
        <div><strong><?= $anos ?></strong>anos vendendo ônibus</div>
        <div><strong><?= $aVenda ?></strong>ônibus à venda hoje</div>
      </div>
    </div>
    <aside class="caixa">
      <h2 style="font-size:20px"><?= h(config('empresa_nome')) ?></h2>
      <ul>
        <li><?= h(config('endereco')) ?></li>
        <?php foreach ([1, 2] as $n): if (config("telefone$n") === '') continue; ?>
          <li><?= h(config("telefone{$n}_nome")) ?>: <a href="<?= h(tel_link(config("telefone$n"))) ?>"><?= h(config("telefone$n")) ?></a></li>
        <?php endforeach; ?>
        <?php if (config('email_principal')): ?><li><a href="mailto:<?= h(config('email_principal')) ?>"><?= h(config('email_principal')) ?></a></li><?php endif; ?>
      </ul>
      <p style="margin-bottom:0"><a class="botao botao-largo" href="<?= h(url('veiculos.php')) ?>">Ver os ônibus à venda</a></p>
    </aside>
  </div>
</section>
<?php require __DIR__ . '/inc/partes/rodape.php'; ?>
