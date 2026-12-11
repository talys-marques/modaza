<?php
/**
 * SEO das páginas públicas: título, meta tags, Open Graph, dados estruturados
 * (schema.org), o que entra ou não no Google e os redirecionamentos para o
 * endereço oficial. É o que o Yoast fazia no WordPress.
 * Opções em Painel → SEO (chaves seo_* de Settings); textos das categorias e tags em Terms.
 *
 * Site.php monta $meta de cada página e theme/layout.php imprime Seo::head($meta), que também
 * traz os ícones do site (favicon) e o link do feed. Campos de $meta (todos opcionais):
 *   title        título da aba, já com o nome do blog (use Seo::title())
 *   og_title     título para as redes sociais (vazio = title)
 *   headline     título do post nos dados estruturados
 *   description  meta description (vazio = descrição do site)
 *   canonical    URL absoluta oficial da página
 *   image        imagem para as redes sociais (vazio = imagem padrão); image_alt = texto alternativo dela
 *   type         'website' | 'article'
 *   published, modified, section (categoria principal), tags[], author [name, url]   só posts
 *   noindex      true = fora do Google
 *   schema       'post' | 'page' | 'collection' (listagens) | null = só os dados do site
 *   page_type    tipo da página no schema.org, um de PAGE_TYPES (vazio = WebPage). Vem do 'schema' do modelo
 *   breadcrumb   [[nome, URL absoluta], ...] do início até a página
 *
 * Os templates podem acrescentar dados estruturados enquanto montam a página (antes do layout):
 * Seo::faq() para perguntas frequentes visíveis e Seo::addGraph() para qualquer outro bloco.
 * Também ficam aqui o robots.txt e o llms.txt (resumo do site para assistentes de IA).
 */
final class Seo
{
    /** Separadores que o dono pode escolher para o título ("Post – Blog"). */
    public const SEPARATORS = ['–', '|', '-', '·', '•', '—'];

    /** Tipos de página aceitos em $meta['page_type'] (schema.org). */
    public const PAGE_TYPES = ['WebPage', 'AboutPage', 'ContactPage', 'FAQPage', 'CollectionPage', 'ItemPage', 'ProfilePage', 'QAPage'];

    /** Robôs que coletam textos para treinar modelos de IA. */
    public const AI_TRAINING = ['GPTBot', 'ClaudeBot', 'Google-Extended', 'Applebot-Extended', 'CCBot', 'meta-externalagent', 'Bytespider', 'cohere-training-data-crawler'];

