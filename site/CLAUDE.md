# Guia para quem (ou qual IA) for mexer no código

Blog em PHP 8.1+ **sem banco de dados e sem dependências**. Novas funcionalidades
são feitas editando este código diretamente. A regra de ouro é manter tudo
simples: menos peças = menos coisas que quebram.

## Regras do projeto

- **Sem Composer, npm, frameworks ou build.** Nada de bibliotecas externas, nem
  por CDN no painel. Se precisar de algo, escreva o mínimo necessário.
- **Sem banco de dados.** Todo dado persistente é JSON em `data/`, lido e
  gravado **só** via `Storage::read()` / `Storage::write()`. Operações "ler,
  alterar, gravar" ficam dentro de `Storage::lock(fn() => ...)`. O que visitantes
  gravam (lista de 404) usa trava própria e sem esperar, `Storage::lockFile('nome', fn, false)`,
  para um robô não segurar o painel.
- **PHP 8.1 compatível** (hospedagens compartilhadas). Não use recursos do 8.2+
  (readonly classes, constantes tipadas, `json_validate`...).
- **Textos da interface em português do Brasil**; código (nomes de classes,
  funções, variáveis) em inglês. Comentários em português, curtos.
- **Campo com formato ou mais de um valor se explica na tela.** Lista de e-mails, "um por
  linha", "separe por vírgula", `Título | Detalhe`, telefone com DDD, cidade com UF: um
  `<span class="hint">` curto ao lado do campo (ou o `$hint` do `Field::*`) diz como preencher
  e como incluir mais um, com exemplo. Quem usa o painel não lê o código.
- **Segurança:**
  - Imprima dados sempre com `e()`: `<?= e($valor) ?>`. A exceção é o HTML do
    conteúdo dos posts e os campos de código de Scripts e cookies (`head_code` etc.).
  - Todo formulário POST do painel leva `<?= csrf_field() ?>` e todo handler
    POST chama `verify_csrf()` logo no início.
  - Todo handler do painel começa com `Auth::requireLogin()` ou
    `Auth::requireAdmin()`. Para posts, use `Auth::requireCanEdit($post)`.
  - HTML enviado por autores (não-admin) passa por `Html::clean()`, que é uma
    lista branca: para liberar uma tag ou atributo, inclua em `Html::TAGS`.
  - O painel envia CSP com `script-src 'self'`: nada de `<script>` inline,
    `onclick=` ou `href="javascript:..."` nas views. JS vai em `public/assets/admin.js`.
- **Não quebre URLs públicas** (`/slug/`, `/category/x/`, `/tag/x/`,
  `/sitemap.xml`). Elas seguem o padrão do WordPress por causa do SEO. Se
  precisar mudar um endereço, crie um redirecionamento com `Redirects::add()`.
  Redirecionamento 301 no site público leva os parâmetros de campanha junto:
  `redirect(with_query($destino), 301)` (sem isso o Google Ads perde o `gclid`).
- **O blog funciona em qualquer pasta** (raiz do domínio ou `/blog/`). Em `data/`,
  imagens e links internos ficam gravados sem a pasta (`/uploads/foto.jpg`).
  `Posts`, `Settings` e `Terms` colocam a pasta atual ao ler e tiram ao gravar
  (`add_base()` / `strip_base()` em `app/helpers.php`), então o resto do código
  usa os valores direto. Campo novo que guarda endereço ou HTML: inclua no
  `paths()` da classe. Caminhos fixos nos templates usam `url()`.
- **SEO fica no núcleo** (não há plugin): toda página pública monta `$meta`
  (campos no comentário de `app/Seo.php`) e o `<head>` sai de `Seo::head()`.
  Imagens de uploads nos templates usam `image_tag()` (srcset com versões menores).
- Visitantes não podem receber cookie. Sessão só no painel (`Auth::startSession()`
  já é chamado para rotas `/admin`).
- **Scripts de terceiros entram num lugar só: Painel → Scripts e cookies.** Google
  Analytics, Tag Manager, Emarsys, pixels, chat e afins. O que rastreia vai no campo da
  ferramenta ou em "Outros códigos" e só carrega depois do aceite do visitante (`Consent`,
  LGPD); o que não rastreia (verificação de domínio, chat sem cookies) vai em "Sempre
  carregam" (`head_code` e `body_code`, na mesma tela). Nada disso em `theme/`, `themes/`,
  extensões, `app/` ou outros campos: o texto do rodapé e as opções de tema do tipo `html`
  passam por `Html::clean()`, que tira `<script>`. O código só carrega os próprios arquivos
  (`site.js`, `script.js` do tema, `consent.js`) e os dados estruturados do SEO.
  Layout de tema próprio chama `<?= Consent::head() ?>` no `<head>`.

