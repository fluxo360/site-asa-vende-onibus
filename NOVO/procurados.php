<?php
require_once __DIR__ . '/inc/site.php';

$lista = linhas("SELECT p.id, p.cidade, p.ano_minimo, p.preco_maximo, p.descricao, p.criado_em, t.nome AS tipo
                 FROM procurados p LEFT JOIN tipos t ON t.id = p.tipo_id
                 WHERE p.status = 'publicado' ORDER BY p.criado_em DESC");
$voltar = url('procurados.php');

$titulo = 'Ônibus Procurado';
$descricao = 'Clientes publicam o ônibus que procuram e empresas do setor podem oferecer. Veja os pedidos abertos ou publique o seu.';
$pagina = 'procurados';
require __DIR__ . '/inc/partes/topo.php';
?>
<section class="pagina-topo">
  <div class="container">
    <h1>Ônibus Procurado</h1>
    <p>Quem procura um ônibus publica o pedido aqui. Se você tem um veículo que atende, envie sua oferta: a ASA faz o contato entre as partes.</p>
  </div>
</section>

<section class="secao">
  <div class="container">
    <div class="secao-cabeca">
      <div><h2>Pedidos abertos</h2><p><?= count($lista) === 1 ? '1 pedido' : count($lista) . ' pedidos' ?></p></div>
      <a class="botao" href="#formulario">Publicar o que procuro</a>
    </div>

    <?php if (!$lista): ?>
      <div class="vazio">Nenhum pedido aberto no momento. <a href="#formulario">Seja o primeiro a publicar</a>.</div>
    <?php else: ?>
      <div class="cards">
        <?php foreach ($lista as $p): ?>
        <article class="procurado" id="pedido-<?= $p['id'] ?>">
          <div class="procurado-meta">
            <span><?= h($p['tipo'] ?: 'Qualquer tipo') ?></span>
            <?php if ($p['ano_minimo']): ?><span>A partir de <?= (int)$p['ano_minimo'] ?></span><?php endif; ?>
            <?php if ($p['preco_maximo'] !== null): ?><span>Até <?= h(preco_br($p['preco_maximo'])) ?></span><?php endif; ?>
          </div>
          <p><?= h($p['descricao']) ?></p>
          <small class="muted">Pedido nº <?= $p['id'] ?><?= $p['cidade'] ? ' · ' . h($p['cidade']) : '' ?> · <?= h(data_br($p['criado_em'], false)) ?></small>
          <details>
            <summary>Tenho este ônibus</summary>
            <form method="post" action="<?= h(url('enviar.php')) ?>">
              <?= form_protecao() ?>
              <input type="hidden" name="tipo_form" value="oferta">
              <input type="hidden" name="procurado_id" value="<?= $p['id'] ?>">
              <input type="hidden" name="voltar" value="<?= h($voltar) ?>">
              <div class="form-grade" style="grid-template-columns:1fr">
                <label class="campo">Nome *<input type="text" name="nome" required maxlength="100" autocomplete="name"></label>
                <label class="campo">Empresa<input type="text" name="empresa" maxlength="150" autocomplete="organization"></label>
                <label class="campo">Telefone / WhatsApp *<input type="tel" name="telefone" required maxlength="40" autocomplete="tel"></label>
                <label class="campo">E-mail<input type="email" name="email" maxlength="150" autocomplete="email"></label>
                <label class="campo">Descreva o ônibus que você oferece *<textarea name="mensagem" required maxlength="5000" placeholder="Modelo, ano, lugares, preço…"></textarea></label>
              </div>
              <button class="botao botao-pequeno" type="submit" style="margin-top:10px">Enviar oferta</button>
            </form>
          </details>
        </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="secao secao-cinza" id="formulario">
  <div class="container" style="max-width:820px">
    <h2>Publique o ônibus que você procura</h2>
    <p class="muted">Seu pedido aparece na lista depois de aprovado pela ASA. Seu nome, telefone e e-mail não aparecem no site.</p>
    <form method="post" action="<?= h(url('enviar.php')) ?>">
      <?= form_protecao() ?>
      <input type="hidden" name="tipo_form" value="procurado">
      <input type="hidden" name="voltar" value="<?= h($voltar) ?>">
      <div class="form-grade">
        <label class="campo">Nome *<input type="text" name="nome" required maxlength="100" value="<?= h(antigo('nome')) ?>" autocomplete="name"></label>
        <label class="campo">Empresa<input type="text" name="empresa" maxlength="150" value="<?= h(antigo('empresa')) ?>" autocomplete="organization"></label>
        <label class="campo">Telefone / WhatsApp *<input type="tel" name="telefone" required maxlength="40" value="<?= h(antigo('telefone')) ?>" autocomplete="tel"></label>
        <label class="campo">E-mail<input type="email" name="email" maxlength="150" value="<?= h(antigo('email')) ?>" autocomplete="email"></label>
        <label class="campo">Cidade / UF<input type="text" name="cidade" maxlength="100" value="<?= h(antigo('cidade')) ?>"></label>
        <label class="campo">Tipo de ônibus
          <select name="tipo_id"><option value="">Qualquer</option>
            <?php foreach (opcoes('tipos') as $o): ?><option value="<?= $o['id'] ?>"<?= antigo('tipo_id') == $o['id'] ? ' selected' : '' ?>><?= h($o['nome']) ?></option><?php endforeach; ?>
          </select></label>
        <label class="campo">Ano a partir de<input type="number" name="ano_minimo" min="1960" max="<?= date('Y') + 1 ?>" value="<?= h(antigo('ano_minimo')) ?>"></label>
        <label class="campo">Pagaria até (R$)<input type="text" name="preco_maximo" data-preco inputmode="numeric" value="<?= h(antigo('preco_maximo')) ?>" placeholder="300.000"></label>
        <label class="campo inteiro">O que você procura *<textarea name="descricao" required maxlength="3000" placeholder="Ex.: rodoviário com ar e WC, 46 lugares, chassi Mercedes ou Volvo, a partir de 2015."><?= h(antigo('descricao')) ?></textarea></label>
      </div>
      <button class="botao botao-vermelho" type="submit" style="margin-top:14px">Publicar pedido</button>
    </form>
  </div>
</section>
<?php require __DIR__ . '/inc/partes/rodape.php'; ?>