    /** Robôs que leem páginas para responder perguntas e citar a fonte (ChatGPT, Claude, Perplexity...). */
    public const AI_ANSWERS = ['OAI-SearchBot', 'ChatGPT-User', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot', 'Perplexity-User', 'DuckAssistBot', 'MistralAI-User'];

    /** Perguntas frequentes e blocos extras acrescentados pelo template da página atual. */
    private static array $faq = [];
    private static array $nodes = [];

    /** Opções de Painel → SEO → robots.txt para os robôs de IA. */
    public static function aiChoices(): array
    {
        return [
            'allow' => 'Liberar todos: o site pode ser lido, citado e recomendado por ChatGPT, Claude, Gemini, Perplexity e afins',
            'answers' => 'Só para respostas: bloqueia os robôs que coletam textos para treinar IAs',
            'block' => 'Bloquear todos os robôs de IA',
        ];
    }

    /**
     * Perguntas frequentes que aparecem na página (FAQPage nos dados estruturados).
     * $items: [['question' => texto, 'answer' => HTML], ...]. Chame no template, antes do layout.
     * Se as mesmas perguntas aparecem em várias páginas, marque só uma (regra do Google).
     */
    public static function faq(array $items): void
    {
        foreach ($items as $item) {
            $question = trim((string) ($item['question'] ?? ''));
            $answer = trim(strip_tags((string) ($item['answer'] ?? ''), '<p><br><ul><ol><li><a><strong><b><em><i><h2><h3><h4>'));
            if ($question !== '' && $answer !== '') {
                self::$faq[] = [$question, $answer];
            }
        }
    }

    /**
     * Bloco extra de dados estruturados (schema.org) da página atual, ex.: o produto de uma página
     * de produto ou as filiais de uma empresa. '@id' começando com '#' vira URL da página + '#...'.
     * $main = é o assunto principal da página (mainEntity). Chame no template, antes do layout.
     */
    public static function addGraph(array $node, bool $main = false): void
    {
        self::$nodes[] = [$node, $main];
    }

    /** Referência a quem publica o site, para usar em addGraph() (ex.: 'provider' => Seo::publisher()). */
    public static function publisher(): array
    {
        return ['@id' => absolute_url('/') . (setting('seo_entity') === 'person' ? '#person' : '#organization')];
    }

    /** Telefones de Painel → SEO → Quem publica: [['label' => 'Central de Vendas', 'number' => '...'], ...]. */
    public static function phones(): array
    {
        $list = [];
        foreach (preg_split('/\R/', (string) setting('seo_entity_phones')) as $line) {
            $line = trim($line);
            [$label, $number] = preg_match('/^([^:\d+(]+):\s*(.+)$/u', $line, $m) ? [trim($m[1]), trim($m[2])] : ['', $line];
            if ($number !== '') {
                $list[] = ['label' => $label, 'number' => $number];
            }
        }
        return $list;
    }

    public static function separator(): string
    {
        $sep = (string) setting('seo_separator');
        return in_array($sep, self::SEPARATORS, true) ? $sep : '–';
    }

    /** "Texto – Nome do blog", com "– Página 2" a partir da segunda página. */
    public static function title(string $text, int $page = 1): string
    {
        $sep = self::separator();
        return $text . ($page > 1 ? " $sep Página $page" : '') . " $sep " . setting('title');
    }

    public static function homeTitle(int $page = 1): string
    {
        $sep = self::separator();
        if ($page > 1) {
            return setting('title') . " $sep Página $page";
        }
        return (string) (setting('seo_home_title') ?: setting('title') . (setting('tagline') ? " $sep " . setting('tagline') : ''));
    }

    /** Descrição da página inicial, usada também onde não há outra. */
    public static function siteDescription(): string
    {
        return (string) (setting('description') ?: setting('tagline'));
    }

    /** Descrição para listagens sem texto próprio: "Posts sobre X: Título 1, Título 2 e Título 3." */
    public static function listDescription(string $intro, array $posts): string
    {
        $titles = array_slice(array_column($posts, 'title'), 0, 3);
        $last = count($titles) > 1 ? ' e ' . array_pop($titles) : '';
        return excerpt_from($intro . ': ' . implode(', ', $titles) . $last . '.', 160);
    }

    /**
     * A página de uma categoria, tag ou autor pode aparecer no Google? $kind: 'category' | 'tag' | 'author'.
     * Listagem com um post só fica de fora (repete o próprio post, e o Google vê como conteúdo raso),
     * e a de autor também quando só uma pessoa escreve (repete a página do blog).
     */
    public static function indexable(string $kind, string $slug): bool
    {
        $allowed = match ($kind) {
            'author' => setting('seo_index_authors') && setting('show_author') && count(self::archiveSizes('author')) > 1,
            'tag' => setting('seo_index_tags') && !Terms::get('tag', $slug)['noindex'],
            default => !Terms::get($kind, $slug)['noindex'],
        };
        return $allowed && (self::archiveSizes($kind)[$slug] ?? 0) > 1;
    }

    /** Quantos posts públicos cada categoria, tag ou autor tem: [slug => quantidade]. */
    private static function archiveSizes(string $kind): array
    {
        static $sizes = [];
        return $sizes[$kind] ??= $kind === 'author'
            ? array_count_values(array_column(Posts::query(['type' => 'post', 'public' => true]), 'author'))
            : array_column(Posts::terms($kind === 'tag' ? 'tags' : 'categories'), 'count', 'slug');
    }

    /** Conteúdo da meta tag robots (o "max-image-preview:large" libera imagens grandes no Google Discover). */
    public static function robots(bool $noindex): string
    {
        if (setting('seo_hide_site')) {
            return 'noindex, nofollow';
        }
        return $noindex ? 'noindex, follow' : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';
    }

    /**
     * Tags de SEO do <head>: título, descrição, robots, canonical, ícones do site, feed, verificações,
     * Open Graph, Twitter e JSON-LD.
     */
    public static function head(array $meta): string
    {
        $meta += [
            'title' => setting('title'), 'og_title' => '', 'headline' => '', 'description' => self::siteDescription(),
            'canonical' => '', 'image' => '', 'image_alt' => '', 'type' => 'website', 'noindex' => false,
            'published' => '', 'modified' => '', 'section' => '', 'tags' => [], 'author' => null,
            'schema' => null, 'page_type' => '', 'breadcrumb' => [],
        ];
        $meta['image'] = $meta['image'] ?: (string) setting('default_image');
        $size = $meta['image'] !== '' ? Media::size($meta['image']) : null;

        $out = ['<title>' . e($meta['title']) . '</title>'];
        $tag = function (string $attr, string $name, $content) use (&$out) {
            if ((string) $content !== '') {
                $out[] = '<meta ' . $attr . '="' . e($name) . '" content="' . e($content) . '">';
            }
        };
        $tag('name', 'description', $meta['description']);
        $tag('name', 'robots', self::robots((bool) $meta['noindex']));
        if ($meta['canonical']) {
            $out[] = '<link rel="canonical" href="' . e($meta['canonical']) . '">';
        }
        $out[] = self::icons();
        if (Posts::query(['type' => 'post', 'public' => true])) {
            $out[] = '<link rel="alternate" type="application/rss+xml" title="' . e(setting('title')) . '" href="' . e(absolute_url('/feed/')) . '">';
        }
        $tag('name', 'google-site-verification', setting('seo_google'));
        $tag('name', 'msvalidate.01', setting('seo_bing'));
        $tag('property', 'og:locale', str_replace('-', '_', (string) setting('language')));
        $tag('property', 'og:site_name', setting('title'));
        $tag('property', 'og:type', $meta['type']);
        $tag('property', 'og:title', $meta['og_title'] ?: $meta['title']);
        $tag('property', 'og:description', $meta['description']);
        $tag('property', 'og:url', $meta['canonical']);
        if ($meta['image'] !== '') {
            $tag('property', 'og:image', full_url($meta['image']));
            $tag('property', 'og:image:width', $size[0] ?? '');
            $tag('property', 'og:image:height', $size[1] ?? '');
            $tag('property', 'og:image:alt', $meta['image_alt']);
        }
        if ($meta['type'] === 'article' && $meta['published']) {
            $tag('property', 'article:published_time', $meta['published']);
            $tag('property', 'article:modified_time', $meta['modified'] ?: $meta['published']);
            $tag('property', 'article:section', $meta['section']);
            foreach ($meta['tags'] as $name) {
                $tag('property', 'article:tag', $name);
            }
        }
        $tag('name', 'twitter:card', $meta['image'] !== '' ? 'summary_large_image' : 'summary');
        $tag('name', 'twitter:site', self::twitterUser());
        $json = json_encode(['@context' => 'https://schema.org', '@graph' => self::graph($meta, $size)],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE);
        $out[] = '<script type="application/ld+json">' . $json . '</script>';
        return implode("\n", $out) . "\n";
    }

    /**
     * Ícones do site: aba do navegador, Google (resultado da busca), Android e tela inicial do iPhone.
     * Com um PNG ou JPG em Configurações, saem as versões quadradas de Media::icon(); com SVG, ele mesmo.
     */
    public static function icons(): string
    {
        $favicon = (string) setting('favicon');
        if ($favicon === '' || str_ends_with(strtolower((string) strtok($favicon, '?#')), '.svg')) {
            return '<link rel="icon" href="' . e(favicon_url()) . '" type="image/svg+xml">';
        }
        $out = [];
        foreach ([32, 192] as $size) {
            if ($icon = Media::icon($favicon, $size)) {
                $out[] = '<link rel="icon" href="' . e($icon) . '" sizes="' . $size . 'x' . $size . '" type="image/png">';
            }
        }
        if (!$out) {
            $out[] = '<link rel="icon" href="' . e($favicon) . '">';
        }
        $out[] = '<link rel="apple-touch-icon" href="' . e(favicon_url(180)) . '">';
        return implode("\n", $out);
    }

    /**
     * Endereço oficial (Configurações → Endereço do site) com o caminho pedido, quando a
     * requisição chegou por outro domínio ou protocolo (http://, www...). null = já está certo.
     * Não vale no painel (um endereço digitado errado trancaria o dono do lado de fora)
     * nem no servidor embutido do PHP (testes locais com os dados de produção).
     */
    public static function hostRedirect(string $path): ?string
    {
        $configured = parse_url((string) setting('url'));
        if (empty($configured['host']) || PHP_SAPI === 'cli-server' || str_starts_with($path . '/', '/admin/')) {
            return null;
        }
        $host = (string) preg_replace('/:(80|443)$/', '', strtolower($_SERVER['HTTP_HOST'] ?? ''));
        $want = strtolower($configured['host']) . (isset($configured['port']) ? ':' . $configured['port'] : '');
        $scheme = strtolower($configured['scheme'] ?? 'http');
        if ($host === '' || ($host === $want && $scheme === (is_https() ? 'https' : 'http'))) {
            return null;
        }
        return site_origin() . ($_SERVER['REQUEST_URI'] ?? '/');
    }

    /**
     * Página pedida por um endereço diferente do canônico (sem a barra no fim, /page/1/...):
     * redireciona (301) para ele, como o WordPress. Só no site público e em GET.
     */
    public static function redirectToCanonical(string $canonical): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $base = site_url();
        if (($method !== 'GET' && $method !== 'HEAD') || str_starts_with(App::$path . '/', '/admin/') || !str_starts_with($canonical, $base . '/')) {
            return;
        }
        $want = substr($canonical, strlen($base));
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = rawurldecode((string) parse_url($uri, PHP_URL_PATH));
        if (App::$basePath !== '' && str_starts_with($path, App::$basePath)) {
            $path = substr($path, strlen(App::$basePath));
        }
        if ($path !== rawurldecode($want)) {
            $query = (string) parse_url($uri, PHP_URL_QUERY);
            redirect($want . ($query !== '' ? '?' . $query : ''), 301);
        }
    }