## Onde fica cada coisa

| Quero... | Arquivo |
|---|---|
| Nova página pública | rota em `app/routes/site.php` → método em `app/Site.php` → template em `theme/` |
| Página que o time de negócio edita por campos fixos (Conteúdo do site) | um modelo no tema: `fields/{nome}.php` (campos) + `templates/{nome}.php` (HTML) + CSS em `assets/style.css` + conteúdo inicial opcional em `content/{nome}.json`. Passo a passo em `themes/README.md` ("Páginas com campos"). Exemplo pronto: `theme/fields/landing.php` + `theme/templates/landing.php` |
| Novo tipo de campo para os modelos | `Field` (construtor + `clean()`, `fill()`, `paths()`, `plainText()`) → formulário em `app/views/admin/_field.php` → leitura em `public/assets/admin.js` (seção "Conteúdo do site") |
| Nova tela no painel | rota em `app/routes/admin.php` → método em `app/Admin.php` → template em `app/views/admin/` → link no menu em `app/views/admin/layout.php` |
| Novo campo no post | `Posts::blank()` (valor padrão) → formulário em `app/views/admin/edit.php` → leitura em `Admin::savePost()` → exibição em `theme/post.php`. Se precisar aparecer em listagens, inclua também em `Posts::indexItem()` |
| Nova configuração | `Settings::defaults()` → `app/views/admin/settings.php` → `Admin::settingsInput()` → use com `setting('chave')` |
| Página fixa no início e página dos posts (como no WordPress) | escolha em Configurações → Página inicial (`home_page`, `blog_page`), lida por `Posts::homePage()` / `Posts::blogPage()`. Início em `Site::home()`, lista de posts em `Site::blog()`. Links de posts usam `post_url()` / `post_path()`, que já devolvem `/` para a página inicial. No menu, item `blog` de `Menu` |
| Nova estrutura da página inicial | `Settings::homeLayouts()` → `theme/home.php` + `public/assets/site.css` → miniatura em `$shapes` de `app/views/admin/settings.php`. A prévia em Configurações (`Admin::settingsPreview()`) já mostra a nova sem mudanças |
| Nova rede social no rodapé | `Social::networks()` (endereço e ícone SVG) |
| Novo tipo de item no menu do topo | `Menu::TYPES` → `normalize()`, `resolve()`, `describe()` e `search()` em `app/Menu.php` (formato no comentário da classe) → aba do seletor em `app/views/admin/settings.php` |
| Mudar o visual do tema Padrão (o que vale para todo blog) | `theme/*.php` e `public/assets/site.css` (modo claro/escuro: `public/assets/site.js`) |
| Visual para uma loja, tela inicial diferente, blocos e páginas extras | um tema em `themes/{nome}/` (veja Temas abaixo e o guia `themes/README.md`) |
| Sistema de temas (instalar .zip, ativar, prévia, opções, baixar .zip) | `app/Themes.php` (+ `app/Zip.php`) → tela `app/views/admin/themes.php` e `theme-options.php` → handlers `Admin::themes()`, `themeOptions()`, `themeFrame()`, `themePreview()` |
| Novo lugar onde temas podem pôr blocos | `slot('nome', get_defined_vars())` no template de `theme/` + tabela de slots em `themes/README.md` |
| Sugestões da busca enquanto digita | dados em `Site::suggest()` (`/search.json`), lista em `public/assets/site.js`. Vale para todo formulário com `data-suggest` |
| Novo ajuste de estilo (token: cantos, espaços...) | `Settings::tokens()` (opções e variáveis CSS) → use a variável em `public/assets/site.css` → miniatura em `public/assets/admin.css` (`.swatch[data-swatch=chave]`) |
| Mudar o editor | `public/assets/admin.js` (seção "Editor visual") |
| Scripts de terceiros e aviso de cookies (Tag Manager, GA4, Ads, Meta Pixel, Clarity, Bing, Emarsys, outros códigos com e sem consentimento) | Painel → Scripts e cookies: `app/Consent.php` (lista em `services()`, leitura dos códigos em `clean()`) → tela `app/views/admin/privacy.php` → `Admin::privacy()`; chaves `consent_*`, `tag_*`, `head_code` e `body_code` de `Settings::defaults()`. Aviso e carregamento em `public/assets/consent.js` (estilo em `site.css`). Nova ferramenta: campo em `services()` + `clean()` + `config()` + função em `consent.js` |
| Título, meta tags, Open Graph, dados estruturados, robots.txt, llms.txt | `app/Seo.php`. Opções em Painel → SEO: chaves `seo_*` de `Settings::defaults()` → `app/views/admin/seo.php` → `Admin::seo()` (inclui dados da empresa e a escolha sobre robôs de IA) |
| Dados estruturados a mais numa página do tema (perguntas frequentes, produto, filial) | no template: `Seo::faq()` e `Seo::addGraph()`; tipo da página pela chave `schema` do modelo (`Seo::PAGE_TYPES`) |
| Ícones do site (favicon, Apple, Android) | `Seo::icons()` (sai no `Seo::head()`), versões em PNG por `Media::icon()` no cache `public/thumbs/icon/` |
| Links para outros sites em nova aba | automático: `theme()` passa a página inteira por `external_links()` (`app/helpers.php`), que põe `target="_blank" rel="noopener"` em todo `<a>` externo sem `target` (posts, campos, menu, rodapé). Não precisa pôr `target` nos templates; para manter na mesma aba, escreva `target="_self"`. Domínio do blog (com ou sem `www.`) conta como interno: `is_external_url()` |
| Feed RSS (`/feed/`) | `Site::feed()` |
| Análise de SEO no editor (prévia do Google, palavra-chave) | `public/assets/admin.js` (seção "SEO"), para todo formulário com `data-seo` |
| Textos de SEO de categorias e tags | `app/Terms.php` (`data/terms.json`) → telas `seo-terms.php` e `seo-term.php` |
| Versões menores das imagens (srcset) | `Media::srcset()` e `Media::thumb()` (rota `/thumbs/...`), gravadas em `public/thumbs/`. É cache: pode apagar a pasta, ela se refaz |
| Imagens fixas do site (as que vêm com o site, não as enviadas pela Mídia) | `public/assets/img/{seção}/` (ex.: `timeline/1993.webp`), já otimizadas em WebP (até 1600px de largura). Os campos de imagem aceitam esse caminho (`Field::clean()`) e `image_tag()` gera as versões menores como faz com `/uploads/` (`Media::checked()`). Originais grandes ficam fora de `public/`, em `backup/` |
| "Leia também" (posts relacionados) | escolha em `Posts::related()`, exibição em `theme/post.php`; quantidade em Configurações → Leitura (`related_posts`) |
| Endereços que deram 404 | `Redirects::logMiss()` (`data/not-found.json`), listados em Redirecionamentos para virar redirecionamento |
| Endereços que o WordPress resolvia sozinho (feeds, `/amp/`, datas, `/2019/04/post/`, `/qualquer/coisa/slug`, tags/autores sem posts, `foto-300x200.jpg`) | `Redirects::wordpress()` |
| Usuários do painel (e-mail obrigatório e único, vários administradores, nunca menos de um; ninguém muda o próprio papel nem se exclui) | `app/Auth.php` (`validate()`, `update()`, `remove()`) → `Admin::users()`, `userForm()`, `account()` → telas `users.php`, `user-form.php`, `account.php` |
| Verificação em duas etapas por e-mail (depois da senha, um código de 6 dígitos vai para o e-mail da pessoa; igual ao painel de atualização dos sites) | ligada em Configurações → Segurança (`two_factor`: desligada, só administradores ou todos). `app/TwoFactor.php` (código na sessão, 10 minutos, no máximo 1 envio por minuto e 5 por meia hora em `data/cache/login-codes.json`) e `app/Mail.php` (envio pelo `mail()` do servidor, remetente `painel@<domínio do site>`, sem conta para configurar; com `php -S` o e-mail vai para `data/logs/emails-teste.txt`). Login: `Auth::attempt()` → `/admin/login/code` (`Auth::attemptCode()`, `resendCode()`). Ligar manda um e-mail de teste e não liga se o envio falhar. Se o e-mail parar de chegar: `"two_factor": ""` em `data/settings.json` pelo gerenciador de arquivos da hospedagem |
| Levar mudanças do núcleo para outro Blog-system (site de colega, cópia separada) | um pacote em `atualizacoes/{data}-{nome}/`: `antes/` e `depois/` (arquivos alterados), `manifesto.json`, `mudancas.patch`, `aplicar.php` (aplica só se o blog for igual a `antes/`) e `PEDIDO-PARA-O-CLAUDE.md` (junção de três vias com `git merge-file` quando o blog foi personalizado). Modelo: `atualizacoes/2026-11-25-usuarios-e-seguranca/`. Só código: nunca `data/`, extensões ou temas do site |
| [Modaza] Travar o painel durante uma subida (Ambiente em atualização: aviso fixo em todas as telas, nenhum POST grava) | `app/Maintenance.php` (`guard()` chamado no início de `app/routes/admin.php`; POSTs liberados em `ALLOWED`) → botão em Ferramentas (`app/views/admin/tools.php`, rota `/admin/atualizacao`) e aviso em `app/views/admin/layout.php`. Ligado = `data/atualizacao.json` existe; `tools/montar-zip.php` não leva e `tools/trazer-do-servidor.php` não traz. Rota nova de POST que só lê (prévia, download): inclua em `ALLOWED` |
| Publicar o site no servidor e atualizar depois sem desfazer o que o time mudou no painel | `php tools/montar-zip.php` monta o .zip só com o que o site precisa (grava ao lado da pasta do projeto, nunca dentro; leva `data/envio.json`, o retrato do envio, com funções em `tools/envio.php`). Site já no ar: baixe a pasta do servidor para `servidor/` (fora do Git) e rode antes `php tools/trazer-do-servidor.php` (só mostra) e `--gravar` (traz posts, configurações, usuários, dados das extensões e mídia; código nunca vem, só é apontado). Depois de trocar o domínio: `php tools/verificar-enderecos.php https://seu-site.com.br` confere os endereços antigos (um por linha em `docs/enderecos-antigos.txt`). Passo a passo no comentário de cada script |
| Página pública de uma extensão, no layout do tema | `theme(__DIR__ . '/views/pagina.php', [...])` (caminho completo, como em `admin_view()`); endereços dela no `sitemap.xml` pela chave `'sitemap'` do `extension.php` (formato em `app/Extensions.php`) |
| Campos de uma extensão no editor de posts, primeira tela do painel, número ao lado de um item do menu | chaves `'editor'` (caixas `main`/`side` + `save`), `'admin_home'` e `'badge'` do `extension.php` (formato no comentário de `app/Extensions.php`). Usadas em `Admin::savePost()`, `app/views/admin/edit.php`, `app/routes/admin.php` e `app/views/admin/layout.php`. Script da caixa usa `window.adminPanel` (fim de `public/assets/admin.js`) |
| Funções utilitárias | `app/helpers.php` |
| Script de terminal | `tools/` (comece com `require dirname(__DIR__) . '/app/bootstrap.php';`) |
| Bloco de uma extensão num lugar do site, em qualquer tema (ex.: um formulário no fim dos posts); dados que só o servidor grava (reservas, pedidos) | chaves `'slots'` (`'lugar' => fn(array $vars): string`, os mesmos lugares de `slot()`, antes do bloco do tema; `'head'` para o CSS) e `'server_data'` (pastas de `data/` que o `.zip` de `tools/montar-zip.php` não leva e `tools/trazer-do-servidor.php` não traz; ponha também no `.gitignore`) do `extension.php`. Lidas em `slot()` (`app/helpers.php`) e `Extensions::slot()` / `serverData()` |
| Recurso opcional, que o dono pode querer ou não levar junto | uma extensão em `extensions/{nome}/` (veja abaixo) |

