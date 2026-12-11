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

    // Mega menu: o mouse abre pelo CSS; a seta abre pelo teclado e no toque
    var mega = header.querySelector('[data-mega]');
    var megaToggle = header.querySelector('[data-mega-toggle]');
    var closeMega = function () {
      if (!mega) return;
      mega.removeAttribute('data-open');
      if (megaToggle) megaToggle.setAttribute('aria-expanded', 'false');
    };
    if (megaToggle && mega) {
      megaToggle.addEventListener('click', function () {
        var open = !mega.hasAttribute('data-open');
        mega.toggleAttribute('data-open', open);
        megaToggle.setAttribute('aria-expanded', String(open));
      });
    }
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeMega();
    });
    document.addEventListener('click', function (e) {
      if (mega && !mega.contains(e.target)) closeMega();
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
  // Envia para o formulário da Emarsys (campos em Conteúdo do site → "Contatos, revendas e rodapé"),
  // por um iframe escondido, como a pesquisa de satisfação. Sem o ID do formulário, abre um e-mail
  // para o endereço de contato com a mensagem pronta, para nenhum contato se perder.
  document.querySelectorAll('[data-contact-form]').forEach(function (form) {
    var config = JSON.parse(form.dataset.config);
    var error = form.querySelector('[data-error]');
    var done = form.querySelector('[data-done]');
    var doneText = form.querySelector('[data-done-text]');
    var submit = form.querySelector('[data-submit]');

    var sendToEmarsys = function (values) {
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
        var fields = { CID: config.cid, f: config.formId, p: '2', a: 'r', SID: '', UID: '', el: values.email, llid: '', c: '', counted: '', RID: '', mailnow: '' };
        Object.keys(config.campos).forEach(function (key) {
          if (config.campos[key]) fields[config.campos[key]] = values[key] || '';
        });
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

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      error.hidden = true;
      if (!form.checkValidity()) {
        error.textContent = 'Preencha assunto, nome, e-mail válido e mensagem.';
        error.hidden = false;
        var invalid = form.querySelector(':invalid');
        if (invalid) invalid.focus();
        return;
      }
      var values = {};
      new FormData(form).forEach(function (value, key) { values[key] = String(value); });

      if (!config.formId) {
        var subject = '[Site] ' + values.tipo + ' — ' + values.nome;
        var body = values.mensagem + '\n\n' + values.nome + '\n' + values.email + (values.telefone ? '\n' + values.telefone : '');
        location.href = 'mailto:' + config.email + '?subject=' + encodeURIComponent(subject) + '&body=' + encodeURIComponent(body);
        doneText.textContent = 'Abrimos o seu aplicativo de e-mail com a mensagem pronta. Se ele não abrir, escreva para ' + config.email + '.';
        done.hidden = false;
        return;
      }

      submit.disabled = true;
      submit.textContent = 'Enviando…';
      sendToEmarsys(values).then(function () {
        form.querySelectorAll('.field, .contact-form__row, .contact-form__legal, [data-submit]').forEach(function (el) { el.hidden = true; });
        doneText.textContent = 'Mensagem enviada! Nossa equipe vai responder no e-mail informado.';
        done.hidden = false;
      });
    });
  });
})();