    /**
     * robots.txt: painel e resultados de busca fora (não valem nada no Google e gastam a visita do
     * robô), as linhas extras de Painel → SEO, a escolha sobre os robôs de IA e o sitemap.
     */
    public static function robotsTxt(): string
    {
        $lines = [
            '# robots.txt de ' . setting('title') . ' (Painel → SEO)',
            'User-agent: *',
            'Disallow: ' . url('/admin/'),
            'Disallow: ' . url('/search.json'),
            'Disallow: ' . url('/') . '*?s=',
        ];
        $extra = trim((string) setting('seo_robots'));
        if ($extra !== '') {
            $lines[] = $extra;
        }
        $ai = (string) setting('seo_ai');
        if ($ai === 'block' || $ai === 'answers') {
            $lines[] = '';
            $lines[] = $ai === 'block'
                ? '# Robôs de IA: fora do site inteiro.'
                : '# Robôs que coletam textos para treinar IAs: fora. Os que buscam respostas (ChatGPT, Claude, Perplexity...) seguem as regras acima.';
            foreach ($ai === 'block' ? [...self::AI_TRAINING, ...self::AI_ANSWERS] : self::AI_TRAINING as $bot) {
                $lines[] = 'User-agent: ' . $bot;
            }
            $lines[] = 'Disallow: /';
        }
        $lines[] = '';
        if (self::llmsEnabled()) {
            $lines[] = '# Resumo do site para assistentes de IA: ' . absolute_url('/llms.txt');
        }
        $lines[] = 'Sitemap: ' . absolute_url('/sitemap.xml');
        return implode("\n", $lines) . "\n";
    }

