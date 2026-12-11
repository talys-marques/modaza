<?php
/**
 * Extensões opcionais: cada uma é uma pasta em extensions/{nome}/.
 * Para tirar um recurso do blog, apague a pasta dele. O núcleo não depende
 * de nenhuma extensão.
 *
 * extensions/{nome}/extension.php devolve um array:
 *
 *   return [
 *       'name'   => 'Nome que aparece no painel',
 *       'routes' => function (Router $router) { $router->get('/admin/x', fn() => MinhaClasse::page()); },
 *       'menu'   => [['key' => 'x', 'url' => '/admin/x', 'label' => 'Rótulo', 'role' => 'admin']],
 *   ];
 *
 * 'routes' e 'menu' são opcionais. 'role' do menu: 'admin' (padrão) ou 'author'.
 * 'group' do menu: seção onde o item aparece ('Conteúdo', 'Administração'); padrão 'Ferramentas'.
 * 'sitemap' (opcional): função que devolve as páginas públicas da extensão para o sitemap.xml,
 * [['path' => '/agenda/', 'modified' => '2026-01-31T10:00:00-03:00'], ...] ('modified' pode faltar).
 * Página pública da extensão dentro do layout do tema: theme(__DIR__ . '/views/pagina.php', [...]).
 * Item do 'menu' com 'badge' => fn(): int mostra um número ao lado do nome (ex.: pedidos novos; 0 = nada).
 * 'group' que não existe no painel vira uma seção nova, no topo do menu.
 * 'admin_home' (opcional): a primeira tela do painel, no lugar da lista de posts (ex.: '/admin/inicio').
 * 'editor' (opcional): caixas da extensão no editor de posts e páginas, para campos dela.
 *
 *   'editor' => [
 *       'types' => ['post'],                          // 'post' e/ou 'page' (padrão: os dois)
 *       'main'  => __DIR__ . '/views/editor-main.php', // coluna do texto, antes do editor (recebe $post)
 *       'side'  => __DIR__ . '/views/editor-side.php', // coluna da direita, depois da capa (recebe $post)
 *       'save'  => fn(array $data, ?array $old): array => $data + ['minha_chave' => ...],
 *   ],
 *
 *   'save' lê o $_POST (input(), $_POST[...]) e devolve $data com os campos da extensão; $old é o post
 *   gravado (null se é novo). Roda antes de conferir o título, então o formulário volta preenchido.
 *   O campo fica no arquivo do post (data/posts/{id}.json) e continua lá se a extensão sair.
 *   Script da caixa: <script src="..." defer> na própria view, e o que depende do admin.js dentro de
 *   document.addEventListener('DOMContentLoaded', ...), com window.adminPanel (upload, pickMedia,
 *   markDirty, escapeHtml). Campo de imagem trocado por script: dispare 'refresh' no input escondido.
 * 'slots' (opcional): blocos da extensão nos lugares marcados com slot() nos templates, em qualquer
 * tema (lista dos lugares em themes/README.md). Cada função recebe as variáveis do template e devolve HTML:
 *
 *   'slots' => ['post-after-content' => fn(array $vars): string => MinhaClasse::bloco($vars['post'])],
 *
 *   O bloco da extensão sai antes do bloco do tema ativo no mesmo lugar. 'head' é o <head> (CSS da extensão).
 * 'server_data' (opcional): pastas de data/ que só o servidor grava (o que visitantes mandam: reservas,
 * pedidos), ex.: ['bookings']. Ficam fora do .zip de tools/montar-zip.php (publicar não apaga o que chegou
 * no site) e tools/trazer-do-servidor.php não traz. Inclua a pasta também no .gitignore (dados pessoais).
 * Classes em extensions/{nome}/NomeDaClasse.php são carregadas automaticamente.
 */
final class Extensions
{
    private static ?array $loaded = null;

