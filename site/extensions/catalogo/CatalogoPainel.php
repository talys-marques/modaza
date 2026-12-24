<?php
/**
 * Telas Conteúdo → Catálogo (extensão "catalogo"). Lista e edita as páginas do modelo "produto" do
 * tema modaza, gravando como o Conteúdo do site do núcleo (Admin::contentEdit): campos em JSON
 * montado pelo admin.js, Field::clean() e Posts::save(). A lista lê só o índice (o resumo de cada
 * produto fica em $item['data'], chave 'index' do modelo), sem abrir os 300+ arquivos.
 */
final class CatalogoPainel
{
    private const POR_PAGINA = 50;

    /** Filtros de situação da lista: chave => rótulo. */
    private const SITUACOES = [
        '' => 'Todas as situações',
        'publicado' => 'Publicados',
        'rascunho' => 'Rascunhos',
        'lancamento' => 'Lançamentos',
        'pendencia' => 'Com pendência',
    ];

    /**
     * Blocos da tela do produto, na ordem. Campo do modelo que não estiver aqui vai para
     * "Outros campos", no fim.
     */
    private const BLOCOS = [
        ['titulo' => 'Identificação', 'campos' => ['sku', 'pilar', 'subcategorias', 'lancamento', 'tags']],
        ['titulo' => 'Textos', 'campos' => ['descricao_curta', 'descricao']],
        ['titulo' => 'Compra e garantia', 'campos' => ['link_compra', 'garantia']],
        ['titulo' => 'Fotos', 'campos' => ['imagens']],
        ['titulo' => 'Vídeos', 'campos' => ['video_unico', 'videos']],
        ['titulo' => 'Ficha técnica', 'campos' => ['especificacoes']],
        ['titulo' => 'Anotação interna', 'campos' => ['pendencia']],
    ];

    /* ================================================================ Lista */

    public static function lista(): void
    {
        Auth::requireLogin();
        $template = self::modelo();
        if (!$template) {
            admin_view('message', ['title' => 'Catálogo', 'active' => 'catalogo',
                'message' => 'O tema ativo não tem o modelo de produto. Ative o tema Modaza em Temas.']);
            return;
        }
        $linhas = MODAZA_PILARES;
        $todos = self::produtos();
        $contagem = array_fill_keys(array_keys($linhas), 0);
        foreach ($todos as $item) {
            $contagem[$item['data']['pilar']] = ($contagem[$item['data']['pilar']] ?? 0) + 1;
        }
        $atual = get_param('linha');
        if (!isset($linhas[$atual])) {
            $atual = (string) array_key_first(array_filter($contagem)) ?: 'construir';
        }
        $sub = get_param('sub');
        $situacao = isset(self::SITUACOES[get_param('situacao')]) ? get_param('situacao') : '';
        $q = normalize_text(get_param('q'));

        $daLinha = array_values(array_filter($todos, fn($i) => $i['data']['pilar'] === $atual));
        $subs = [];
        foreach ($daLinha as $item) {
            foreach ($item['data']['subcategorias'] as $nome) {
                $subs[$nome] = ($subs[$nome] ?? 0) + 1;
            }
        }
        ksort($subs, SORT_NATURAL | SORT_FLAG_CASE);

        $lista = array_values(array_filter($daLinha, function ($i) use ($sub, $situacao, $q) {
            $d = $i['data'];
            if ($sub !== '' && !in_array($sub, $d['subcategorias'], true)) {
                return false;
            }
            $ok = match ($situacao) {
                'publicado' => $i['status'] === 'published',
                'rascunho' => $i['status'] !== 'published',
                'lancamento' => !empty($d['lancamento']),
                'pendencia' => !empty($d['pendencia']),
                default => true,
            };
            if (!$ok) {
                return false;
            }
            return $q === '' || str_contains(normalize_text(implode(' ', [$i['title'], $d['sku'],
                implode(' ', $d['subcategorias']), implode(' ', $d['tags'] ?? [])])), $q);
        }));

        $paginaLinha = null;
        foreach (SiteContent::pages() as ['item' => $item, 'template' => $t]) {
            if ($t['name'] === 'pilar' && $item['slug'] === $atual) {
                $paginaLinha = $item;
            }
        }

        admin_view(__DIR__ . '/views/lista.php', [
            'title' => 'Catálogo',
            'active' => 'catalogo',
            'linhas' => $linhas,
            'atual' => $atual,
            'contagem' => $contagem,
            'subs' => $subs,
            'sub' => $sub,
            'situacoes' => self::SITUACOES,
            'situacao' => $situacao,
            'q' => get_param('q'),
            'paginacao' => paginate($lista, max(1, (int) get_param('p')), self::POR_PAGINA),
            'paginaLinha' => $paginaLinha,
            'css' => self::url('catalogo.css'),
        ]);
    }