    /** O llms.txt existe? Não com o site escondido dos buscadores nem com os robôs de IA bloqueados. */
    public static function llmsEnabled(): bool
    {
        return !setting('seo_hide_site') && setting('seo_ai') !== 'block';
    }

    /**
     * llms.txt (llmstxt.org): o site em Markdown para assistentes de IA, com quem publica, as páginas,
     * os posts e as categorias, cada um com link e descrição. Só o que pode aparecer no Google.
     */
    public static function llmsTxt(): string
    {
        $line = fn(string $text) => trim((string) preg_replace('/\s+/u', ' ', $text));
        $name = fn(string $text) => str_replace(['[', ']'], ['(', ')'], $line($text));
        $describe = fn(array $item) => $line((string) ($item['description'] ?? '') ?: (string) $item['excerpt']);
        $entry = fn(array $item, string $extra = '') => '- [' . $name($item['title'] ?: '(sem título)') . '](' . full_url(post_url($item)) . ')'
            . $extra . (($text = $describe($item)) !== '' ? ': ' . $text : '');

        $out = ['# ' . $line((string) setting('title')), ''];
        if (($description = self::siteDescription()) !== '') {
            $out[] = '> ' . $line($description);
            $out[] = '';
        }
        $out = [...$out, ...self::llmsFacts(), ''];

        $items = array_filter(Posts::query(['public' => true]), fn($item) => empty($item['noindex']));
        $homeId = Posts::homePage()['id'] ?? null;
        // Páginas na ordem do menu do topo; as outras depois, em ordem alfabética.
        $order = [];
        foreach (Menu::links() as $link) {
            foreach ([$link, ...$link['children']] as $item) {
                $order[$item['url']] ??= count($order);
            }
        }
        $pages = array_filter($items, fn($item) => $item['type'] === 'page' && $item['id'] !== $homeId);
        usort($pages, fn($a, $b) => ($order[post_url($a)] ?? PHP_INT_MAX) <=> ($order[post_url($b)] ?? PHP_INT_MAX)
            ?: strnatcasecmp($a['title'], $b['title']));
        // Com descrição: as do menu e as que têm descrição de SEO. As outras (formulários, eventos) vão só como link no fim.
        $main = array_filter($pages, fn($item) => isset($order[post_url($item)]) || !empty($item['description']));
        if ($main) {
            $out[] = '## Páginas';
            $out[] = '';
            foreach ($main as $item) {
                $out[] = $entry($item);
            }
            $out[] = '';
        }

        $posts = array_values(array_filter($items, fn($item) => $item['type'] === 'post'));
        if ($posts) {
            $out[] = '## Blog: posts mais recentes';
            $out[] = '';
            foreach (array_slice($posts, 0, 30) as $item) {
                $out[] = $entry($item, ' (' . format_date($item['published_at']) . ')');
            }
            $out[] = '';
            $terms = array_filter(Posts::terms('categories'), fn($term) => Seo::indexable('category', $term['slug']));
            if ($terms) {
                $out[] = '## Categorias do blog';
                $out[] = '';
                foreach ($terms as $term) {
                    $out[] = '- [' . $name($term['name']) . '](' . full_url(term_url('category', $term['name'])) . '): '
                        . $term['count'] . ($term['count'] === 1 ? ' post' : ' posts');
                }
                $out[] = '';
            }
        }

        // "Optional" é o nome da seção que o assistente pode pular quando tem pouco espaço (padrão do llms.txt).
        $out[] = '## Optional';
        $out[] = '';
        $out[] = '- [Sitemap](' . absolute_url('/sitemap.xml') . '): todos os endereços do site';
        foreach (array_diff_key($pages, $main) as $item) {
            $out[] = '- [' . $name($item['title'] ?: '(sem título)') . '](' . full_url(post_url($item)) . ')';
        }
        if ($posts) {
            $out[] = '- [Feed RSS](' . absolute_url('/feed/') . '): posts novos';
            foreach (array_slice($posts, 30, 500) as $item) {
                $out[] = '- [' . $name($item['title'] ?: '(sem título)') . '](' . full_url(post_url($item)) . ') (' . format_date($item['published_at']) . ')';
            }
        }
        return implode("\n", $out) . "\n";
    }

