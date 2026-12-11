<?php
/**
 * Instalação do site da Modaza (uma vez, pelo terminal), a partir do site Astro que está na pasta
 * acima de site/ (repositório modaza):
 *
 *   php themes/modaza/instalar.php                 ativa o tema, cria as páginas de content/ e
 *                                                   importa produtos, fotos e redirecionamentos
 *   php themes/modaza/instalar.php --atualizar     também sobrescreve os produtos que já existem
 *   php themes/modaza/instalar.php --origem=CAMINHO  pasta do site Astro (padrão: ../ de site/)
 *
 * Lê da origem: dados/produtos.csv, dados/produtos-em-analise.csv (viram rascunhos, com o motivo
 * em "Pendência"), dados/especificacoes.csv, public/img/produtos/{sku}/{n}.webp (as fotos já
 * convertidas pelo build do Astro: rode "npm run imagens" antes) e dist/_redirects (rode
 * "npm run build" antes). Precisa da conta de administrador (abra /admin no navegador antes).
 * Pode rodar de novo: produto que já existe (pelo endereço) fica como está, sem --atualizar.
 */
if (PHP_SAPI !== 'cli') {
    exit("Use pela linha de comando.\n");
}
require dirname(__DIR__, 2) . '/app/bootstrap.php';

$opcoes = getopt('', ['atualizar', 'origem:']);
$origem = rtrim($opcoes['origem'] ?? dirname(ROOT_DIR), '/\\');
$atualizar = isset($opcoes['atualizar']);

$admin = Auth::admin();
if (!$admin) {
    fwrite(STDERR, "Crie a conta de administrador antes (abra /admin no navegador).\n");
    exit(1);
}
foreach (['dados/produtos.csv', 'dados/especificacoes.csv', 'public/img/produtos'] as $f) {
    if (!file_exists("$origem/$f")) {
        fwrite(STDERR, "Não achei $origem/$f. Informe a pasta do site Astro com --origem=...\n");
        exit(1);
    }
}

// 1. Tema e configurações básicas
if (setting('theme') !== 'modaza') {
    Settings::save(['theme' => 'modaza']);
    echo "Tema Modaza ativado.\n";
}
if (setting('title') !== 'Modaza') {
    Settings::save(['title' => 'Modaza']);
}
Themes::config(); // functions.php do tema: MODAZA_PILARES, modaza_lista()...
if (!defined('MODAZA_PILARES')) {
    fwrite(STDERR, "O tema Modaza não carregou (themes/modaza/).\n");
    exit(1);
}

// 2. Páginas com campos (content/)
$log = SiteContent::install($admin['username']);
echo 'Páginas: ' . count($log['created']) . ' criada(s), ' . count($log['skipped']) . " já existia(m).\n";

// Menu do topo (Configurações → Menu): só troca o do blog novo (só "Início"), nunca um que o time mudou
if (Menu::items() == Menu::items(Settings::defaults()['menu'])) {
    Settings::save(['menu' => modaza_menu_padrao()]);
    echo "Menu do topo: Produtos, Catálogos, Onde encontrar, Garantia e Atendimento.\n";
}

// 3. Produtos
/** Linhas de um CSV com ";" (como o Excel em português grava), cada uma como [coluna => valor]. */
function modaza_csv(string $arquivo): array
{
    if (!is_file($arquivo)) {
        return [];
    }
    $h = fopen($arquivo, 'r');
    $cabecalho = null;
    $linhas = [];
    while (($linha = fgetcsv($h, 0, ';', '"', '')) !== false) {
        if ($cabecalho === null) {
            $cabecalho = array_map(fn($c) => trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $c)), $linha);
            continue;
        }
        if ($linha === [null]) {
            continue;
        }
        $linhas[] = array_combine($cabecalho, array_pad(array_slice($linha, 0, count($cabecalho)), count($cabecalho), ''));
    }
    fclose($h);
    return $linhas;
}

/** Texto puro com parágrafos (linhas em branco ou quebras) → HTML simples. */
function modaza_paragrafos(string $texto): string
{
    $partes = array_filter(array_map('trim', preg_split('/\n+/', str_replace("\r", '', $texto)) ?: []));
    return implode('', array_map(fn($p) => '<p>' . e($p) . '</p>', $partes));
}

$specs = [];
foreach (modaza_csv("$origem/dados/especificacoes.csv") as $s) {
    $specs[$s['sku']][] = $s;
}
$linhaPilar = array_flip(array_map(fn($n) => mb_strtolower($n, 'UTF-8'), MODAZA_PILARES));
$fotosDir = Media::dir() . '/produtos';
$template = SiteContent::template('produto');
$contagem = ['criados' => 0, 'atualizados' => 0, 'mantidos' => 0, 'fotos' => 0, 'erros' => 0];