Classes em `app/NomeDaClasse.php` e `extensions/{nome}/NomeDaClasse.php` são
carregadas automaticamente.

## Conteúdo do site (páginas com campos)

Para sites institucionais e landing pages: quem desenvolve cria a página (campos + template),
o time de negócio só troca o conteúdo num formulário em Painel → Conteúdo do site.

- A página é uma página do blog (`type: page`) com `template` (nome do modelo) e `fields`
  (os valores). Ganha endereço, SEO, sitemap, busca, lixeira e versões do blog.
- O modelo mora no tema: `fields/{nome}.php` devolve `label`, `fields` (com `Field::*`) e,
  se quiser, `description`, `order`, `repeatable` (várias páginas, ex.: uma por marca) e
  `shared` (conteúdo de todas as páginas, como topo e rodapé, lido com `SiteContent::shared()`).
  `templates/{nome}.php` recebe `$fields` completos (toda chave existe). O tema padrão vale
  como reserva, igual aos outros templates.
- Os campos vêm do JSON montado pelo `admin.js` e passam por `Field::clean()` ao salvar
  (só ficam as chaves do modelo; `html` passa por `Html::clean()`). No template, imprima
  texto com `e()`; `html` e `heading` vão direto.
- `Posts` aplica a pasta do blog nos campos de imagem, arquivo, link e HTML (`Field::paths()`),
  põe o texto dos campos na busca e no resumo, e restaura `template` e `fields` nas versões.