    /** Quem publica, em lista, para o llms.txt: nome oficial, CNPJ, endereço, telefones e redes. */
    private static function llmsFacts(): array
    {
        $s = fn(string $key) => trim((string) setting($key));
        $facts = ['- Site oficial: ' . absolute_url('/')];
        if (setting('seo_entity') !== 'person') {
            $company = implode(' · ', array_filter([
                $s('seo_entity_legal_name'),
                $s('seo_entity_tax_id') !== '' ? 'CNPJ ' . $s('seo_entity_tax_id') : '',
                $s('seo_entity_founded') !== '' ? 'fundada em ' . $s('seo_entity_founded') : '',
            ]));
            if ($company !== '') {
                $facts[] = '- Empresa: ' . $company;
            }
            $city = implode(' – ', array_filter([$s('seo_entity_city'), $s('seo_entity_region')]));
            $address = implode(', ', array_filter([$s('seo_entity_street'), $city, $s('seo_entity_postal_code') !== '' ? 'CEP ' . $s('seo_entity_postal_code') : '']));
            if ($address !== '') {
                $facts[] = '- Endereço: ' . $address;
            }
            foreach (self::phones() as $phone) {
                $facts[] = '- ' . ($phone['label'] !== '' ? $phone['label'] : 'Telefone') . ': ' . $phone['number'];
            }
            if ($s('seo_entity_email') !== '') {
                $facts[] = '- E-mail: ' . $s('seo_entity_email');
            }
        }
        $profiles = array_filter(Social::links(), fn($link) => in_array($link['url'], self::profiles(), true));
        if ($profiles) {
            $facts[] = '- Redes sociais: ' . implode(', ', array_map(fn($link) => '[' . $link['label'] . '](' . $link['url'] . ')', $profiles));
        }
        return $facts;
    }

