<?php
require_once __DIR__ . '/inc/site.php';

$id = (int)get('id');
$v = $id ? linha(sql_veiculos() . ' WHERE v.id = ?', [$id]) : null;
$vendido = $v && $v['status'] === 'vendido';

if (!$v || $vendido) {
    http_response_code($v ? 200 : 404);
    $titulo = $v ? $v['titulo'] . ' (vendido)' : 'Veículo não encontrado';
    $pagina = 'veiculos';
    $outros = linhas(sql_veiculos() . " WHERE v.status <> 'vendido'" . ($v && $v['tipo_id'] ? ' AND v.tipo_id = ' . (int)$v['tipo_id'] : '') . ' ORDER BY v.destaque DESC, v.id DESC LIMIT 4');
    require __DIR__ . '/inc/partes/topo.php'; ?>
    <section class="pagina-topo"><div class="container"><h1><?= $v ? 'Este ônibus já foi vendido' : 'Veículo não encontrado' ?></h1>
      <p><?= $v ? h($v['titulo']) . ' não está mais disponível. Veja outras opções parecidas.' : 'O anúncio pode ter sido removido. Veja os ônibus disponíveis.' ?></p></div></section>
    <section class="secao"><div class="container">
      <?php if ($outros): ?><div class="cards"><?php foreach ($outros as $o) echo card_veiculo($o); ?></div><?php endif; ?>
      <p style="text-align:center;margin-top:24px"><a class="botao" href="<?= h(url('veiculos.php')) ?>">Ver todos os veículos</a></p>
    </div></section>
    <?php require __DIR__ . '/inc/partes/rodape.php';
    exit;
}

$fotos = linhas('SELECT arquivo_mini, arquivo_full FROM veiculo_fotos WHERE veiculo_id = ? ORDER BY (id = ?) DESC, ordem, id', [$id, (int)$v['foto_principal_id']]);
$urls = array_map(function ($f) { return foto_url($f['arquivo_full']); }, $fotos);
$semelhantes = linhas(sql_veiculos() . " WHERE v.status <> 'vendido' AND v.id <> ? AND v.tipo_id <=> ? ORDER BY v.destaque DESC, v.id DESC LIMIT 4", [$id, $v['tipo_id']]);

$ref = $v['ref'] !== '' ? ' (ref. ' . $v['ref'] . ')' : '';
$zap_msg = 'Olá! Tenho interesse no ônibus ' . $v['titulo'] . $ref . ' que vi no site: ' . url_absoluta('veiculo.php?id=' . $id);

$titulo = $v['titulo'];
$descricao = trim($v['titulo'] . ' - ' . ($v['tipo'] ?? '') . ', ' . ($v['lotacao'] ? $v['lotacao'] . ' lugares, ' : '') . 'chassi ' . ($v['chassi'] ?? '') . ' ' . ($v['ano_chassi'] ?? '') . '. ' . preco_br($v['preco']) . '.');
$og_imagem = $fotos ? url_host() . $urls[0] : '';
$pagina = 'veiculos';
require __DIR__ . '/inc/partes/topo.php';
?>
<section class="pagina-topo">
  <div class="container">
    <div class="trilha"><a href="<?= h(url('veiculos.php')) ?>">Veículos</a><?php if ($v['tipo']): ?> › <a href="<?= h(url('veiculos.php?tipo=' . $v['tipo_id'])) ?>"><?= h($v['tipo']) ?></a><?php endif; ?></div>
    <h1><?= h($v['titulo']) ?></h1>
  </div>
</section>

