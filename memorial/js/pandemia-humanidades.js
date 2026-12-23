/*
 * Página "Pandemia e humanidades" — seção "Pesquisas reunidas".
 * A lista vem pronta do servidor; aqui só mostramos os filtros e filtramos/ordenamos
 * os itens já impressos. O termo buscado nunca é inserido como HTML (só textContent).
 */
(function () {
  'use strict';

  var TXT = (window.memorialPH && window.memorialPH.txt) || {};

  function fmt(modelo, n, termo) {
    return String(modelo || '').replace('%d', n).replace('%s', termo || '');
  }

  // Mesmo critério do servidor: minúsculo e sem acentos.
  function normal(s) {
    return String(s || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
  }

  function iniciar(secao) {
    var filtros = secao.querySelector('[data-ph-filtros]');
    var categorias = secao.querySelector('[data-ph-categorias]');
    var busca = secao.querySelector('[data-ph-busca]');
    var ordem = secao.querySelector('[data-ph-ordem]');
    var contagem = secao.querySelector('[data-ph-contagem]');
    var semResultado = secao.querySelector('[data-ph-sem-resultado]');
    var semResultadoTexto = secao.querySelector('[data-ph-sem-resultado-texto]');
    var limpar = secao.querySelector('[data-ph-limpar]');
    var grupos = Array.prototype.slice.call(secao.querySelectorAll('[data-grupo]'));

    if (!filtros || !categorias || !busca || !ordem) {
      return;
    }
    filtros.hidden = false;
    categorias.hidden = false;

    var limite = parseInt(secao.dataset.limite, 10) || 5;
    var estado = { cat: 'todas', busca: '', ordem: 'autor' };

    function ordenar(lista) {
      var itens = Array.prototype.slice.call(lista.children);
      itens.sort(function (a, b) {
        if (estado.ordem === 'recentes') {
          var d = (parseInt(b.dataset.ano, 10) || 0) - (parseInt(a.dataset.ano, 10) || 0);
          if (d) { return d; }
        }
        return a.dataset.ordem.localeCompare(b.dataset.ordem);
      });
      itens.forEach(function (li) { lista.appendChild(li); });
    }

    function render() {
      var termo = normal(estado.busca);
      var total = 0;
      // Em "Todas" e sem busca, cada bloco mostra só os primeiros; o botão "Ver todas" abre o resto.
      var resumido = estado.cat === 'todas' && !termo;

      grupos.forEach(function (g) {
        var naCategoria = estado.cat === 'todas' || g.dataset.grupo === estado.cat;
        var lista = g.querySelector('ol');
        var visiveis = 0;

        if (lista) {
          ordenar(lista);
          Array.prototype.forEach.call(lista.children, function (li) {
            var ok = naCategoria && (!termo || li.dataset.busca.indexOf(termo) !== -1);
            if (ok) { visiveis++; }
            li.hidden = !ok || (resumido && visiveis > limite);
          });
        }
        total += visiveis;

        // Na busca, some o grupo sem resultado; sem busca, o grupo vazio mostra o convite.
        g.hidden = !naCategoria || (termo !== '' && visiveis === 0);
        var verTodas = g.querySelector('[data-ph-ver-todas]');
        if (verTodas) { verTodas.hidden = !resumido; }
      });

      if (termo) {
        contagem.textContent = fmt(total === 1 ? TXT['um-resultado'] : TXT.resultados, total, estado.busca);
      } else {
        contagem.textContent = fmt(total === 1 ? TXT.uma : TXT.varias, total);
      }

      var nada = termo !== '' && total === 0;
      semResultado.hidden = !nada;
      if (nada) {
        semResultadoTexto.textContent = fmt(TXT.nenhuma, 0, estado.busca);
      }
    }

    function ativar(b) {
      estado.cat = b.dataset.cat;
      Array.prototype.forEach.call(categorias.querySelectorAll('[data-cat]'), function (c) {
        var ativo = c === b;
        c.classList.toggle('ph-chip--ativo', ativo);
        c.setAttribute('aria-pressed', ativo ? 'true' : 'false');
      });
      render();
    }

    categorias.addEventListener('click', function (e) {
      var b = e.target.closest('[data-cat]');
      if (b) { ativar(b); }
    });

    // "Ver todas" de um bloco = clicar no filtro daquela categoria, lá em cima.
    secao.addEventListener('click', function (e) {
      var v = e.target.closest('[data-ph-ver-todas]');
      if (!v) { return; }
      var b = Array.prototype.filter.call(categorias.querySelectorAll('[data-cat]'), function (c) {
        return c.dataset.cat === v.dataset.phVerTodas;
      })[0];
      if (!b) { return; }
      ativar(b);
      b.focus({ preventScroll: true });
      var semAnimacao = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      categorias.scrollIntoView({ behavior: semAnimacao ? 'auto' : 'smooth', block: 'start' });
    });

    var t;
    busca.addEventListener('input', function () {
      clearTimeout(t);
      t = setTimeout(function () {
        estado.busca = busca.value.trim();
        render();
      }, 120);
    });

    ordem.addEventListener('change', function () {
      estado.ordem = ordem.value;
      render();
    });

    if (limpar) {
      limpar.addEventListener('click', function () {
        busca.value = '';
        estado.busca = '';
        render();
        busca.focus();
      });
    }

    render();
  }

  function boot() {
    Array.prototype.forEach.call(document.querySelectorAll('[data-ph-pesquisas]'), iniciar);
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