    /* ============================================================== Edição */

    public static function editar(int $id): void
    {
        Auth::requireLogin();
        $post = Posts::find($id);
        $template = $post && $post['status'] !== 'trash' ? SiteContent::forPost($post) : null;
        if (!$template || $template['name'] !== 'produto') {
            if ($template) {
                redirect('/admin/content/' . $id); // página de outro modelo: abre no Conteúdo do site
            }
            flash('error', 'Produto não encontrado. Ele pode ter ido para a lixeira (Páginas → Lixeira).');
            redirect('/admin/catalogo');
        }
        Auth::requireCanEdit($post);

        if (is_post()) {
            verify_csrf();
            $values = json_decode(input_raw('fields'), true);
            if (!is_array($values)) {
                flash('error', 'Os campos não chegaram completos e nada foi salvo. Recarregue a página e tente de novo.');
                redirect('/admin/catalogo/' . $id);
            }
            $fields = Field::clean($template['fields'], $values);
            $fields['subcategorias'] = array_values(array_filter($fields['subcategorias'], fn($s) => $s['nome'] !== ''));
            $fields['imagens'] = array_values(array_filter($fields['imagens'], fn($i) => $i['imagem'] !== ''));
            $fields['videos'] = array_values(array_filter($fields['videos'], fn($v) => $v['link'] !== '' || $v['titulo'] !== ''));
            $foto = $fields['imagens'][0] ?? ['imagem' => '', 'alt' => ''];
            $data = [
                'id' => $id,
                'fields' => $fields,
                'title' => input('title') !== '' ? input('title') : $post['title'],
                'seo_description' => mb_substr(input('seo_description'), 0, 300),
                'status' => input('status') === 'published' ? 'published' : 'draft',
                // Imagem nas redes sociais e no Google: a primeira foto
                'cover' => $foto['imagem'],
                'cover_alt' => $foto['alt'],
            ];
            if (input('slug') !== '') {
                $data['slug'] = input('slug');
            }
            // Sem o mínimo para aparecer no site: fica em rascunho e diz o que falta
            $falta = self::falta($fields, $id);
            if ($data['status'] === 'published' && $falta) {
                $data['status'] = 'draft';
            }
            $saved = Posts::save($data);
            if ($falta) {
                flash('error', 'Salvo como rascunho. Para publicar, falta: ' . implode('; ', $falta) . '.');
            } else {
                flash('success', $saved['status'] === 'published' ? 'Salvo. As mudanças já estão no site.' : 'Salvo como rascunho: o produto ainda não aparece no site.');
            }
            if ($ruins = self::videosInvalidos($values['videos'] ?? null)) {
                flash('error', 'Vídeo que não vai aparecer no site: ' . implode('; ', $ruins) . '. Use o endereço completo (https://...) de um vídeo do YouTube ou do Vimeo.');
            }
            redirect('/admin/catalogo/' . $id);
        }

        $values = Field::fill($template['fields'], $post['fields']);
        admin_view(__DIR__ . '/views/editar.php', [
            'title' => $post['title'],
            'active' => 'catalogo',
            'post' => $post,
            'item' => Posts::item($id),
            'template' => $template,
            'values' => $values,
            'blocos' => self::blocos($template['fields']),
            'subcategorias' => self::subcategorias(),
            'falta' => $post['status'] === 'published' ? [] : self::falta($values, $id),
            'revisions' => array_slice(Posts::revisions($id), 0, 20),
            'css' => self::url('catalogo.css'),
            'js' => self::url('catalogo.js'),
        ]);
    }