$fontes = [['publicado', modaza_csv("$origem/dados/produtos.csv")], ['analise', modaza_csv("$origem/dados/produtos-em-analise.csv")]];
Posts::batch(function () use ($fontes, $specs, $linhaPilar, $origem, $fotosDir, $template, $atualizar, $admin, &$contagem) {
    foreach ($fontes as [$tipo, $linhas]) {
        foreach ($linhas as $p) {
            $sku = trim($p['sku']);
            $pilar = $linhaPilar[mb_strtolower(trim($p['categoria']), 'UTF-8')] ?? null;
            if ($sku === '' || !$pilar) {
                echo "  ignorado (SKU ou linha inválida): {$p['nome']}\n";
                $contagem['erros']++;
                continue;
            }
            $existente = Posts::findBySlug(slugify($p['slug']));
            if ($existente && ($existente['template'] ?? '') === 'produto' && !$atualizar) {
                $contagem['mantidos']++;
                continue;
            }

            // Fotos: public/img/produtos/{sku}/{n}.webp do Astro → public/uploads/produtos/{sku}/
            $imagens = [];
            $arquivos = glob("$origem/public/img/produtos/$sku/*.webp") ?: [];
            $arquivos = array_values(array_filter($arquivos, fn($f) => preg_match('/^\d+\.webp$/', basename($f))));
            usort($arquivos, fn($a, $b) => (int) basename($a) <=> (int) basename($b));
            foreach ($arquivos as $i => $arquivo) {
                $destino = "$fotosDir/$sku/" . basename($arquivo);
                if (!is_file($destino)) {
                    @mkdir(dirname($destino), 0775, true);
                    copy($arquivo, $destino);
                    $contagem['fotos']++;
                }
                $imagens[] = ['imagem' => "/uploads/produtos/$sku/" . basename($arquivo), 'alt' => $i === 0 ? $p['nome'] : $p['nome'] . ' – foto ' . ($i + 1)];
            }

            $ficha = $specs[$sku] ?? [];
            usort($ficha, fn($a, $b) => (int) $a['ordem'] <=> (int) $b['ordem']);
            $curta = trim($p['descricao_curta']);
            $publicar = $tipo === 'publicado' && in_array(normalize_text($p['ativo']), ['sim'], true) && $imagens;
            $pendencia = $tipo === 'analise' ? trim($p['motivo'] ?? '') : ($imagens ? '' : 'Sem foto.');

            $dados = [
                'type' => 'page',
                'template' => 'produto',
                'title' => trim($p['nome']),
                'slug' => $p['slug'],
                'status' => $publicar ? 'published' : 'draft',
                'author' => $admin['username'],
                'cover' => $imagens[0]['imagem'] ?? '',
                'cover_alt' => $imagens[0]['alt'] ?? '',
                'seo_description' => $curta !== '' ? excerpt_from(e($curta), 155) : '',
                'fields' => Field::clean($template['fields'], [
                    'sku' => $sku,
                    'pilar' => $pilar,
                    'subcategorias' => array_map(fn($n) => ['nome' => $n], modaza_lista($p['subcategoria'])),
                    'tags' => implode(', ', modaza_lista($p['tags'])),
                    'lancamento' => normalize_text($p['lancamento'] ?? '') === 'sim' ? 'sim' : '',
                    'descricao_curta' => $curta,
                    'descricao' => modaza_paragrafos($p['descricao']),
                    'garantia' => trim($p['garantia']),
                    'link_compra' => trim($p['link_compra']),
                    'imagens' => $imagens,
                    'especificacoes' => array_map(fn($s) => ['grupo' => trim($s['grupo']) ?: 'Informações gerais', 'atributo' => trim($s['atributo']), 'valor' => trim($s['valor'])], $ficha),
                    'pendencia' => $pendencia,
                ]),
            ];
            if ($existente) {
                $dados['id'] = $existente['id'];
            }
            Posts::save($dados);
            $contagem[$existente ? 'atualizados' : 'criados']++;
        }
    }
});
echo "Produtos: {$contagem['criados']} criado(s), {$contagem['atualizados']} atualizado(s), {$contagem['mantidos']} sem mudança, {$contagem['erros']} ignorado(s); {$contagem['fotos']} foto(s) copiada(s).\n";

// 4. Redirecionamentos do site antigo (o build do Astro grava em dist/_redirects)
$arquivo = "$origem/dist/_redirects";
if (is_file($arquivo)) {
    $pares = [];
    foreach (file($arquivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linha) {
        $partes = preg_split('/\s+/', trim($linha));
        if (count($partes) >= 2 && str_starts_with($partes[0], '/') && !str_starts_with($partes[0], '#') && $partes[0] !== $partes[1]) {
            $pares[$partes[0]] = $partes[1];
        }
    }
    Redirects::addMany($pares);
    echo 'Redirecionamentos: ' . count($pares) . " lido(s) de dist/_redirects.\n";
} else {
    echo "Sem dist/_redirects (rode npm run build no site Astro): redirecionamentos não importados.\n";
}
echo "Pronto.\n";
