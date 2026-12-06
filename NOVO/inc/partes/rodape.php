<?php
$__parceiros = linhas('SELECT nome, logo, link FROM parceiros WHERE ativo = 1 ORDER BY ordem, nome');
$__msgZap = 'Olá! Vim pelo site da ASA Vende Ônibus e gostaria de mais informações.';
?>
</main>

<?php if ($__parceiros && empty($sem_parceiros)): ?>
<section class="parceiros" aria-labelledby="titulo-parceiros">
  <div class="container">
    <h2 id="titulo-parceiros">Empresas parceiras</h2>
    <ul class="parceiros-lista">
      <?php foreach ($__parceiros as $__p): ?>
        <li>
          <?php if ($__p['link']): ?><a href="<?= h($__p['link']) ?>" target="_blank" rel="noopener"><?php endif; ?>
          <?php if ($__p['logo']): ?>
            <img src="<?= h(UPLOADS_URL . '/parceiros/' . rawurlencode($__p['logo'])) ?>" alt="<?= h($__p['nome']) ?>" loading="lazy">
          <?php else: ?>
            <span><?= h($__p['nome']) ?></span>
          <?php endif; ?>
          <?php if ($__p['link']): ?></a><?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>

<section class="novidades">
  <div class="container novidades-in">
    <div>
      <h2>Receba os novos ônibus primeiro</h2>
      <p>Deixe seu contato e avisamos quando chegarem veículos novos.</p>
    </div>
    <form method="post" action="<?= h(url('enviar.php')) ?>" class="novidades-form">
      <?= form_protecao() ?>
      <input type="hidden" name="tipo_form" value="novidades">
      <input type="hidden" name="voltar" value="<?= h($_SERVER['REQUEST_URI'] ?? url('index.php')) ?>">
      <label><span class="sr">Nome</span><input type="text" name="nome" placeholder="Seu nome" required maxlength="100"></label>
      <label><span class="sr">E-mail</span><input type="email" name="email" placeholder="Seu e-mail" required maxlength="150"></label>
      <label><span class="sr">Empresa</span><input type="text" name="empresa" placeholder="Empresa (opcional)" maxlength="150"></label>
      <button type="submit" class="botao botao-ouro">Quero receber</button>
    </form>
  </div>
</section>

<footer class="rodape">
  <div class="container rodape-grade">
    <div>
      <?php $logo_claro = true; include __DIR__ . '/logo.php'; ?>
      <p><?= h(config('empresa_slogan')) ?>.</p>
    </div>
    <div>
      <h2>Contato</h2>
      <ul>
        <?php foreach ([1, 2] as $__n): if (config("telefone$__n") === '') continue; ?>
          <li><a href="<?= h(tel_link(config("telefone$__n"))) ?>"><?= h(config("telefone$__n")) ?></a> (<?= h(config("telefone{$__n}_nome")) ?>)</li>
        <?php endforeach; ?>
        <?php foreach (['email_principal', 'email_secundario'] as $__e): if (config($__e) === '') continue; ?>
          <li><a href="mailto:<?= h(config($__e)) ?>"><?= h(config($__e)) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div>
      <h2>Endereço</h2>
      <p><?= h(config('endereco')) ?></p>
      <p class="rodape-redes">
        <a href="<?= h(whatsapp_link($__msgZap)) ?>" target="_blank" rel="noopener">WhatsApp</a>
        <?php if (config('instagram')): ?> · <a href="<?= h(config('instagram')) ?>" target="_blank" rel="noopener">Instagram</a><?php endif; ?>
      </p>
    </div>
  </div>
  <div class="container rodape-fim">
    <span>© <?= date('Y') ?> <?= h(config('empresa_nome')) ?></span>
  </div>
</footer>

<a class="zap-flutuante" href="<?= h(whatsapp_link($zap_msg ?? $__msgZap)) ?>" target="_blank" rel="noopener" aria-label="Falar no WhatsApp">
  <svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.2-.4.7-1.4.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.4.8 3.2.6.5-.1 1.5-.6 1.8-1.2.2-.6.2-1.1.1-1.2l-.5-.3Z"/></svg>
  <span>WhatsApp</span>
</a>
<script src="<?= h(asset('js/site.js')) ?>" defer></script>
</body>
</html>
