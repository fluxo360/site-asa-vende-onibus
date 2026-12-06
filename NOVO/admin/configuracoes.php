<?php
require __DIR__ . '/inc/inicio.php';
$titulo = 'Textos e contatos';
$menu = 'site';

$grupos = [
    'Empresa' => [
        'empresa_nome'   => ['Razão social', 'text'],
        'empresa_slogan' => ['Frase do topo', 'text'],
        'endereco'       => ['Endereço', 'text'],
    ],
    'Contatos' => [
        'telefone1_nome'   => ['Vendedor 1 - nome', 'text'],
        'telefone1'        => ['Vendedor 1 - telefone', 'tel'],
        'telefone2_nome'   => ['Vendedor 2 - nome', 'text'],
        'telefone2'        => ['Vendedor 2 - telefone', 'tel'],
        'whatsapp'         => ['WhatsApp (só números, com 55 e DDD)', 'text'],
        'email_principal'  => ['E-mail principal', 'email'],
        'email_secundario' => ['E-mail secundário', 'email'],
        'instagram'        => ['Instagram (endereço completo)', 'url'],
    ],
    'Avisos do site' => [
        'email_aviso' => ['E-mail que recebe os avisos de contatos', 'email'],
    ],
    'Textos' => [
        'quem_somos'         => ['Texto da página Quem Somos', 'textarea'],
        'tabela_observacao'  => ['Observação no fim da Tabela de Preços', 'textarea'],
    ],
];

if (e_post()) {
    foreach ($grupos as $campos) {
        foreach ($campos as $chave => $c) {
            $v = post($chave);
            if ($chave === 'whatsapp') {
                $v = preg_replace('/\D/', '', $v);
            }
            config_salvar($chave, $v);
        }
    }
    aviso('ok', 'Alterações salvas.');
    redirecionar('configuracoes.php');
}

require __DIR__ . '/inc/topo.php';
?>
<div class="cabecalho"><h1>Textos e contatos do site</h1></div>
<form method="post" class="form">
  <?= csrf_campo() ?>
  <?php foreach ($grupos as $grupo => $campos): ?>
  <div class="cartao">
    <h2><?= h($grupo) ?></h2>
    <div class="form-colunas">
      <?php foreach ($campos as $chave => $c): ?>
        <?php if ($c[1] === 'textarea'): ?>
          <label style="grid-column:1/-1"><?= h($c[0]) ?><textarea name="<?= $chave ?>" rows="<?= $chave === 'quem_somos' ? 12 : 3 ?>"><?= h(config($chave)) ?></textarea></label>
        <?php else: ?>
          <label><?= h($c[0]) ?><input type="<?= $c[1] ?>" name="<?= $chave ?>" value="<?= h(config($chave)) ?>"></label>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endforeach; ?>
  <button class="botao botao-primario" type="submit">Salvar tudo</button>
</form>
<?php require __DIR__ . '/inc/rodape.php'; ?>