- Campo novo num modelo não quebra páginas antigas: `Field::fill()` completa com vazio.
  Renomear uma chave perde o valor antigo (não há migração automática).
- O código está em `app/SiteContent.php` (modelos, páginas, conteúdo inicial),
  `app/Field.php` (tipos de campo) e nos handlers `Admin::content*()`.

## Temas

O tema Padrão é `theme/`. Cada tema instalado é uma pasta `themes/{nome}/` que só traz
o que muda: `theme()` e `partial()` usam o arquivo do tema ativo e, se ele não tiver, o
de `theme/` (`Themes::file()`). Guia completo para quem cria temas: `themes/README.md`.

- `theme.json` (obrigatório): nome, descrição e `options`, que viram o formulário de
  Painel → Temas → Personalizar. Valores com `theme_option('chave')`, gravados em
  `data/theme-options.json`. Tipos em `Themes::OPTION_TYPES`.
- `slots/{lugar}.php`: blocos nos lugares marcados com `slot()` nos templates de `theme/`
  (inclusive `header-actions`, dentro do cabeçalho).
  **Ao mexer em `theme/`, mantenha as chamadas `slot()`**: os temas dependem delas.
- `functions.php` (opcional): funções do tema, `'body_class'` (classes no `<body>` para o CSS
  seguir as opções) e `'routes'` para páginas novas (antes de `/{slug}`, nunca no `/admin`).