    /** Extensões instaladas, indexadas pelo nome da pasta. */
    public static function all(): array
    {
        if (self::$loaded === null) {
            self::$loaded = [];
            foreach (glob(EXTENSIONS_DIR . '/*/extension.php') ?: [] as $file) {
                $config = require $file;
                if (is_array($config)) {
                    $folder = basename(dirname($file));
                    self::$loaded[$folder] = $config + ['name' => $folder];
                }
            }
        }
        return self::$loaded;
    }

    public static function routes(Router $router): void
    {
        foreach (self::all() as $extension) {
            if (isset($extension['routes']) && is_callable($extension['routes'])) {
                $extension['routes']($router);
            }
        }
    }

    /** Páginas públicas das extensões para o sitemap.xml: [['path' => ..., 'modified' => ...], ...]. */
    public static function sitemap(): array
    {
        $pages = [];
        foreach (self::all() as $extension) {
            if (isset($extension['sitemap']) && is_callable($extension['sitemap'])) {
                foreach ((array) $extension['sitemap']() as $page) {
                    if (is_array($page) && is_string($page['path'] ?? null) && str_starts_with($page['path'], '/')) {
                        $pages[] = ['path' => $page['path'], 'modified' => is_string($page['modified'] ?? null) ? $page['modified'] : null];
                    }
                }
            }
        }
        return $pages;
    }

    /** Primeira tela do painel escolhida por uma extensão ('admin_home'), ou null (lista de posts). */
    public static function adminHome(): ?string
    {
        foreach (self::all() as $extension) {
            $home = $extension['admin_home'] ?? null;
            if (is_string($home) && str_starts_with($home, '/admin/')) {
                return $home;
            }
        }
        return null;
    }

    /** Caixas das extensões no editor de um tipo de post ('post' ou 'page'): [['main' => arquivo|null, 'side' => arquivo|null], ...]. */
    public static function editors(string $type): array
    {
        $boxes = [];
        foreach (self::all() as $extension) {
            $editor = $extension['editor'] ?? null;
            if (is_array($editor) && in_array($type, (array) ($editor['types'] ?? ['post', 'page']), true)) {
                $file = fn(string $key) => is_string($editor[$key] ?? null) && is_file($editor[$key]) ? $editor[$key] : null;
                $boxes[] = ['main' => $file('main'), 'side' => $file('side')];
            }
        }
        return $boxes;
    }

    /** Campos das caixas do editor ('save' de cada extensão) acrescentados ao post que vai ser gravado. */
    public static function editorSave(array $data, ?array $old): array
    {
        foreach (self::all() as $extension) {
            $editor = $extension['editor'] ?? null;
            if (is_array($editor) && isset($editor['save']) && is_callable($editor['save'])
                && in_array($data['type'], (array) ($editor['types'] ?? ['post', 'page']), true)) {
                $result = $editor['save']($data, $old);
                $data = is_array($result) ? $result : $data;
            }
        }
        return $data;
    }

    /** HTML dos blocos que as extensões põem num lugar marcado com slot() ('slots' do extension.php). */
    public static function slot(string $name, array $vars): string
    {
        $html = '';
        foreach (self::all() as $extension) {
            $block = $extension['slots'][$name] ?? null;
            if (is_callable($block)) {
                $html .= (string) $block($vars);
            }
        }
        return $html;
    }

    /** Pastas de data/ que só o servidor grava ('server_data'): ['bookings', ...]. */
    public static function serverData(): array
    {
        $folders = [];
        foreach (self::all() as $extension) {
            foreach ((array) ($extension['server_data'] ?? []) as $folder) {
                if (is_string($folder) && preg_match('/^[a-z0-9_-]+$/', $folder)) {
                    $folders[] = $folder;
                }
            }
        }
        return array_values(array_unique($folders));
    }

    /** Itens que as extensões adicionam ao menu do painel. */
    public static function menu(): array
    {
        $items = [];
        foreach (self::all() as $extension) {
            foreach ($extension['menu'] ?? [] as $item) {
                $items[] = $item + ['role' => 'admin'];
            }
        }
        return $items;
    }
}