    /** Perfis oficiais nas redes (sameAs): só endereços de perfil, sem WhatsApp, e-mail e afins. */
    private static function profiles(): array
    {
        $links = array_filter(Social::links(), fn($link) => (bool) preg_match('#^https?://#i', $link['url'])
            && !preg_match('#^https?://(wa\.me|api\.whatsapp\.com|t\.me)/#i', $link['url']));
        return array_values(array_column($links, 'url'));
    }

    /** @usuario do X (Twitter) cadastrado em Redes sociais. */
    private static function twitterUser(): string
    {
        foreach ((array) setting('social', []) as $item) {
            $user = trim((string) ($item['user'] ?? ''));
            if (($item['network'] ?? '') === 'x' && $user !== '') {
                return preg_match('#^https?://(?:www\.)?(?:x|twitter)\.com/([\w]+)#i', $user, $m) ? '@' . $m[1]
                    : (preg_match('#^@?\w+$#', $user) ? '@' . ltrim($user, '@') : '');
            }
        }
        return '';
    }

    /**
     * Dados estruturados no formato que o Google lê: quem publica (com os dados da empresa), o site,
     * a página, a trilha, o post, as perguntas frequentes e os blocos de addGraph().
     */
    private static function graph(array $meta, ?array $size): array
    {
        $home = absolute_url('/');
        $language = (string) setting('language');
        $person = setting('seo_entity') === 'person';
        $name = (string) (setting('seo_entity_name') ?: setting('title'));
        $logo = (string) (setting('seo_entity_logo') ?: setting('logo'));
        $publisher = ['@type' => $person ? 'Person' : 'Organization', '@id' => self::publisher()['@id'], 'name' => $name, 'url' => $home];
        if ($logo !== '') {
            $logoSize = Media::size($logo);
            $publisher[$person ? 'image' : 'logo'] = array_filter([
                '@type' => 'ImageObject',
                '@id' => $home . '#logo',
                'url' => full_url($logo),
                'contentUrl' => full_url($logo),
                'width' => $logoSize[0] ?? null,
                'height' => $logoSize[1] ?? null,
                'caption' => $name,
            ]);
            if (!$person) {
                $publisher['image'] = ['@id' => $home . '#logo'];
            }
        }
        $publisher += $person ? [] : self::company();
        if ($profiles = self::profiles()) {
            $publisher['sameAs'] = $profiles;
        }
        $graph = [$publisher, array_filter([
            '@type' => 'WebSite',
            '@id' => $home . '#website',
            'url' => $home,
            'name' => setting('title'),
            'description' => self::siteDescription() ?: null,
            'publisher' => ['@id' => $publisher['@id']],
            'inLanguage' => $language,
            // Busca do site: ajuda o Google e os assistentes a saber como pesquisar aqui.
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => ['@type' => 'EntryPoint', 'urlTemplate' => $home . '?s={search_term_string}'],
                'query-input' => 'required name=search_term_string',
            ],
        ])];