- `assets/`: `style.css` e `script.js` entram sozinhos; o resto com `theme_asset()`. Os
  temas ficam fora de `public/`, então os arquivos passam pela rota `/themes/{nome}/assets/...`.
- O tema escolhido fica em `setting('theme')` (`default` = `theme/`). O admin pode
  pré-visualizar outro tema só para ele (sessão `theme_preview`).
- Copiar entre sites: Baixar .zip (`Themes::export()`, leva `options.json` e as imagens das
  opções) → Enviar tema (`Themes::installZip()`). O .zip é lido em PHP puro (`Zip`), sem a extensão zip.
- O núcleo nunca depende de um tema específico. Tema = aparência e blocos de um site;
  extensão = recurso opcional do painel. Dado que precisa sobreviver à troca de tema
  não é do tema.

## Extensões

Recursos opcionais ficam isolados numa pasta `extensions/{nome}/`. Apagar a pasta
remove o recurso sem quebrar nada. Exemplo pronto: `extensions/wordpress-import/`.

- **O núcleo (`app/`, `theme/`) nunca referencia uma extensão.** Só a extensão
  conhece o núcleo, nunca o contrário.
- `extensions/{nome}/extension.php` devolve um array com `name`, e opcionalmente
  `routes` (função que recebe o `$router`) e `menu` (itens do painel). Formato
  completo no comentário de `app/Extensions.php`.
- Telas do painel: `admin_view(__DIR__ . '/views/tela.php', [...])`. Páginas públicas no
  layout do tema: `theme(__DIR__ . '/views/pagina.php', [...])`, e no sitemap pela chave `'sitemap'`.
- A extensão também pode pôr caixas no editor de posts e gravar campos dela no post (`'editor'`),
  escolher a primeira tela do painel (`'admin_home'`) e mostrar um número no menu (`'badge'`).
  Seção nova no `'group'` do menu entra no topo.
- Blocos no site, em qualquer tema: `'slots'` (os lugares de `slot()`, como `post-after-content`; `'head'`
  para o CSS). Dados que visitantes gravam no servidor (reservas, pedidos): `'server_data'`, para publicar
  o site sem apagar o que chegou lá (e a pasta no `.gitignore`, por ter dados pessoais).
