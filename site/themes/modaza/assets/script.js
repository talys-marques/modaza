/*
 * Tema Modaza: o que o site em Astro fazia em JavaScript.
 * Cabeçalho (busca, menu do celular, mega menu), galeria do produto, busca das listas de produtos
 * e formulário de contato (Emarsys ou e-mail). Carregado com defer em todas as páginas.
 */
(function () {
  'use strict';

  /* ── Imagens carregando ────────────────────────────────────────────────── */
  // Enquanto a foto não chega, ela fica com um fundo animado (data-carregando, no style.css);
  // quando chega, aparece suave. Sem JavaScript, as imagens aparecem normalmente.
  function aguardarImagem(img) {
    if (img.complete && img.naturalWidth) return;
    img.setAttribute('data-carregando', '');
    img.removeAttribute('data-carregou');
    var fim = function (ok) {
      img.removeAttribute('data-carregando');
      if (ok) img.setAttribute('data-carregou', '');
    };
    img.addEventListener('load', function () { fim(true); }, { once: true });
    img.addEventListener('error', function () { fim(false); }, { once: true });
  }
  document.querySelectorAll('main img').forEach(aguardarImagem);

  /* ── Mais vistos ───────────────────────────────────────────────────────── */
  // A página do produto (e a do post) conta uma visita (extensions/mais-vistos/), sem cookie
  var visto = document.querySelector('[data-visto]');
  if (visto && navigator.sendBeacon) navigator.sendBeacon(visto.getAttribute('data-visto'));

  /* ── Entrada ao rolar ──────────────────────────────────────────────────── */
  // Cabeçalhos de seção (com o marcador de formas) e as grades da home entram uma vez, ao aparecer.
  // O que já está na tela ao abrir fica como está; com movimento reduzido, nada muda.
  if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    var alvos = [];
    document.querySelectorAll('main .section span.eyebrow').forEach(function (el) {
      if (alvos.indexOf(el.parentElement) < 0) alvos.push(el.parentElement);
    });
    document.querySelectorAll('main .pillars, main .highlights, main .catalog-strip, main .stores').forEach(function (el) {
      alvos.push(el);
    });
    var revelar = new IntersectionObserver(function (entradas) {
      entradas.forEach(function (entrada) {
        if (!entrada.isIntersecting) return;
        entrada.target.classList.add('revelou');
        revelar.unobserve(entrada.target);
      });
    }, { rootMargin: '0px 0px -10% 0px' });
    alvos.forEach(function (el) {
      if (el.getBoundingClientRect().top < window.innerHeight) return;
      el.classList.add('revela');
      revelar.observe(el);
    });
  }

  /* ── Cabeçalho ─────────────────────────────────────────────────────────── */
  var header = document.querySelector('[data-header]');
  if (header) {
    var bindToggle = function (button, panel, onOpen) {
      if (!button || !panel) return;
      button.addEventListener('click', function () {
        var open = button.getAttribute('aria-expanded') !== 'true';
        button.setAttribute('aria-expanded', String(open));
        panel.hidden = !open;
        if (open && onOpen) onOpen();
      });
    };

    bindToggle(header.querySelector('[data-search-toggle]'), header.querySelector('[data-search]'), function () {
      var input = header.querySelector('#busca-global-input');
      if (input) input.focus();
    });
    bindToggle(header.querySelector('[data-menu-toggle]'), header.querySelector('[data-menu]'));

    // Mega menu e itens com subitens: o mouse abre pelo CSS; a seta (ou o nome, no item sem
    // endereço) abre pelo teclado e no toque. Abrir um fecha os outros.
    var drops = Array.prototype.slice.call(header.querySelectorAll('[data-drop]'));
    var closeDrops = function (except) {
      drops.forEach(function (drop) {
        if (drop === except) return;
        drop.removeAttribute('data-open');
        var toggle = drop.querySelector('[data-drop-toggle]');
        if (toggle) toggle.setAttribute('aria-expanded', 'false');
      });
    };
    drops.forEach(function (drop) {
      var toggle = drop.querySelector('[data-drop-toggle]');
      if (!toggle) return;
      toggle.addEventListener('click', function () {
        var open = !drop.hasAttribute('data-open');
        closeDrops(drop);
        drop.toggleAttribute('data-open', open);
        toggle.setAttribute('aria-expanded', String(open));
      });
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeDrops();
    });
    document.addEventListener('click', function (e) {
      // Clique fora fecha tudo; dentro de um item, só os outros
      closeDrops(drops.filter(function (drop) { return drop.contains(e.target); })[0]);
    });
  }

  /* ── Galeria do produto ────────────────────────────────────────────────── */
  var gallery = document.querySelector('[data-gallery]');
  if (gallery) {
    var main = gallery.querySelector('[data-main]');
    var lightbox = gallery.querySelector('[data-lightbox]');
    var lightboxImg = gallery.querySelector('[data-lightbox-img]');
    var thumbs = Array.prototype.slice.call(gallery.querySelectorAll('.gallery__thumb'));

    thumbs.forEach(function (thumb) {
      thumb.addEventListener('click', function () {
        // Troca a foto grande; o srcset da miniatura escolhida vai junto
        main.removeAttribute('srcset');
        main.src = thumb.dataset.src;
        if (thumb.dataset.srcset) {
          main.srcset = thumb.dataset.srcset;
        }
        if (thumb.dataset.w) main.width = Number(thumb.dataset.w);
        if (thumb.dataset.h) main.height = Number(thumb.dataset.h);
        main.alt = thumb.dataset.alt || main.alt;
        aguardarImagem(main);
        thumbs.forEach(function (t) { t.removeAttribute('aria-current'); });
        thumb.setAttribute('aria-current', 'true');
      });
    });

    var zoom = gallery.querySelector('[data-zoom]');
    if (zoom && lightbox && lightbox.showModal) {
      zoom.addEventListener('click', function () {
        lightboxImg.src = main.getAttribute('src');
        lightboxImg.alt = main.alt;
        lightbox.showModal();
      });
      // Clique fora da foto fecha
      lightbox.addEventListener('click', function (e) {
        if (e.target === lightbox) lightbox.close();
      });
    }
  }

  /* ── Lista de produtos: busca na página ────────────────────────────────── */
  var root = document.querySelector('[data-listing]');

  // Filtros do WordPress antigo: /produtos-novo/?e-filter-06a92b6-pa_categoria=construir e /produtos/?botao=btnConstruir
  if (root && root.hasAttribute('data-legacy')) {
    var params = new URLSearchParams(location.search);
    var legacyKey = null;
    params.forEach(function (value, key) {
      if (!legacyKey && key.indexOf('e-filter-') === 0 && /pa_categoria$/.test(key)) legacyKey = key;
    });
    var pillar = (legacyKey && params.get(legacyKey)) || (params.get('botao') || '').replace(/^btn/, '');
    if (pillar) {
      location.replace(root.dataset.base + 'categoria-produto/' + pillar.toLowerCase() + '/');
      return;
    }
  }

  if (root) {
    var input = root.querySelector('[data-search]');
    var cards = Array.prototype.slice.call(root.querySelectorAll('[data-grid] > li'));
    var count = root.querySelector('[data-count]');
    var empty = root.querySelector('[data-empty]');
    var allLink = root.querySelector('[data-all]');
    var todos = root.dataset.todos;
    var normalize = function (s) {
      return s.toLocaleLowerCase('pt-BR').normalize('NFD').replace(/[̀-ͯ]/g, '').trim();
    };

    var apply = function () {
      var terms = normalize(input.value).split(/\s+/).filter(Boolean);
      var visible = 0;
      cards.forEach(function (card) {
        var text = card.dataset.busca || '';
        var show = terms.every(function (t) { return text.indexOf(t) !== -1; });
        card.hidden = !show;
        if (show) visible++;
      });
      count.textContent = visible + ' ' + (visible === 1 ? 'produto' : 'produtos');
      empty.hidden = visible > 0;

      var url = new URL(location.href);
      var value = input.value.trim();
      if (value) url.searchParams.set('busca', value);
      else url.searchParams.delete('busca');
      history.replaceState(null, '', url);
      if (allLink) allLink.href = value ? todos + '?busca=' + encodeURIComponent(value) : todos;
    };

    input.value = new URLSearchParams(location.search).get('busca') || '';
    if (input.value) apply();
    input.addEventListener('input', apply);
    var clear = root.querySelector('[data-clear]');
    if (clear) {
      clear.addEventListener('click', function () {
        input.value = '';
        apply();
        input.focus();
      });
    }
  }

  /* ── Formulário de contato ─────────────────────────────────────────────── */
  // Campos em Conteúdo do site → Atendimento ao cliente → Formulário (partials/formulario.php).
  // Envia os campos com ID da Emarsys (os ocultos com o valor fixo) por um iframe escondido, como a
  // pesquisa de satisfação. Sem o ID do formulário, abre um e-mail para o endereço de contato com
  // todos os campos preenchidos, para nenhum contato se perder.
  document.querySelectorAll('[data-contact-form]').forEach(function (form) {
    var config = JSON.parse(form.dataset.config);
    var error = form.querySelector('[data-error]');
    var done = form.querySelector('[data-done]');
    var doneText = form.querySelector('[data-done-text]');
    var submit = form.querySelector('[data-submit]');
    var controls = Array.prototype.slice.call(form.querySelectorAll('[data-label]'));

    // Valor de um campo: caixa desmarcada = vazio
    var valueOf = function (el) {
      if (el.type === 'checkbox') return el.checked ? el.value : '';
      return el.value.trim();
    };

    // Campos que vão para a Emarsys: { CID, f, el, inp_1: ..., ... }
    var emarsysFields = function () {
      var email = form.querySelector('input[type=email]');
      var fields = { CID: config.cid, f: config.formId, p: '2', a: 'r', SID: '', UID: '', el: email ? valueOf(email) : '', llid: '', c: '', counted: '', RID: '', mailnow: '' };
      controls.forEach(function (el) {
        if (el.dataset.emarsys) fields[el.dataset.emarsys] = valueOf(el);
      });
      return fields;
    };

    var sendToEmarsys = function (fields) {
      return new Promise(function (resolve) {
        var iframe = document.createElement('iframe');
        iframe.name = 'emarsys_' + Date.now();
        iframe.hidden = true;
        document.body.appendChild(iframe);
        var post = document.createElement('form');
        post.method = 'POST';
        post.action = config.action;
        post.target = iframe.name;
        post.hidden = true;
        Object.keys(fields).forEach(function (name) {
          var field = document.createElement('input');
          field.name = name;
          field.value = fields[name];
          post.appendChild(field);
        });
        document.body.appendChild(post);
        iframe.addEventListener('load', function () { resolve(); }, { once: true });
        setTimeout(resolve, 6000);
        post.submit();
      });
    };

    // E-mail com os campos visíveis preenchidos ("Rótulo: valor"); assunto = 1ª lista e 1º texto
    var mailtoHref = function () {
      var visible = controls.filter(function (el) { return el.type !== 'hidden' && valueOf(el) !== ''; });
      // Lista: o texto da opção (não o código); caixa marcada: "Sim"
      var shown = function (el) {
        if (el.tagName === 'SELECT') return el.options[el.selectedIndex].text;
        return el.type === 'checkbox' ? 'Sim' : valueOf(el);
      };
      var first = function (selector) {
        var el = form.querySelector(selector);
        return el && valueOf(el) !== '' ? shown(el) : '';
      };
      var subject = ['[Site]', [first('select[data-label]'), first('input[type=text][data-label]')].filter(Boolean).join(' — ')].join(' ').trim();
      var body = visible.map(function (el) {
        return el.tagName === 'TEXTAREA' ? el.dataset.label + ':\n' + shown(el) + '\n' : el.dataset.label + ': ' + shown(el);
      }).join('\n');
      return 'mailto:' + config.email + '?subject=' + encodeURIComponent(subject) + '&body=' + encodeURIComponent(body);
    };

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      error.hidden = true;
      var invalid = controls.filter(function (el) { return el.type !== 'hidden' && !el.checkValidity(); });
      if (invalid.length) {
        error.textContent = 'Confira: ' + invalid.map(function (el) {
          return el.dataset.label + (el.validity.typeMismatch ? ' (formato inválido)' : '');
        }).join(', ') + '.';
        error.hidden = false;
        invalid[0].focus();
        return;
      }

      if (!config.formId) {
        // Link clicado (e não location.href) abre o aplicativo de e-mail sem sair da página
        var link = document.createElement('a');
        link.href = mailtoHref();
        link.hidden = true;
        document.body.appendChild(link);
        link.click();
        link.remove();
        doneText.textContent = 'Abrimos o seu aplicativo de e-mail com a mensagem pronta. Se ele não abrir, escreva para ' + config.email + '.';
        done.hidden = false;
        return;
      }

      submit.disabled = true;
      submit.textContent = 'Enviando…';
      submit.setAttribute('data-enviando', ''); // as formas se revezam ao lado do texto (style.css)
      sendToEmarsys(emarsysFields()).then(function () {
        form.querySelectorAll('.field, .contact-form__row, .contact-form__legal, [data-submit]').forEach(function (el) { el.hidden = true; });
        doneText.textContent = 'Mensagem enviada! Nossa equipe vai responder no e-mail informado.';
        done.hidden = false;
      });
    });
  });
})();
