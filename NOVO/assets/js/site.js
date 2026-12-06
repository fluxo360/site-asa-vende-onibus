(function () {
  // Menu no celular
  var bt = document.querySelector('.menu-botao'), menu = document.getElementById('menu-site');
  if (bt && menu) {
    bt.addEventListener('click', function () {
      var aberto = menu.classList.toggle('aberto');
      bt.setAttribute('aria-expanded', aberto ? 'true' : 'false');
    });
  }

  // Banner da página inicial
  var banner = document.querySelector('.banner');
  if (banner) {
    var slides = banner.querySelectorAll('.banner-slide'), pontos = banner.querySelectorAll('.banner-pontos button'), atual = 0, timer;
    var mostrar = function (i) {
      slides[atual].classList.remove('ativo'); if (pontos[atual]) pontos[atual].removeAttribute('aria-current');
      atual = (i + slides.length) % slides.length;
      slides[atual].classList.add('ativo'); if (pontos[atual]) pontos[atual].setAttribute('aria-current', 'true');
    };
    var iniciar = function () { clearInterval(timer); if (slides.length > 1) timer = setInterval(function () { mostrar(atual + 1); }, 6000); };
    pontos.forEach(function (p, i) { p.addEventListener('click', function () { mostrar(i); iniciar(); }); });
    banner.addEventListener('mouseenter', function () { clearInterval(timer); });
    banner.addEventListener('mouseleave', iniciar);
    iniciar();
  }

  // Galeria da página do veículo
  var gal = document.querySelector('[data-galeria]');
  if (gal && JSON.parse(gal.getAttribute('data-galeria')).length) {
    var fotos = JSON.parse(gal.getAttribute('data-galeria')), idx = 0;
    var img = gal.querySelector('.galeria-principal img'), cont = gal.querySelector('.contador');
    var minis = gal.querySelectorAll('.miniaturas button');
    var lb = document.querySelector('.lightbox'), lbImg = lb ? lb.querySelector('img') : null;
    var ir = function (i) {
      idx = (i + fotos.length) % fotos.length;
      img.src = fotos[idx];
      if (cont) cont.textContent = (idx + 1) + ' / ' + fotos.length;
      minis.forEach(function (m, j) { if (j === idx) m.setAttribute('aria-current', 'true'); else m.removeAttribute('aria-current'); });
      if (lbImg && lb.classList.contains('aberto')) lbImg.src = fotos[idx];
    };
    minis.forEach(function (m, j) { m.addEventListener('click', function () { ir(j); }); });
    var esq = gal.querySelector('.seta-esq'), dir = gal.querySelector('.seta-dir');
    if (esq) esq.addEventListener('click', function () { ir(idx - 1); });
    if (dir) dir.addEventListener('click', function () { ir(idx + 1); });
    var abrir = function () { if (!lb) return; lbImg.src = fotos[idx]; lb.classList.add('aberto'); lb.querySelector('.fechar').focus(); };
    var fechar = function () { lb.classList.remove('aberto'); };
    img.addEventListener('click', abrir);
    if (lb) {
      lb.querySelector('.fechar').addEventListener('click', fechar);
      lb.querySelector('.ant').addEventListener('click', function () { ir(idx - 1); });
      lb.querySelector('.prox').addEventListener('click', function () { ir(idx + 1); });
      lb.addEventListener('click', function (e) { if (e.target === lb) fechar(); });
      document.addEventListener('keydown', function (e) {
        if (!lb.classList.contains('aberto')) return;
        if (e.key === 'Escape') fechar();
        if (e.key === 'ArrowLeft') ir(idx - 1);
        if (e.key === 'ArrowRight') ir(idx + 1);
      });
    }
    // deslizar com o dedo
    var x0 = null;
    gal.querySelector('.galeria-principal').addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    gal.querySelector('.galeria-principal').addEventListener('touchend', function (e) {
      if (x0 === null) return;
      var dx = e.changedTouches[0].clientX - x0;
      if (Math.abs(dx) > 40) ir(idx + (dx < 0 ? 1 : -1));
      x0 = null;
    });
  }

  // Máscara de preço
  document.querySelectorAll('input[data-preco]').forEach(function (inp) {
    inp.addEventListener('input', function () {
      var d = inp.value.replace(/\D/g, '');
      if (!d) { inp.value = ''; return; }
      inp.value = parseInt(d, 10).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    });
  });

  // Filtros: envia ao mudar um campo (no computador)
  document.querySelectorAll('form[data-auto]').forEach(function (f) {
    f.querySelectorAll('select').forEach(function (s) { s.addEventListener('change', function () { f.submit(); }); });
  });

  // Ordenar a tabela de preços
  var ordem = document.getElementById('ordem-tabela');
  if (ordem) {
    ordem.addEventListener('change', function () {
      var campo = ordem.value;
      document.querySelectorAll('.tabela tbody').forEach(function (tb) {
        var linhas = Array.prototype.slice.call(tb.querySelectorAll('tr'));
        linhas.sort(function (a, b) {
          var va = parseFloat(a.getAttribute('data-' + campo.replace('-desc', ''))) || 0;
          var vb = parseFloat(b.getAttribute('data-' + campo.replace('-desc', ''))) || 0;
          return campo.indexOf('-desc') > -1 ? vb - va : va - vb;
        });
        linhas.forEach(function (l) { tb.appendChild(l); });
      });
    });
  }
})();