- Script de terminal: `require dirname(__DIR__, 2) . '/app/bootstrap.php';`
- Dados que a extensão criar devem continuar válidos sem ela (ex.: posts
  importados são posts normais em `data/posts/`).
- Cada extensão tem um `README.md` curto dizendo o que faz e o que acontece ao apagá-la.

Antes de criar uma extensão, pergunte se o recurso é mesmo opcional. Se todo
blog precisa dele, ele vai no núcleo.

## Como os dados ficam guardados

```
data/settings.json        configurações do painel
data/users.json           usuários { "login": { name, email, role (admin|author), password (hash) } }
data/posts/{id}.json      um arquivo por post/página (fonte da verdade)
data/index.json           metadados de todos os posts (derivado; refeito por Posts::rebuildIndex())
data/search.json          palavras de cada post para a busca (derivado)
data/redirects.json       { "/antigo": "/novo/" }
data/terms.json           SEO de categorias e tags { "category": { "slug": { description, seo_title, seo_description, noindex } } }
data/not-found.json       últimos endereços com 404 { "/caminho": { count, last, from } }
data/theme-options.json   opções de cada tema { "tema": { "chave": valor } } (imagens do próprio tema como "assets/...")
data/revisions/{id}/      versões anteriores de cada post
data/envio.json           retrato do último .zip enviado ao servidor (tools/montar-zip.php, tools/envio.php)
data/sessions/, cache/, logs/, import/
```

Campos de um post: `id, type (post|page), status (draft|published|trash),
title, slug, content (HTML), excerpt, cover, cover_alt, categories[] (a primeira
é a principal), tags[], author, published_at, created_at, updated_at, seo_title,
seo_description, seo_keyword, seo_noindex, template` (modelo do Conteúdo do site;
`''` = página comum), `fields` (valores do modelo) e, quando importado, `wp_id`.
"Agendado" = `published` com `published_at` no futuro.

## Padrões de código

```php
// Rota (app/routes/site.php). Devolver false = 404.
$router->get('/arquivo/{ano:\d{4}}', fn($p) => Site::year((int) $p['ano']));

// Handler público (app/Site.php)
public static function year(int $year)
{
    $posts = array_filter(Posts::query(['type' => 'post', 'public' => true]),
        fn($p) => (int) date('Y', $p['ts']) === $year);
    if (!$posts) {
        return false;
    }
    theme('archive', ['label' => 'Ano', 'name' => (string) $year, 'posts' => array_values($posts), ...]);
    return true;
}

// Handler do painel (app/Admin.php)
public static function algo(): void
{
    Auth::requireAdmin();
    if (is_post()) {
        verify_csrf();
        // ... gravar ...
        flash('success', 'Salvo.');
        redirect('/admin/algo');
    }
    admin_view('algo', ['title' => 'Algo', 'active' => 'algo']);
}
```

Helpers mais usados: `e()`, `url()`, `absolute_url()`, `post_url()`, `post_path()`,
`term_url()`, `setting()`, `slugify()`, `format_date()`, `excerpt_from()`,
`input()`, `get_param()`, `redirect()`, `json_response()`, `flash()`,
`theme()`, `partial()`, `admin_view()`, `paginate()`.

## Testar

```bash
php -S localhost:8080 -t public public/index.php
```

- Com o servidor embutido, os erros aparecem na tela (`debug` liga sozinho).
- Para testar sem mexer nos dados reais: `BLOG_DATA_DIR=/tmp/blog-teste php -S ...`
- Verifique a sintaxe: `php -l arquivo.php`.
- Depois de mexer em `Posts::indexItem()` ou na busca, rode `php tools/reindex.php`.
- Conteúdo inicial de um tema (`content/`): `php tools/site-content.php` cria as páginas que
  faltam (`--update` sobrescreve, `--export` grava o que está no site de volta em `content/`).

## GitHub

Esta pasta é o site da Modaza, dentro do repositório `github.com/talys-marques/modaza`
(pasta `site/`). Ela nasceu de uma cópia do blog-system (`github.com/fabianokunst/blog-system`),
que é só uma base em comum: **nunca edite, faça commit ou push naquele repositório**. As
mudanças que a Modaza precisa no núcleo ficam aqui e estão listadas em `README.md`
("Mudanças no núcleo"), para uma atualização futura da base saber o que manter.

`data/` e `public/uploads/` ficam fora do Git (`.gitignore`): o conteúdo vivo está só no
servidor. Commit e push só quando o usuário pedir.