<section class="secao">
  <div class="container detalhe">
    <div data-galeria="<?= h(json_encode($urls, JSON_UNESCAPED_SLASHES)) ?>">
      <div class="galeria-principal">
        <?php if ($fotos): ?>
          <img src="<?= h($urls[0]) ?>" alt="<?= h($v['titulo']) ?>" width="1600" height="1067">
          <?php if (count($fotos) > 1): ?>
            <button type="button" class="seta seta-esq" aria-label="Foto anterior">‹</button>
            <button type="button" class="seta seta-dir" aria-label="Próxima foto">›</button>
            <span class="contador">1 / <?= count($fotos) ?></span>
          <?php endif; ?>
        <?php else: ?>
          <span class="card-sem-foto">Fotos em breve</span>
        <?php endif; ?>
      </div>
      <?php if (count($fotos) > 1): ?>
        <div class="miniaturas">
          <?php foreach ($fotos as $i => $f): ?>
            <button type="button" aria-label="Ver foto <?= $i + 1 ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>><img src="<?= h(foto_url($f['arquivo_mini'])) ?>" alt="" loading="lazy"></button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <?php if (trim((string)$v['caracteristicas']) !== ''): ?>
        <h2 style="margin-top:28px">Características</h2>
        <div class="descricao" style="margin-top:0"><?= h($v['caracteristicas']) ?></div>
      <?php endif; ?>
    </div>

    <aside class="painel">
      <?php if ($v['status'] === 'reservado'): ?><span class="selo-reservado" style="position:static;display:inline-block">Reservado</span><?php endif; ?>
      <span class="muted">Preço</span>
      <strong class="preco"><?= h(preco_br($v['preco'])) ?></strong>
      <table class="ficha">
        <?php
        $ficha = [
            'Referência' => $v['ref'], 'Tipo' => $v['tipo'], 'Lotação' => $v['lotacao'] ? $v['lotacao'] . ' lugares' : '',
            'Chassi' => trim($v['chassi'] . ' / ' . $v['ano_chassi'], ' /'), 'Motor' => $v['motor'],
            'Carroceria' => trim($v['carroceria'] . ' / ' . $v['ano_carroceria'], ' /'),
        ];
        foreach ($ficha as $k => $val): if ((string)$val === '') continue; ?>
          <tr><th scope="row"><?= h($k) ?></th><td><?= h($val) ?></td></tr>
        <?php endforeach; ?>
      </table>
      <a class="botao botao-zap" href="<?= h(whatsapp_link($zap_msg)) ?>" target="_blank" rel="noopener">Chamar no WhatsApp</a>
      <?php if (config('telefone1')): ?><a class="botao botao-contorno" href="<?= h(tel_link(config('telefone1'))) ?>">Ligar para <?= h(config('telefone1_nome')) ?></a><?php endif; ?>
      <a class="botao botao-contorno" href="#formulario">Enviar mensagem</a>
    </aside>
  </div>
</section>

<section class="secao secao-cinza" id="formulario">
  <div class="container" style="max-width:820px">
    <h2>Tenho interesse neste ônibus</h2>
    <p class="muted">Deixe seus dados e um vendedor fala com você.</p>
    <form method="post" action="<?= h(url('enviar.php')) ?>">
      <?= form_protecao() ?>
      <input type="hidden" name="tipo_form" value="interesse">
      <input type="hidden" name="veiculo_id" value="<?= $id ?>">
      <input type="hidden" name="voltar" value="<?= h(url('veiculo.php?id=' . $id)) ?>">
      <div class="form-grade">
        <label class="campo">Nome *<input type="text" name="nome" required maxlength="100" value="<?= h(antigo('nome')) ?>" autocomplete="name"></label>
        <label class="campo">Telefone / WhatsApp *<input type="tel" name="telefone" required maxlength="40" value="<?= h(antigo('telefone')) ?>" autocomplete="tel"></label>
        <label class="campo">E-mail<input type="email" name="email" maxlength="150" value="<?= h(antigo('email')) ?>" autocomplete="email"></label>
        <label class="campo">Empresa<input type="text" name="empresa" maxlength="150" value="<?= h(antigo('empresa')) ?>" autocomplete="organization"></label>
        <label class="campo">Cidade / UF<input type="text" name="cidade" maxlength="100" value="<?= h(antigo('cidade')) ?>"></label>
        <label class="campo inteiro">Mensagem<textarea name="mensagem" maxlength="5000"><?= h(antigo('mensagem')) ?></textarea></label>
      </div>
      <button class="botao botao-vermelho" type="submit" style="margin-top:14px">Enviar interesse</button>
    </form>
  </div>
</section>

<?php if ($semelhantes): ?>
<section class="secao">
  <div class="container">
    <div class="secao-cabeca"><h2>Veja também</h2></div>
    <div class="cards"><?php foreach ($semelhantes as $s) echo card_veiculo($s); ?></div>
  </div>
</section>
<?php endif; ?>

<div class="lightbox" role="dialog" aria-modal="true" aria-label="Foto ampliada">
  <button type="button" class="fechar" aria-label="Fechar">×</button>
  <button type="button" class="ant" aria-label="Foto anterior">‹</button>
  <img src="" alt="<?= h($v['titulo']) ?>">
  <button type="button" class="prox" aria-label="Próxima foto">›</button>
</div>
<?php require __DIR__ . '/inc/partes/rodape.php'; ?>
