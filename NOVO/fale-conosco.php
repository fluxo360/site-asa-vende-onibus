<?php
require_once __DIR__ . '/inc/site.php';

$titulo = 'Fale Conosco';
$descricao = 'Fale com a ASA Vende Ônibus: telefone, WhatsApp, e-mail e endereço em Icaraí, Niterói-RJ.';
$pagina = 'contato';
$mapa = 'https://www.google.com/maps?q=' . rawurlencode(config('endereco')) . '&output=embed';
require __DIR__ . '/inc/partes/topo.php';
?>
<section class="pagina-topo">
  <div class="container">
    <h1>Fale Conosco</h1>
    <p>Mande sua mensagem ou chame direto no WhatsApp.</p>
  </div>
</section>

<section class="secao">
  <div class="container duas-colunas">
    <div id="formulario">
      <h2>Envie sua mensagem</h2>
      <form method="post" action="<?= h(url('enviar.php')) ?>">
        <?= form_protecao() ?>
        <input type="hidden" name="tipo_form" value="contato">
        <input type="hidden" name="voltar" value="<?= h(url('fale-conosco.php')) ?>">
        <div class="form-grade">
          <label class="campo">Nome *<input type="text" name="nome" required maxlength="100" value="<?= h(antigo('nome')) ?>" autocomplete="name"></label>
          <label class="campo">Telefone / WhatsApp *<input type="tel" name="telefone" required maxlength="40" value="<?= h(antigo('telefone')) ?>" autocomplete="tel"></label>
          <label class="campo">E-mail<input type="email" name="email" maxlength="150" value="<?= h(antigo('email')) ?>" autocomplete="email"></label>
          <label class="campo">Empresa<input type="text" name="empresa" maxlength="150" value="<?= h(antigo('empresa')) ?>" autocomplete="organization"></label>
          <label class="campo inteiro">Assunto<input type="text" name="assunto" maxlength="200" value="<?= h(antigo('assunto')) ?>"></label>
          <label class="campo inteiro">Mensagem *<textarea name="mensagem" required maxlength="5000"><?= h(antigo('mensagem')) ?></textarea></label>
        </div>
        <button class="botao botao-vermelho" type="submit" style="margin-top:14px">Enviar mensagem</button>
      </form>
    </div>
    <aside class="caixa">
      <h2 style="font-size:20px">Atendimento</h2>
      <ul>
        <?php foreach ([1, 2] as $n): if (config("telefone$n") === '') continue; ?>
          <li><strong><?= h(config("telefone{$n}_nome")) ?>:</strong> <a href="<?= h(tel_link(config("telefone$n"))) ?>"><?= h(config("telefone$n")) ?></a></li>
        <?php endforeach; ?>
        <?php foreach (['email_principal', 'email_secundario'] as $e): if (config($e) === '') continue; ?>
          <li><a href="mailto:<?= h(config($e)) ?>"><?= h(config($e)) ?></a></li>
        <?php endforeach; ?>
        <li><?= h(config('endereco')) ?></li>
      </ul>
      <a class="botao botao-zap botao-largo" style="margin-top:12px" href="<?= h(whatsapp_link('Olá! Vim pelo site da ASA Vende Ônibus e gostaria de mais informações.')) ?>" target="_blank" rel="noopener">Chamar no WhatsApp</a>
      <?php if (config('endereco')): ?>
        <iframe class="mapa" src="<?= h($mapa) ?>" title="Mapa com o endereço da ASA" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
      <?php endif; ?>
    </aside>
  </div>
</section>
<?php require __DIR__ . '/inc/partes/rodape.php'; ?>
