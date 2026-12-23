<?php
/**
 * Tema Modaza. Funções do catálogo (modaza_*), usadas nos templates, nos modelos (fields/) e na
 * extensão extensions/catalogo/ (tela Conteúdo → Catálogo do painel).
 *
 * - Produto = página do modelo "produto" (fields/produto.php), em /produtos/{slug}/. O resumo de
 *   cada produto (SKU, linha, subcategorias, foto...) fica no índice do blog ($item['data'], chave
 *   'index' do modelo), então as listas não abrem os 400+ arquivos.
 * - Linha (Construir, Decorar, Iluminar, Proteger) = página do modelo "pilar", em
 *   /categoria-produto/{linha}/. Ela traz o resumo, a foto e o texto de abertura de cada subcategoria.
 * - Subcategoria não tem página no painel: /categoria-produto/{linha}/{subcategoria}/ nasce dos
 *   produtos que a usam (rota no fim deste arquivo).
 */

/** As quatro linhas da marca, na ordem do site. O nome aparece no menu e nas páginas. */
const MODAZA_PILARES = ['construir' => 'Construir', 'decorar' => 'Decorar', 'iluminar' => 'Iluminar', 'proteger' => 'Proteger'];

/** Título de uma seção: texto pequeno acima, título e (opcional) um parágrafo. */
function modaza_campo_secao(string $label, bool $texto = true, string $hint = ''): array
{
    return Field::group($label, array_filter([
        'chamada' => Field::text('Texto pequeno acima do título', 'Ex.: Quem somos.'),
        'titulo' => Field::text('Título'),
        'texto' => $texto ? Field::textarea('Texto abaixo do título') : null,
    ]), $hint);
}

/** Endereço de uma subcategoria igual ao do site antigo: "Rodapé 2,5 cm" → "rodape-25-cm". */
function modaza_slug(string $text): string
{
    $text = strtr(mb_strtolower(trim($text), 'UTF-8'), accents_map());
    $text = (string) preg_replace('/(\d)[,.](?=\d)/', '$1', $text);
    return trim((string) preg_replace('/[^a-z0-9]+/', '-', $text), '-');
}

/** "a, b , c" ou "a|b" → ['a', 'b', 'c'] (tags e listas digitadas numa linha). */
function modaza_lista(string $text): array
{
    return array_values(array_filter(array_map('trim', preg_split('/[,|\n]/', $text) ?: []), fn($v) => $v !== ''));
}

function modaza_url_linha(string $pilar): string
{
    return url('/categoria-produto/' . $pilar . '/');
}

function modaza_url_sub(string $pilar, string $nome): string
{
    return url('/categoria-produto/' . $pilar . '/' . modaza_slug($nome) . '/');
}

/**
 * Resumo do produto guardado no índice (chave 'index' de fields/produto.php). Recebe os campos
 * completos. Endereços sem a pasta do blog (o índice é gravado assim).
 */
function modaza_indice_produto(array $f): array
{
    $foto = $f['imagens'][0] ?? ['imagem' => '', 'alt' => ''];
    return [
        'sku' => $f['sku'],
        'pilar' => $f['pilar'],
        'subcategorias' => array_values(array_filter(array_map(fn($s) => trim($s['nome']), $f['subcategorias']))),
        'tags' => modaza_lista($f['tags']),
        'foto' => strip_base($foto['imagem']),
        'alt' => $foto['alt'],
        'lancamento' => $f['lancamento'] === 'sim',
        'pendencia' => trim($f['pendencia']) !== '',
    ];
}

/** Um produto do índice pronto para os cartões e filtros. */
function modaza_produto(array $item): array
{
    $d = $item['data'];
    $subs = array_map(fn($nome) => ['nome' => $nome, 'slug' => modaza_slug($nome), 'url' => modaza_url_sub($d['pilar'], $nome)], $d['subcategorias'] ?? []);
    return [
        'id' => $item['id'],
        'slug' => $item['slug'],
        'nome' => $item['title'],
        'url' => post_url($item),
        'sku' => (string) ($d['sku'] ?? ''),
        'pilar' => $d['pilar'],
        'pilar_nome' => MODAZA_PILARES[$d['pilar']] ?? '',
        'subcategorias' => $subs,
        'tags' => $d['tags'] ?? [],
        'foto' => ($d['foto'] ?? '') !== '' ? add_base($d['foto']) : '',
        'alt' => (string) ($d['alt'] ?? ''),
        'lancamento' => !empty($d['lancamento']),
        'busca' => normalize_text(implode(' ', [$item['title'], $d['sku'] ?? '', MODAZA_PILARES[$d['pilar']] ?? '',
            implode(' ', $d['subcategorias'] ?? []), implode(' ', $d['tags'] ?? [])])),
    ];
}

