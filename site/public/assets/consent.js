/*
 * Aviso de cookies e ferramentas de terceiros (analytics e anúncios). JavaScript puro, sem dependências.
 * A configuração vem de Painel → Scripts e cookies (app/Consent.php), no JSON #consent-config.
 *
 * - Nada de terceiros carrega antes da escolha. Ela fica no localStorage (não é cookie) por config.days
 *   dias; uma categoria nova no painel faz o aviso voltar.
 * - Tirar uma permissão já dada apaga os cookies que as ferramentas deixaram no site e recarrega a página.
 * - O Google Tag Manager carrega com qualquer categoria aceita e recebe o Modo de consentimento v2 do Google,
 *   o consentimento do Bing (UET) e do Clarity; sem Marketing, os tags de Meta Pixel e Emarsys de dentro
 *   do container ficam travados (block()).
 * - Links href="#cookies" e elementos com data-consent-open abrem as preferências.
 * - Para outros scripts: window.siteConsent.has('analytics' | 'marketing') e o evento 'site:consent'.
 */
(() => {
  'use strict';

  const source = document.getElementById('consent-config');
  if (!source) return;
  let config;
  try { config = JSON.parse(source.textContent); } catch { return; }

  const KEY = 'cookie-consent';
  const CATEGORIES = config.categories; // só as que têm ferramentas configuradas
  const storage = (() => { try { return window.localStorage; } catch { return null; } })();
  let memory = null; // sem localStorage (navegação privada): a escolha vale até sair da página

  /* ===================================================== Escolha guardada */

  const read = () => {
    let saved = memory;
    try { saved = JSON.parse(storage?.getItem(KEY) || 'null') || memory; } catch { /* valor estragado: pergunta de novo */ }
    if (!saved || saved.v !== 1 || !(Date.now() - Date.parse(saved.date) < config.days * 864e5)) return null;
    return saved;
  };

  const write = (choice) => {
    memory = { v: 1, analytics: choice.analytics, marketing: choice.marketing, asked: CATEGORIES, date: new Date().toISOString() };
    try { storage?.setItem(KEY, JSON.stringify(memory)); } catch { /* sem espaço ou bloqueado */ }
  };

  // asked: categorias que existiam quando a pessoa respondeu. Uma categoria nova no painel não herda
  // um "Aceitar todos" antigo: fica desligada até a pessoa responder ao aviso de novo.
  const normalize = (choice, asked = CATEGORIES) => ({
    analytics: !!choice?.analytics && CATEGORIES.includes('analytics') && asked.includes('analytics'),
    marketing: !!choice?.marketing && CATEGORIES.includes('marketing') && asked.includes('marketing'),
  });

  /* ===================================================== Ferramentas */

  const loaded = new Set();
  const once = (name, fn) => { if (!loaded.has(name)) { loaded.add(name); fn(); } };
  const state = (on) => (on ? 'granted' : 'denied');
  const script = (src, id) => {
    const el = document.createElement('script');
    el.async = true;
    el.src = src;
    if (id) el.id = id;
    document.head.appendChild(el);
    return el;
  };

  // Sinais de consentimento antes de qualquer script, para valerem também dentro do Tag Manager:
  // Modo de consentimento v2 (Google Analytics e Ads), Bing UET e Microsoft Clarity.
  const signals = (choice) => {
    // Array.isArray: um elemento com id="dataLayer" num post também aparece como window.dataLayer
    if (!Array.isArray(window.dataLayer)) window.dataLayer = [];
    window.gtag = window.gtag || function gtag() { window.dataLayer.push(arguments); };
    window.uetq = window.uetq || [];
    window.clarity = window.clarity || function clarity() { (window.clarity.q = window.clarity.q || []).push(arguments); };
    once('defaults', () => {
      window.gtag('consent', 'default', {
        ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied', analytics_storage: 'denied',
        functionality_storage: 'granted', security_storage: 'granted', personalization_storage: 'denied',
      });
      window.uetq.push('consent', 'default', { ad_storage: 'denied' });
    });
    window.gtag('consent', 'update', {
      analytics_storage: state(choice.analytics),
      ad_storage: state(choice.marketing), ad_user_data: state(choice.marketing), ad_personalization: state(choice.marketing),
    });
    window.gtag('set', 'ads_data_redaction', !choice.marketing);
    window.uetq.push('consent', 'update', { ad_storage: state(choice.marketing) });
    window.clarity('consentv2', { analytics_Storage: state(choice.analytics), ad_Storage: state(choice.marketing) });
    // Para gatilhos no GTM: evento cookie_consent_update com { analytics, marketing }.
    window.dataLayer.push({ event: 'cookie_consent_update', cookie_consent: { analytics: state(choice.analytics), marketing: state(choice.marketing) } });
  };

  // Sem Marketing, o código padrão do Meta Pixel e do Emarsys (como vem nos tags HTML do Tag Manager)
  // não carrega nada: o do Meta para quando fbq já existe; o do Emarsys, quando já há #scarab-js-api.
  const block = () => {
    if (!window.fbq) {
      const noop = function fbq() {};
      Object.assign(noop, { blocked: true, loaded: true, version: '2.0', queue: [] });
      noop.push = noop;
      window.fbq = window._fbq = noop;
    }
    if (!document.getElementById('scarab-js-api')) {
      const lock = document.createElement('script');
      lock.type = 'text/plain';
      lock.id = 'scarab-js-api';
      lock.dataset.blocked = '';
      document.head.appendChild(lock);
    }
  };
  const unblock = () => {
    if (window.fbq?.blocked) { delete window.fbq; delete window._fbq; }
    document.querySelector('#scarab-js-api[data-blocked]')?.remove();
  };

  const gtm = () => once('gtm', () => {
    window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' });
    script('https://www.googletagmanager.com/gtm.js?id=' + encodeURIComponent(config.gtm));
  });

  // gtag.js direto: G- só com Estatísticas; AW- e DC- só com Marketing.
  const googleTag = (choice) => {
    const ids = config.google.filter((id) => (id.startsWith('G-') ? choice.analytics : choice.marketing));
    if (!ids.length) return;
    once('gtag', () => {
      script('https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(ids[0]));
      window.gtag('js', new Date());
    });
    ids.forEach((id) => once('gtag:' + id, () => window.gtag('config', id)));
  };

  const clarity = () => once('clarity', () => script('https://www.clarity.ms/tag/' + encodeURIComponent(config.clarity)));

  const meta = () => once('meta', () => {
    if (!window.fbq) {
      const n = function fbq() { n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments); };
      Object.assign(n, { push: n, loaded: true, version: '2.0', queue: [] });
      window.fbq = n;
      window._fbq = window._fbq || n;
      script('https://connect.facebook.net/en_US/fbevents.js');
    }
    config.meta.forEach((id) => window.fbq('init', id));
    window.fbq('track', 'PageView');
  });

  const bing = () => once('bing', () => {
    script('https://bat.bing.com/bat.js').addEventListener('load', () => {
      if (typeof window.UET !== 'function') return;
      window.uetq = new window.UET({ ti: config.bing, enableAutoSpaTracking: true, q: window.uetq });
      window.uetq.push('pageLoad');
    });
  });

  const emarsys = () => once('emarsys', () => {
    window.ScarabQueue = window.ScarabQueue || [];
    if (!document.getElementById('scarab-js-api')) {
      script('https://cdn.scarabresearch.com/js/' + encodeURIComponent(config.emarsys) + '/scarab-v2.js', 'scarab-js-api');
    }
    window.ScarabQueue.push(['go']);
  });

  // Web Push da Emarsys. O service worker fica em /service-worker.js (Consent::serviceWorker()).
  const push = () => once('push', () => {
    window.WebEmarsysSdk = window.WebEmarsysSdk || [];
    window.WebEmarsysSdk.push(['init', config.push]);
    script('https://client-version.cf.emarsys.net/web-emarsys-sdk-v4/latest/web-emarsys-sdk.js');
  });

  // Código colado no painel: cada <script> é recriado para rodar, na ordem em que veio.
  const clone = (old) => {
    const el = document.createElement('script');
    for (const { name, value } of old.attributes) el.setAttribute(name, value);
    el.text = old.textContent;
    return el;
  };
  const inject = async (html) => {
    const template = document.createElement('template');
    template.innerHTML = html;
    for (const node of [...template.content.childNodes]) {
      if (node.nodeName !== 'SCRIPT') {
        node.querySelectorAll?.('script').forEach((old) => old.replaceWith(clone(old)));
        document.body.appendChild(node);
        continue;
      }
      const el = clone(node);
      const wait = el.src && !node.hasAttribute('async') && !node.hasAttribute('defer');
      const done = wait ? new Promise((resolve) => { el.onload = el.onerror = resolve; }) : null;
      if (wait) el.async = false;
      document.body.appendChild(el);
      if (done) await done;
    }
  };

  const activate = (choice) => {
    if (!choice.analytics && !choice.marketing) return;
    if (config.local) {
      console.info('[cookies] Endereço de testes: as ferramentas não carregam aqui (só no site publicado).', choice);
      return;
    }
    signals(choice);
    if (choice.marketing) unblock(); else block();
    if (config.gtm) gtm();
    googleTag(choice);
    if (choice.analytics) {
      if (config.clarity) clarity();
      if (config.code.analytics) once('code:analytics', () => inject(config.code.analytics));
    }
    if (choice.marketing) {
      if (config.meta.length) meta();
      if (config.bing) bing();
      if (config.emarsys) emarsys();
      if (config.push) push();
      if (config.code.marketing) once('code:marketing', () => inject(config.code.marketing));
    }
  };

  // Cookies e dados que as ferramentas deixam no domínio do site (os de facebook.com, google.com etc.
  // ficam por conta do navegador).
  const TRACES = /^(_ga|_gid|_gat|_gcl_|_gac_|_fbp|_fbc|_clck|_clsk|_uet|MUID|scarab\.|_hj|_ttp|_tt_|wps-|registrationStatus|lastExternalReferrer)/;
  const forget = (marketing) => {
    const host = location.hostname.split('.');
    document.cookie.split(';').map((c) => c.split('=')[0].trim()).filter((name) => TRACES.test(name)).forEach((name) => {
      for (let i = 0; i < host.length - 1; i++) document.cookie = `${name}=; Max-Age=0; path=/; domain=.${host.slice(i).join('.')}`;
      document.cookie = `${name}=; Max-Age=0; path=/`;
    });
    try { Object.keys(storage || {}).filter((key) => TRACES.test(key)).forEach((key) => storage.removeItem(key)); } catch { /* sem acesso */ }
    // Sem Marketing, o Web Push para: desfaz o service worker da Emarsys (e a assinatura junto).
    const workers = marketing ? null : navigator.serviceWorker?.getRegistrations?.();
    return workers ? workers
      .then((list) => Promise.all(list.filter((r) => /\/service-worker\.js$/.test(r.active?.scriptURL || '')).map((r) => r.unregister())))
      .catch(() => {}) : Promise.resolve();
  };

  /* ===================================================== Escolha atual */

  const saved = read();
  let current = saved ? normalize(saved, Array.isArray(saved.asked) ? saved.asked : []) : null; // o que está valendo nesta página

  const announce = () => document.dispatchEvent(new CustomEvent('site:consent', { detail: { ...current } }));

  const save = (choice) => {
    const before = current;
    current = normalize(choice);
    write(current); // grava só o que existe hoje (veja normalize)
    closeBanner();
    closeDialog();
    // Ferramenta já carregada não tem como sair da página: apaga o que ela deixou e recarrega.
    if (before && ((before.analytics && !current.analytics) || (before.marketing && !current.marketing))) {
      forget(current.marketing).finally(() => location.reload());
      return;
    }
    activate(current);
    announce();
  };

  window.siteConsent = {
    get: () => (current ? { ...current } : null),
    has: (category) => !!current?.[category],
    open: () => openDialog(),
  };

  if (current) activate(current);

  /* ===================================================== Aviso e preferências */

  const LABELS = { analytics: 'Estatísticas', marketing: 'Marketing' };

  const h = (tag, attrs = {}, ...children) => {
    const el = document.createElement(tag);
    for (const [key, value] of Object.entries(attrs)) {
      if (key === 'class') el.className = value;
      else if (key === 'text') el.textContent = value;
      else el.setAttribute(key, value);
    }
    el.append(...children.filter(Boolean));
    return el;
  };
  const policy = (text) => (config.policy ? h('a', { href: config.policy, target: '_blank', rel: 'noopener', text }) : null);
  const button = (action, text, primary) => h('button', { type: 'button', class: 'consent-btn' + (primary ? ' consent-btn--primary' : ''), 'data-consent': action, text });

  let banner = null;
  let dialog = null;
  let observer = null;

  const showBanner = () => {
    const text = h('p', { class: 'consent-text', id: 'consent-text' }, config.text.banner + ' ', policy('Política de cookies'));
    banner = h('section', { class: 'consent-banner', 'aria-label': 'Aviso de cookies', 'aria-describedby': 'consent-text' },
      h('p', { class: 'consent-title', text: 'Sua privacidade' }),
      text,
      h('div', { class: 'consent-actions' },
        h('button', { type: 'button', class: 'consent-btn consent-btn--link', 'data-consent': 'settings', text: 'Configurar' }),
        button('reject', 'Recusar'),
        button('accept', 'Aceitar todos', true)));
    // No começo do <body>: leitor de tela e teclado chegam nele primeiro; na tela, fica embaixo.
    document.body.prepend(banner);
    document.documentElement.classList.add('has-consent-banner');
    // Altura do aviso em --consent-banner, para botões flutuantes do tema subirem enquanto ele aparece.
    if ('ResizeObserver' in window) {
      observer = new ResizeObserver(() => document.documentElement.style.setProperty('--consent-banner', banner.offsetHeight + 'px'));
      observer.observe(banner);
    }
  };

  const closeBanner = () => {
    if (!banner) return;
    observer?.disconnect();
    banner.remove();
    banner = null;
    document.documentElement.classList.remove('has-consent-banner');
    document.documentElement.style.removeProperty('--consent-banner');
  };

  const category = (key) => {
    const id = 'consent-' + key;
    return h('div', { class: 'consent-category' },
      h('label', { class: 'consent-switch', for: id },
        h('span', { class: 'consent-category-name', text: LABELS[key] }),
        h('input', { type: 'checkbox', role: 'switch', id, name: key, 'aria-describedby': id + '-text' })),
      h('p', { id: id + '-text', text: config.text[key] }));
  };

  const buildDialog = () => {
    dialog = h('dialog', { class: 'consent-dialog', 'aria-labelledby': 'consent-dialog-title' },
      h('div', { class: 'consent-dialog-head' },
        h('h2', { id: 'consent-dialog-title', text: 'Preferências de cookies' }),
        h('button', { type: 'button', class: 'consent-close', 'data-consent': 'close', 'aria-label': 'Fechar', text: '×' })),
      h('div', { class: 'consent-dialog-body' },
        h('p', {}, 'Escolha o que podemos usar. Você pode mudar de ideia quando quiser em “Preferências de cookies”, no rodapé do site. ', policy('Política de cookies')),
        h('div', { class: 'consent-category' },
          h('div', { class: 'consent-switch' },
            h('span', { class: 'consent-category-name', text: 'Necessários' }),
            h('span', { class: 'consent-always', text: 'Sempre ativos' })),
          h('p', { text: 'Fazem o site funcionar e guardam esta escolha. Não identificam você e não podem ser desligados.' })),
        ...CATEGORIES.map(category)),
      h('div', { class: 'consent-actions' },
        button('reject', 'Recusar opcionais'),
        button('save', 'Salvar escolhas'),
        button('accept', 'Aceitar todos', true)));
    document.body.append(dialog);
  };

  const openDialog = () => {
    if (!dialog) buildDialog();
    CATEGORIES.forEach((key) => { dialog.querySelector(`[name="${key}"]`).checked = !!current?.[key]; });
    if (dialog.open) return;
    if (typeof dialog.showModal === 'function') dialog.showModal();
    else dialog.setAttribute('open', '');
  };

  const closeDialog = () => {
    if (!dialog?.open) return;
    if (typeof dialog.close === 'function') dialog.close();
    else dialog.removeAttribute('open');
  };

  const all = (on) => ({ analytics: on, marketing: on });

  document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-consent-open], a[href="#cookies"]');
    if (opener) {
      event.preventDefault();
      openDialog();
      return;
    }
    const action = event.target.closest('[data-consent]')?.dataset.consent;
    if (action === 'accept') save(all(true));
    else if (action === 'reject') save(all(false));
    else if (action === 'settings') openDialog();
    else if (action === 'close') closeDialog();
    else if (action === 'save') save({ analytics: !!dialog.querySelector('[name="analytics"]')?.checked, marketing: !!dialog.querySelector('[name="marketing"]')?.checked });
  });

  const start = () => {
    // Links "Preferências de cookies" dos temas: escondidos até o JavaScript estar pronto para abrir o painel.
    document.querySelectorAll('[data-consent-open][hidden]').forEach((el) => { el.hidden = false; });
    const asked = saved?.asked || [];
    if (!current || CATEGORIES.some((key) => !asked.includes(key))) showBanner();
    if (location.hash === '#cookies') openDialog();
  };
  window.addEventListener('hashchange', () => { if (location.hash === '#cookies') openDialog(); });
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
})();
