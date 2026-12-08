<?php
/* Link "Não quero mais receber" dos e-mails de novidades */
require_once __DIR__ . '/inc/site.php';
require_once __DIR__ . '/inc/email_novidades.php';

$email = mb_strtolower(trim(get('e')));
$valido = $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && token_descadastro_ok($email, get('t'));
$feito = false;

if ($valido && e_post()) {
    // Pedido automático do programa de e-mail (botão "cancelar inscrição" do Gmail etc.)
    if (post('List-Unsubscribe') !== 'One-Click') {
        // Confirmação na página (evita que leitores automáticos descadastrem sem querer)
        csrf_verificar();
    }
    q('INSERT IGNORE INTO descadastros (email) VALUES (?)', [$email]);
    $feito = true;
}

$titulo = 'Cancelar recebimento de novidades';
$pagina = '';
$sem_parceiros = true;
require __DIR__ . '/inc/partes/topo.php';
?>
<section class="secao">
  <div class="container" style="max-width:640px;text-align:center">
    <?php if (!$valido): ?>
      <h1>Link inválido</h1>
      <p>Este link de descadastro não está completo. Se quiser parar de receber nossos e-mails, <a href="<?= h(url('fale-conosco.php')) ?>">fale com a gente</a>.</p>
    <?php elseif ($feito): ?>
      <h1>Pronto</h1>
      <p>O e-mail <strong><?= h($email) ?></strong> não vai mais receber as novidades da ASA.</p>
      <p><a class="botao" href="<?= h(url('veiculos.php')) ?>">Ver os ônibus à venda</a></p>
    <?php else: ?>
      <h1>Não receber mais novidades?</h1>
      <p>Confirme para parar de enviar e-mails para <strong><?= h($email) ?></strong>.</p>
      <form method="post">
        <?= csrf_campo() ?>
        <button class="botao botao-vermelho" type="submit">Sim, não quero mais receber</button>
      </form>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/inc/partes/rodape.php'; ?>