/** Produtos publicados, em ordem alfabética. */
function modaza_produtos(): array
{
    static $lista = null;
    if ($lista === null) {
        $lista = [];
        foreach (Posts::items() as $item) {
            if (($item['template'] ?? '') === 'produto' && $item['type'] === 'page' && Posts::isPublic($item)
                && isset(MODAZA_PILARES[$item['data']['pilar'] ?? ''])) {
                $lista[] = modaza_produto($item);
            }
        }
        usort($lista, fn($a, $b) => strcmp(normalize_text($a['nome']), normalize_text($b['nome'])));
    }
    return $lista;
}

/** Produtos publicados por SKU. */
function modaza_por_sku(): array
{
    static $mapa = null;
    return $mapa ??= array_column(modaza_produtos(), null, 'sku');
}

/**
 * As linhas que têm produtos, com as subcategorias (as mais cheias primeiro) e o que vem da
 * página da linha (resumo, foto, textos das subcategorias): [slug => linha].
 */
function modaza_linhas(bool $vazias = false): array
{
    static $cache = [];
    if (isset($cache[$vazias])) {
        return $cache[$vazias];
    }
    $paginas = [];
    foreach (SiteContent::pagesOf('pilar') as $p) {
        $paginas[$p['slug']] = $p;
    }
    $linhas = [];
    foreach (MODAZA_PILARES as $slug => $nome) {
        $produtos = array_values(array_filter(modaza_produtos(), fn($p) => $p['pilar'] === $slug));
        if (!$produtos && !$vazias) {
            continue;
        }
        $subs = [];
        foreach ($produtos as $p) {
            foreach ($p['subcategorias'] as $s) {
                $subs[$s['slug']] ??= $s + ['produtos' => []];
                $subs[$s['slug']]['produtos'][] = $p;
            }
        }
        uasort($subs, fn($a, $b) => count($b['produtos']) <=> count($a['produtos']) ?: strcmp($a['slug'], $b['slug']));
        $pagina = $paginas[$slug] ?? null;
        $chamadas = [];
        foreach ($pagina['fields']['subcategorias'] ?? [] as $s) {
            $chamadas[modaza_slug($s['nome'])] = $s['texto'];
        }
        foreach ($subs as $k => $s) {
            $subs[$k]['chamada'] = $chamadas[$k] ?? '';
        }
        $linhas[$slug] = [
            'slug' => $slug,
            'nome' => $pagina['title'] ?? $nome,
            'url' => modaza_url_linha($slug),
            'resumo' => $pagina['fields']['resumo'] ?? '',
            'capa' => ($pagina['fields']['capa'] ?? '') ?: ($produtos[0]['foto'] ?? ''),
            'topo' => ($pagina['fields']['topo'] ?? []) + ['fundo' => '', 'encaixe' => 'repetir', 'selo' => '', 'selo_alt' => ''],
            'pagina' => $pagina,
            'produtos' => $produtos,
            'subcategorias' => $subs,
        ];
    }
    return $cache[$vazias] = $linhas;
}

/**
 * Product videos ready to print: [['titulo' => ..., 'player' => HTML]]. Links that video_embed()
 * does not recognise are skipped. The iframe title names the video for screen readers.
 */
function modaza_videos(array $videos, string $produto): array
{
    $lista = [];
    foreach ($videos as $video) {
        $player = video_embed($video['link']);
        if ($player === null) {
            continue;
        }
        $nome = $video['titulo'] !== '' ? $video['titulo'] : $produto . ($lista ? ' (' . (count($lista) + 1) . ')' : '');
        $lista[] = [
            'titulo' => $video['titulo'],
            'player' => str_replace('title="Vídeo"', 'title="' . e('Vídeo: ' . $nome) . '"', $player),
        ];
    }
    return $lista;
}

/** Mesma subcategoria primeiro, depois a mesma linha. */
function modaza_relacionados(array $post, int $limite = 4): array
{
    $atual = null;
    foreach (modaza_produtos() as $p) {
        if ($p['id'] === $post['id']) {
            $atual = $p;
        }
    }
    if (!$atual) {
        return [];
    }
    $subs = array_column($atual['subcategorias'], 'slug');
    $mesma = $linha = [];
    foreach (modaza_produtos() as $p) {
        if ($p['id'] === $atual['id']) {
            continue;
        }
        if (array_intersect($subs, array_column($p['subcategorias'], 'slug'))) {
            $mesma[] = $p;
        } elseif ($p['pilar'] === $atual['pilar']) {
            $linha[] = $p;
        }
    }
    return array_slice(array_merge($mesma, $linha), 0, $limite);
}