        $url = (string) $meta['canonical'];
        if ($url === '' || !$meta['schema']) {
            return $graph;
        }
        $type = $meta['schema'] === 'collection' ? 'CollectionPage'
            : (in_array($meta['page_type'], self::PAGE_TYPES, true) ? $meta['page_type'] : 'WebPage');
        $page = array_filter([
            '@type' => self::$faq && $type !== 'FAQPage' ? [$type, 'FAQPage'] : $type,
            '@id' => $url . '#webpage',
            'url' => $url,
            'name' => $meta['title'],
            'description' => $meta['description'] ?: null,
            'isPartOf' => ['@id' => $home . '#website'],
            'inLanguage' => $language,
            'datePublished' => $meta['published'] ?: null,
            'dateModified' => $meta['modified'] ?: null,
        ]);
        $hasImage = $meta['image'] !== '' && $meta['schema'] !== 'collection';
        if ($hasImage) {
            $graph[] = array_filter([
                '@type' => 'ImageObject',
                '@id' => $url . '#primaryimage',
                'url' => full_url($meta['image']),
                'width' => $size[0] ?? null,
                'height' => $size[1] ?? null,
                'caption' => $meta['image_alt'] ?: null,
            ]);
            $page['primaryImageOfPage'] = ['@id' => $url . '#primaryimage'];
        }
        if ($meta['breadcrumb']) {
            $items = [];
            foreach (array_values($meta['breadcrumb']) as $i => [$label, $link]) {
                $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $label, 'item' => $link];
            }
            $graph[] = ['@type' => 'BreadcrumbList', '@id' => $url . '#breadcrumb', 'itemListElement' => $items];
            $page['breadcrumb'] = ['@id' => $url . '#breadcrumb'];
        }
        if ($url === $home) {
            $page['about'] = ['@id' => $publisher['@id']]; // a página inicial fala de quem publica
        }
        // Perguntas frequentes (Seo::faq): cada uma vira um Question, e a página, uma FAQPage.
        foreach (self::$faq as $i => [$question, $answer]) {
            $id = $url . '#faq-' . ($i + 1);
            $page['mainEntity'][] = ['@id' => $id];
            $graph[] = [
                '@type' => 'Question',
                '@id' => $id,
                'position' => $i + 1,
                'name' => $question,
                'answerCount' => 1,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer],
                'inLanguage' => $language,
            ];
        }
        // Blocos do template (Seo::addGraph), com '#id' relativo à página.
        foreach (self::$nodes as [$node, $main]) {
            if (str_starts_with((string) ($node['@id'] ?? ''), '#')) {
                $node['@id'] = $url . $node['@id'];
            }
            $graph[] = $node;
            if ($main && isset($node['@id'])) {
                $page[self::$faq ? 'about' : 'mainEntity'] = ['@id' => $node['@id']];
            }
        }
        $graph[] = $page;

        if ($meta['schema'] === 'post') {
            $graph[] = array_filter([
                '@type' => 'BlogPosting',
                '@id' => $url . '#article',
                'isPartOf' => ['@id' => $url . '#webpage'],
                'mainEntityOfPage' => ['@id' => $url . '#webpage'],
                'headline' => $meta['headline'] ?: $meta['title'],
                'description' => $meta['description'] ?: null,
                'datePublished' => $meta['published'] ?: null,
                'dateModified' => $meta['modified'] ?: null,
                // Post escrito pela conta da própria empresa (autor com o nome de quem publica): o autor é ela, não uma pessoa.
                'author' => !$meta['author'] ? null : (in_array(mb_strtolower(trim((string) ($meta['author']['name'] ?? ''))),
                    [mb_strtolower($name), mb_strtolower((string) setting('title'))], true)
                    ? ['@id' => $publisher['@id']] : array_filter(['@type' => 'Person'] + $meta['author'])),
                'publisher' => ['@id' => $publisher['@id']],
                'image' => $hasImage ? ['@id' => $url . '#primaryimage'] : null,
                'articleSection' => $meta['section'] ?: null,
                'keywords' => $meta['tags'] ? implode(', ', $meta['tags']) : null,
                'inLanguage' => $language,
            ]);
        }
        return $graph;
    }

    /** Dados da empresa (Painel → SEO → Quem publica) no formato do schema.org; o que estiver vazio fica de fora. */
    private static function company(): array
    {
        $s = fn(string $key) => trim((string) setting($key));
        $country = strtoupper(explode('-', (string) setting('language') . '-')[1]);
        $address = array_filter([
            'streetAddress' => $s('seo_entity_street'),
            'addressLocality' => $s('seo_entity_city'),
            'addressRegion' => $s('seo_entity_region'),
            'postalCode' => $s('seo_entity_postal_code'),
        ]);
        $phones = self::phones();
        return array_filter([
            'legalName' => $s('seo_entity_legal_name'),
            'description' => self::siteDescription(),
            'foundingDate' => $s('seo_entity_founded'),
            'taxID' => $s('seo_entity_tax_id'),
            'email' => $s('seo_entity_email'),
            'telephone' => $phones[0]['number'] ?? '',
            'address' => $address ? ['@type' => 'PostalAddress'] + $address + array_filter(['addressCountry' => $country]) : null,
            'contactPoint' => array_map(fn($phone) => array_filter([
                '@type' => 'ContactPoint',
                'contactType' => $phone['label'] ?: 'atendimento',
                'telephone' => $phone['number'],
                'areaServed' => $country,
                'availableLanguage' => (string) setting('language'),
            ]), $phones) ?: null,
        ]);
    }
}