    /** Novo produto da linha escolhida, em rascunho. */
    public static function novo(): void
    {
        $user = Auth::requireLogin();
        verify_csrf();
        $template = self::modelo();
        if (!$template) {
            flash('error', 'Ative o tema Modaza para cadastrar produtos.');
            redirect('/admin/catalogo');
        }
        $linha = isset(MODAZA_PILARES[input('linha')]) ? input('linha') : 'construir';
        $post = SiteContent::create($template, $user['username'], ['title' => 'Novo produto', 'fields' => ['pilar' => $linha]]);
        flash('success', 'Produto criado em rascunho. Preencha os blocos e, quando estiver pronto, escolha "Publicado".');
        redirect('/admin/catalogo/' . $post['id']);
    }

    /** Volta o produto para uma versão anterior (como Admin::restoreRevision, mas volta para cá). */
    public static function versao(int $id): void
    {
        Auth::requireLogin();
        verify_csrf();
        $post = Posts::find($id);
        if (!$post) {
            redirect('/admin/catalogo');
        }
        Auth::requireCanEdit($post);
        $ok = Posts::restoreRevision($id, input('revision'), !Auth::isAdmin());
        flash($ok ? 'success' : 'error', $ok ? 'Versão restaurada. A versão de antes continua na lista de versões.' : 'Versão não encontrada.');
        redirect('/admin/catalogo/' . $id);
    }

    /**
     * Clears the internal note ("pendencia") and nothing else. catalogo.js calls it asking for JSON,
     * so the product form stays on screen with whatever is not saved yet.
     */
    public static function dispensarPendencia(int $id): void
    {
        Auth::requireLogin();
        verify_csrf();
        $post = Posts::find($id);
        if (!$post || $post['status'] === 'trash' || ($post['template'] ?? '') !== 'produto') {
            if (wants_json()) {
                json_response(['error' => 'Produto não encontrado. Ele pode ter ido para a lixeira.'], 404);
            }
            redirect('/admin/catalogo');
        }
        Auth::requireCanEdit($post);
        if (trim((string) ($post['fields']['pendencia'] ?? '')) !== '') {
            // The note is not public: keep updated_at (sitemap) as it was
            Posts::save(['id' => $id, 'fields' => array_merge($post['fields'], ['pendencia' => ''])], false);
        }
        if (wants_json()) {
            json_response(['ok' => true]);
        }
        flash('success', 'Aviso de pendência dispensado.');
        redirect('/admin/catalogo/' . $id);
    }

    public static function lixeira(int $id): void
    {
        Auth::requireLogin();
        verify_csrf();
        $post = Posts::find($id);
        if (!$post || ($post['template'] ?? '') !== 'produto') {
            redirect('/admin/catalogo');
        }
        Auth::requireCanEdit($post);
        Posts::trash($id);
        flash('success', '“' . $post['title'] . '” foi para a lixeira e saiu do site. Para trazer de volta: Páginas → Lixeira → Restaurar.');
        redirect('/admin/catalogo?linha=' . rawurlencode((string) ($post['fields']['pilar'] ?? '')));
    }

    /** catalogo.js e catalogo.css da extensão (o painel só aceita scripts do próprio site). */
    public static function arquivo(string $nome): void
    {
        header('Content-Type: ' . (str_ends_with($nome, '.js') ? 'text/javascript' : 'text/css') . '; charset=UTF-8');
        header('Cache-Control: public, max-age=31536000, immutable');
        readfile(__DIR__ . '/' . $nome);
    }