/** Conteúdo comum (topo, rodapé, contatos, revendas, perguntas): modelo "geral". */
function modaza_geral(): array
{
    return SiteContent::shared('geral');
}

/** A página publicada de um modelo de página única (ex.: 'catalogos', 'garantia'), ou null. */
function modaza_pagina(string $modelo): ?array
{
    return SiteContent::pagesOf($modelo)[0] ?? null;
}

/** Endereço da página de um modelo, com reserva fixa enquanto ela não existe. */
function modaza_url_pagina(string $modelo, string $reserva): string
{
    $p = modaza_pagina($modelo);
    return $p ? post_url($p) : url($reserva);
}

/** Perguntas frequentes (Rodapé e contatos); $home = só as marcadas para a página inicial. */
function modaza_faq(bool $home = false): array
{
    return array_values(array_filter(modaza_geral()['faq'] ?? [],
        fn($f) => $f['pergunta'] !== '' && (!$home || $f['home'] === 'sim')));
}

/** WhatsApp em link: "(51) 99501-6168" → https://wa.me/5551995016168 */
function modaza_whatsapp(string $numero): string
{
    $digitos = preg_replace('/\D/', '', $numero);
    if ($digitos === '') {
        return '';
    }
    return 'https://wa.me/' . (strlen($digitos) <= 11 ? '55' . $digitos : $digitos);
}

/** Cartão de produto (partials/card-produto.php). */
function modaza_cartao(array $produto, string $sizes = '(max-width: 40rem) 50vw, 18rem'): string
{
    return render_file(Themes::file('partials/card-produto'), ['produto' => $produto, 'sizes' => $sizes]);
}

/** Ícone SVG em linha (assets/icones.php: nome => conteúdo do <svg>, traços de 24px). */
function modaza_icone(string $nome, string $classe = ''): string
{
    static $icones = null;
    $icones ??= require __DIR__ . '/assets/icones.php';
    if (!isset($icones[$nome])) {
        return '';
    }
    return '<svg class="icon' . ($classe !== '' ? ' ' . e($classe) : '') . '" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"'
        . ' stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icones[$nome] . '</svg>';
}

/**
 * Forma que identifica cada linha (manual, "Grafismos > Formas"), na cor da linha.
 * $cor = 'currentColor' segue a cor do texto.
 */
function modaza_forma(string $pilar, string $classe = '', string $cor = ''): string
{
    $formas = [
        'construir' => ['0 0 210.26 210.12', 'M210.26 104.99V210.12H0V104.95L105.21 0Z'],
        'decorar' => ['0 0 208.26 208.26', 'M4.2 0H0v208.26h208.26v-4.2C208.26 91.54 116.72 0 4.2 0'],
        'iluminar' => ['0 0 217.58 217.58', 'M217.58 108.79a108.79 108.79 0 1 1-217.58 0a108.79 108.79 0 1 1 217.58 0'],
        'proteger' => ['0 0 208.26 208.26', 'M106.23 0h-4.2C74.77 0 49.15 10.61 29.88 29.89 10.61 49.15 0 74.77 0 102.03v106.23h208.26V102.03C208.26 45.77 162.49 0 106.23 0'],
    ];
    if (!isset($formas[$pilar])) {
        return '';
    }
    [$viewBox, $d] = $formas[$pilar];
    return '<svg' . ($classe !== '' ? ' class="' . e($classe) . '"' : '') . ' viewBox="' . $viewBox . '" aria-hidden="true" focusable="false">'
        . '<path fill="' . e($cor !== '' ? $cor : 'var(--' . $pilar . ')') . '" d="' . $d . '"/></svg>';
}

/** Trilha "Você está em" (partials/trilha.php): [[rótulo, endereço], ...], a última é a página atual. */
function modaza_trilha(array $itens): string
{
    return render_file(Themes::file('partials/trilha'), ['itens' => $itens]);
}

