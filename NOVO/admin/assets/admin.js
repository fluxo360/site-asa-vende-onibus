(function () {
  // Menu no celular
  var bt = document.querySelector('.menu-botao'), menu = document.getElementById('menu-admin');
  if (bt && menu) {
    bt.addEventListener('click', function () {
      var aberto = menu.classList.toggle('aberto');
      bt.setAttribute('aria-expanded', aberto ? 'true' : 'false');
    });
  }

  // Confirmação antes de excluir
  document.addEventListener('submit', function (e) {
    var msg = e.target.getAttribute('data-confirmar');
    if (msg && !window.confirm(msg)) { e.preventDefault(); }
  });

  // Máscara de preço: 280000 -> 280.000,00
  document.querySelectorAll('input[data-preco]').forEach(function (inp) {
    inp.addEventListener('input', function () {
      var d = inp.value.replace(/\D/g, '');
      if (!d) { inp.value = ''; return; }
      d = (parseInt(d, 10) / 100).toFixed(2);
      var p = d.split('.');
      inp.value = p[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.') + ',' + p[1];
    });
  });

  // Galeria: arrastar para mudar a ordem
  var gal = document.querySelector('.galeria[data-ordem-url]');
  if (gal) {
    var arrastado = null;
    gal.addEventListener('dragstart', function (e) {
      arrastado = e.target.closest('.foto');
      if (arrastado) { arrastado.classList.add('arrastando'); e.dataTransfer.effectAllowed = 'move'; }
    });
    gal.addEventListener('dragend', function () {
      if (arrastado) { arrastado.classList.remove('arrastando'); }
      gal.querySelectorAll('.alvo').forEach(function (el) { el.classList.remove('alvo'); });
      arrastado = null;
    });
    gal.addEventListener('dragover', function (e) {
      var alvo = e.target.closest('.foto');
      if (!arrastado || !alvo || alvo === arrastado) { return; }
      e.preventDefault();
      var r = alvo.getBoundingClientRect();
      var depois = (e.clientX - r.left) > r.width / 2;
      gal.insertBefore(arrastado, depois ? alvo.nextSibling : alvo);
    });
    gal.addEventListener('drop', function (e) {
      e.preventDefault();
      var ids = Array.prototype.map.call(gal.querySelectorAll('.foto'), function (el) { return el.getAttribute('data-id'); });
      var fd = new FormData();
      fd.append('csrf', window.CSRF);
      fd.append('acao', 'ordem');
      ids.forEach(function (id) { fd.append('ids[]', id); });
      fetch(gal.getAttribute('data-ordem-url'), { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          var s = document.getElementById('status-ordem');
          if (s) { s.textContent = j.ok ? 'Ordem salva.' : 'Não foi possível salvar a ordem.'; }
        });
    });
  }
})();