    /* ============================================================ Interno */

    /** Modelo "produto" do tema ativo (carrega antes o functions.php, com MODAZA_PILARES), ou null. */
    private static function modelo(): ?array
    {
        $template = SiteContent::template('produto');
        return $template && defined('MODAZA_PILARES') ? $template : null;
    }

    /** Produtos fora da lixeira, do índice (com o resumo em 'data'), em ordem alfabética. */
    private static function produtos(): array
    {
        $out = [];
        foreach (Posts::items() as $item) {
            if (($item['template'] ?? '') === 'produto' && $item['type'] === 'page' && $item['status'] !== 'trash' && isset($item['data'])) {
                $out[] = $item;
            }
        }
        usort($out, fn($a, $b) => strcmp(normalize_text($a['title']), normalize_text($b['title'])));
        return $out;
    }

    /** Subcategorias já usadas em cada linha, para sugerir ao digitar: [linha => [nomes]]. */
    private static function subcategorias(): array
    {
        $out = [];
        foreach (self::produtos() as $item) {
            foreach ($item['data']['subcategorias'] as $nome) {
                $out[$item['data']['pilar']][$nome] = true;
            }
        }
        return array_map(function ($nomes) {
            $nomes = array_keys($nomes);
            natcasesort($nomes);
            return array_values($nomes);
        }, $out);
    }

    /** O que falta para o produto ir ao ar (lista vazia = pode publicar). */
    private static function falta(array $f, int $id): array
    {
        $falta = [];
        if (trim($f['sku']) === '') {
            $falta[] = 'o SKU';
        } else {
            foreach (self::produtos() as $item) {
                if ($item['id'] !== $id && $item['data']['sku'] === trim($f['sku'])) {
                    $falta[] = 'um SKU que não seja repetido (o ' . $f['sku'] . ' já é de “' . $item['title'] . '”)';
                }
            }
        }
        if (!array_filter($f['subcategorias'], fn($s) => trim($s['nome']) !== '')) {
            $falta[] = 'pelo menos uma subcategoria';
        }
        if (!array_filter($f['imagens'], fn($i) => $i['imagem'] !== '')) {
            $falta[] = 'pelo menos uma foto';
        }
        return $falta;
    }

    /** Submitted videos the site cannot show, as typed (Field::clean() may drop a malformed link). */
    private static function videosInvalidos($videos): array
    {
        $ruins = [];
        foreach (array_filter(is_array($videos) ? $videos : [], 'is_array') as $video) {
            $link = is_string($video['link'] ?? null) ? trim($video['link']) : '';
            $titulo = is_string($video['titulo'] ?? null) ? trim($video['titulo']) : '';
            if ($link === '' && $titulo !== '') {
                $ruins[] = '“' . $titulo . '” está sem o link';
            } elseif ($link !== '' && (!preg_match('#^https?://[^"\'<>\s]+$#i', $link) || !video_embed($link))) {
                $ruins[] = '“' . mb_strimwidth($link, 0, 80, '…') . '”';
            }
        }
        return $ruins;
    }

    private static function blocos(array $fields): array
    {
        $blocos = [];
        $usados = [];
        foreach (self::BLOCOS as $bloco) {
            $bloco['campos'] = array_values(array_filter($bloco['campos'], fn($k) => isset($fields[$k])));
            $usados = array_merge($usados, $bloco['campos']);
            if ($bloco['campos']) {
                $blocos[] = $bloco;
            }
        }
        $resto = array_values(array_diff(array_keys($fields), $usados));
        if ($resto) {
            $blocos[] = ['titulo' => 'Outros campos', 'campos' => $resto];
        }
        return $blocos;
    }

    private static function url(string $arquivo): string
    {
        return url('/admin/catalogo/' . $arquivo) . '?v=' . (int) @filemtime(__DIR__ . '/' . $arquivo);
    }
}