/** Endereço atual sem a pasta do blog e sem parâmetros, para marcar o item do menu. */
function modaza_caminho(): string
{
    return strip_base((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
}

/**
 * Menu do topo, de Configurações → Menu (Menu::links() do núcleo), pronto para o layout.php.
 * O primeiro item que leva a $produtos (a página "Todos os produtos") ganha 'mega' = true: abre o
 * mega menu com as linhas e subcategorias; assim o time escolhe a posição dele no menu.
 * Cada item: label, url ('' = só abre os subitens), new_tab, current, active, mega, children.
 */
function modaza_menu(string $produtos): array
{
    // Só o endereço da página, sem ?busca= nem #parte
    $caminho = fn(string $u) => parse_url($u, PHP_URL_FRAGMENT) === null && parse_url($u, PHP_URL_QUERY) === null ? rtrim((string) parse_url($u, PHP_URL_PATH), '/') : null;
    $alvo = $caminho($produtos);
    $mega = false;
    $itens = [];
    foreach (Menu::links() as $link) {
        $link['mega'] = !$mega && $link['url'] !== '' && $caminho($link['url']) === $alvo;
        $mega = $mega || $link['mega'];
        $itens[] = $link;
    }
    return $itens;
}

/** Menu inicial de um site novo (instalar.php): Produtos, Catálogos, Onde encontrar, Garantia, Atendimento. */
function modaza_menu_padrao(): array
{
    $pagina = fn(string $modelo, string $nome = '') => ($p = SiteContent::pageOf($modelo)) ? ['type' => 'page', 'id' => $p['id'], 'label' => $nome] : null;
    return array_values(array_filter([
        $pagina('produtos'),
        $pagina('catalogos'),
        ['type' => 'link', 'url' => '/#ondeencontrar', 'label' => 'Onde encontrar'],
        $pagina('garantia'),
        $pagina('atendimento', 'Atendimento'),
    ]));
}

/** Ficha técnica agrupada: [['grupo' => nome, 'pares' => [[atributo, valor]], 'destaques' => [valor]], ...]. */
function modaza_ficha(array $linhas): array
{
    $grupos = [];
    foreach ($linhas as $l) {
        if (trim($l['valor']) === '') {
            continue;
        }
        $nome = trim($l['grupo']) !== '' ? trim($l['grupo']) : 'Informações gerais';
        $grupos[$nome] ??= ['grupo' => $nome, 'pares' => [], 'destaques' => []];
        // "Destaque" vira lista com marcas, como no site antigo
        if (trim($l['atributo']) === 'Destaque') {
            $grupos[$nome]['destaques'][] = $l['valor'];
        } else {
            $grupos[$nome]['pares'][] = [$l['atributo'], $l['valor']];
        }
    }
    return array_values($grupos);
}

/** Nome do parceiro pelo endereço do link de compra ("taQi"), ou '' quando não é conhecido. */
function modaza_parceiro(string $link): string
{
    $host = (string) parse_url($link, PHP_URL_HOST);
    return str_contains($host, 'taqi.com.br') ? 'taQi' : '';
}

/** Ícone do botão de uma revenda: WhatsApp quando o link é wa.me, loja nos outros casos. */
function modaza_icone_link(string $link): string
{
    return modaza_icone(str_contains($link, 'wa.me') ? 'whatsapp' : 'store');
}

/**
 * Lista de produtos com a busca (partials/listagem.php), usada em Todos os produtos, nas linhas
 * e nas subcategorias.
 */
function modaza_listagem(array $vars): string
{
    return render_file(Themes::file('partials/listagem'), $vars + ['pilar' => null, 'sub' => null, 'legado' => false, 'lead' => '']);
}

/** Lista dos produtos de uma página nos dados estruturados (ItemList, até 50). */
function modaza_lista_ld(array $produtos): void
{
    Seo::addGraph([
        '@type' => 'ItemList',
        '@id' => '#produtos',
        'numberOfItems' => count($produtos),
        'itemListElement' => array_map(fn($p, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => full_url($p['url']), 'name' => $p['nome']],
            array_slice($produtos, 0, 50), array_keys(array_slice($produtos, 0, 50))),
    ]);
}

/** Arquivo SVG da marca (assets/marca/{nome}.svg) em linha, para herdar a cor do CSS. */
function modaza_marca(string $nome, string $classe = '', string $titulo = ''): string
{
    $arquivo = __DIR__ . '/assets/marca/' . basename($nome) . '.svg';
    if (!is_file($arquivo)) {
        return '';
    }
    $svg = (string) file_get_contents($arquivo);
    $attrs = ' class="' . e($classe) . '"' . ($titulo !== '' ? ' role="img" aria-label="' . e($titulo) . '"' : ' aria-hidden="true" focusable="false"');
    return (string) preg_replace('/<svg\b/', '<svg' . $attrs, $svg, 1);
}

/* ─── Mais vistos (extensions/mais-vistos/) ──────────────────────────────── */

/**
 * Marca que avisa a visita da página (script.js manda com sendBeacon). Vazio sem a extensão e na
 * pré-visualização do painel, para rascunho não contar.
 */
function modaza_visto(array $post, bool $preview = false): string
{
    if (!class_exists('MaisVistos') || $preview) {
        return '';
    }
    return '<span hidden data-visto="' . e(url('/vistos/' . $post['id'])) . '"></span>';
}

/** Produtos mais vistos nos últimos $dias, na ordem das visitas (só os publicados). */
function modaza_mais_vistos(int $dias, int $limite): array
{
    if (!class_exists('MaisVistos')) {
        return [];
    }
    $porId = array_column(modaza_produtos(), null, 'id');
    $lista = [];
    foreach (MaisVistos::top(MaisVistos::periodo($dias)) as $id => $visitas) {
        if (isset($porId[$id])) {
            $lista[] = $porId[$id];
            if (count($lista) === $limite) {
                break;
            }
        }
    }
    return $lista;
}

/* ─── Blog ─────────────────────────────────────────────────────────────── */

/** Posts publicados, do mais novo para o mais antigo (itens do índice). */
function modaza_posts_recentes(int $limite): array
{
    return array_slice(Posts::query(['type' => 'post', 'public' => true]), 0, $limite);
}

/** Cartão de um post do blog (partials/card-post.php). $nivel = nível do título (2 ou 3). */
function modaza_cartao_post(array $post, int $nivel = 3): string
{
    return render_file(Themes::file('partials/card-post'), ['post' => $post, 'nivel' => $nivel]);
}

/** Começo da trilha das páginas do blog: Início › Blog (a página dos posts, se houver). */
function modaza_trilha_blog(): array
{
    $trilha = [['Início', url('/')]];
    if ($blog = Posts::blogPage()) {
        $trilha[] = [$blog['title'], post_url($blog)];
    }
    return $trilha;
}

/** Categorias do blog como chips (home.php e archive.php). $atual = nome da categoria aberta. */
function modaza_chips_blog(string $atual = ''): string
{
    $categorias = Posts::terms('categories');
    if (count($categorias) < 2) {
        return '';
    }
    $blog = Posts::blogPage();
    $html = '<ul class="chips blog-chips" aria-label="Categorias do blog">';
    if ($blog) {
        $html .= '<li><a class="chip" href="' . e(post_url($blog)) . '"' . ($atual === '' ? ' aria-current="page"' : '') . '>Todos</a></li>';
    }
    foreach ($categorias as $c) {
        $html .= '<li><a class="chip" href="' . e(term_url('category', $c['name'])) . '"' . ($c['slug'] === slugify($atual) ? ' aria-current="page"' : '') . '>'
            . e($c['name']) . ' <span class="chip__count">' . (int) $c['count'] . '</span></a></li>';
    }
    return $html . '</ul>';
}

/** Página de uma subcategoria: /categoria-produto/{linha}/{subcategoria}/ */
function modaza_pagina_sub(string $pilar, string $sub)
{
    $linha = modaza_linhas()[$pilar] ?? null;
    $s = $linha['subcategorias'][$sub] ?? null;
    if (!$s) {
        return false;
    }
    $total = count($s['produtos']);
    $gerado = $total . ' ' . ($total === 1 ? 'opção' : 'opções') . ' de ' . mb_strtolower($s['nome'], 'UTF-8') . ' Modaza, da linha ' . $linha['nome'] . '.';
    $canonical = absolute_url('/categoria-produto/' . $pilar . '/' . $sub . '/');
    // Caminho completo: o template mora em templates/, junto com os dos modelos
    theme(__DIR__ . '/templates/subcategoria.php', [
        'linha' => $linha,
        'sub' => $s,
        'lead' => $s['chamada'] ?: $gerado,
        'meta' => [
            'title' => Seo::title($s['nome'] . ' – ' . $linha['nome']),
            'description' => $s['chamada'] !== '' ? $s['chamada'] . ' ' . $total . ' ' . ($total === 1 ? 'opção' : 'opções') . '.' : $gerado . ' Veja fotos, especificações técnicas e onde comprar.',
            'canonical' => $canonical,
            'image' => $s['produtos'][0]['foto'] ?? '',
            'schema' => 'collection',
            'page_type' => 'CollectionPage',
            'breadcrumb' => [['Início', absolute_url('/')], [$linha['nome'], full_url($linha['url'])], [$s['nome'], $canonical]],
        ],
        'body_class' => 'subcategoria',
    ]);
    return true;
}

return [
    'body_class' => fn(array $vars) => ['modaza'],
    'routes' => function (Router $router): void {
        $router->get('/categoria-produto/{pilar:[a-z]+}/{sub:[a-z0-9-]+}', fn($p) => modaza_pagina_sub($p['pilar'], $p['sub']));
    },
];
