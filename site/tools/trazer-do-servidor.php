<?php
/**
 * Traz para o projeto o que mudou no site no ar: posts e páginas (inclusive Conteúdo do site),
 * configurações, scripts e cookies, usuários, redirecionamentos, dados das extensões e os
 * arquivos enviados pela Mídia. Rode antes de montar o próximo
 * .zip (tools/montar-zip.php), senão o .zip desfaz no servidor o que o time mudou no painel.
 *
 *   1. Baixe a pasta do site no servidor (a que tem app/, data/ e public/) e ponha em servidor/,
 *      dentro do projeto. servidor/ fica fora do Git: tem usuários e dados pessoais.
 *   2. php tools/trazer-do-servidor.php            mostra o que vem (não grava nada)
 *      php tools/trazer-do-servidor.php --gravar   traz para o projeto
 *      (pasta em outro lugar: php tools/trazer-do-servidor.php --gravar C:\caminho\da\pasta)
 *   3. Apague a pasta servidor/.
 *
 * Compara três versões de cada arquivo: a do último .zip (data/envio.json, que o .zip deixou no
 * servidor; veja tools/envio.php), a do servidor e a daqui. Mudou só no servidor: vem. Mudou só
 * aqui: fica. Mudou dos dois lados:
 * - configurações e outros JSON soltos em data/ juntam chave por chave; a mesma chave mudada dos
 *   dois lados é conflito, e fica a daqui;
 * - post ou página: fica a versão salva por último (updated_at);
 * - um lado apagou e o outro mudou: fica o que existe (nada se perde);
 * - o resto (uma imagem trocada dos dois lados): fica o daqui.
 * Os conflitos saem no relatório para decidir à mão. Sem data/envio.json no servidor (.zip antigo),
 * tudo o que difere vira "mudou dos dois lados": vem o que é novo, o resto aparece como conflito.
 *
 * Nunca traz código (app/, theme/, themes/, extensions/, tools/, public/assets/...), que só muda
 * aqui: se algum mudou no servidor, o relatório avisa. Também não traz sessões, cache, logs,
 * índices (refeitos no fim) e miniaturas. O registro
 * de 404 (data/not-found.json) vem inteiro do servidor, porque o daqui só tem os dos testes.
 */
if (PHP_SAPI !== 'cli') {
    exit("Use pela linha de comando.\n");
}
require dirname(__DIR__) . '/app/bootstrap.php';
require __DIR__ . '/envio.php';
ini_set('memory_limit', '-1');

$write = in_array('--gravar', $argv, true);
$given = null;
foreach (array_slice($argv, 1) as $arg) {
    if (!str_starts_with($arg, '--')) {
        $given = $arg;
    }
}
$root = str_replace('\\', '/', (string) realpath(ROOT_DIR));
$data = str_replace('\\', '/', (string) realpath(DATA_DIR));
$given = rtrim(str_replace('\\', '/', $given ?? "$root/servidor"), '/');

// Acha o site dentro do que foi baixado (servidor/, servidor/public_html/...).
$server = null;
foreach (array_merge([$given], glob("$given/*", GLOB_ONLYDIR) ?: [], glob("$given/*/*", GLOB_ONLYDIR) ?: []) as $dir) {
    if (is_file("$dir/data/settings.json")) {
        $server = str_replace('\\', '/', (string) realpath($dir));
        break;
    }
}
if ($server === null) {
    fwrite(STDERR, "Não achei o site baixado em $given.\nBaixe do servidor a pasta do site (a que tem app/, data/ e public/) e ponha em servidor/, dentro do projeto.\n");
    exit(1);
}
if (strtolower($server) === strtolower($root)) {
    fwrite(STDERR, "Essa é a pasta do projeto. Indique a pasta baixada do servidor.\n");
    exit(1);
}
// Dentro do projeto, só nas pastas que o .gitignore deixa de fora: o resto iria para o GitHub.
if (str_starts_with(strtolower($server . '/'), strtolower($root) . '/')
    && !preg_match('#^(servidor|public_html)(/|$)#i', substr($server, strlen($root) + 1))) {
    fwrite(STDERR, "A pasta baixada está dentro do projeto, mas fora de servidor/: assim ela iria para o GitHub.\nMova para servidor/ e rode de novo.\n");
    exit(1);
}

/** Caminho para o relatório: relativo ao projeto quando está dentro dele. */
function short_path(string $path): string
{
    $root = str_replace('\\', '/', (string) realpath(ROOT_DIR)) . '/';
    return str_starts_with(strtolower($path), strtolower($root)) ? substr($path, strlen($root)) : $path;
}

/** Arquivos de uma pasta: [caminho relativo => caminho completo]. */
function list_files(string $dir): array
{
    $files = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $path = str_replace('\\', '/', $file->getPathname());
            $files[substr($path, strlen($dir) + 1)] = $path;
        }
    }
    return $files;
}

/** Lê um JSON: [true, valor] ou [false, null] se o arquivo faltar ou estiver quebrado. */
function json_file(string $file): array
{
    if (!is_file($file)) {
        return [false, null];
    }
    try {
        return [true, json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR)];
    } catch (JsonException $e) {
        return [false, null];
    }
}

function show_value(bool $has, $value): string
{
    if (!$has) {
        return '(apagado)';
    }
    return mb_strimwidth((string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 0, 90, '…');
}

/**
 * Junta três versões de um valor JSON (base = árvore de envio_tree() ou null). Objetos que mudaram
 * dos dois lados vão chave por chave; o resto que mudou dos dois lados é conflito e fica o daqui.
 * $union: sem base nenhuma (.zip antigo), junta chave por chave em qualquer nível.
 * Devolve [existe, valor].
 */
function merge3($base, bool $hasL, $local, bool $hasS, $server, string $where, array &$conflicts, bool $union = false): array
{
    $hL = $hasL ? envio_value_hash($local) : null;
    $hS = $hasS ? envio_value_hash($server) : null;
    $hB = is_array($base) ? $base['#'] : $base;
    if ($hL === $hS || $hS === $hB) {
        return [$hasL, $local];
    }
    if ($hL === $hB) {
        return [$hasS, $server];
    }
    // Chave por chave só se o objeto já existia no envio (ou é o arquivo inteiro): dois itens novos
    // com a mesma chave (um evento 99 aqui e outro lá) são coisas diferentes, não se misturam.
    if ($hasL && $hasS && envio_is_object($local) && envio_is_object($server)
        && ($union || is_array($base) || !str_contains($where, ' › '))) {
        $keys = array_keys($local);
        foreach (array_keys($server) as $key) {
            if (!array_key_exists($key, $local)) {
                $keys[] = $key;
            }
        }
        $out = [];
        foreach ($keys as $key) {
            [$has, $value] = merge3(is_array($base) ? ($base['k'][$key] ?? null) : null,
                array_key_exists($key, $local), $local[$key] ?? null,
                array_key_exists($key, $server), $server[$key] ?? null, "$where › $key", $conflicts, $union);
            if ($has) {
                $out[$key] = $value;
            }
        }
        return [true, $out];
    }
    $conflicts[] = "$where\n      aqui:        " . show_value($hasL, $local) . "\n      no servidor: " . show_value($hasS, $server) . "\n      ficou o daqui";
    return [$hasL, $local];
}

$envio = json_file("$server/" . ENVIO_FILE)[1];
$envio = is_array($envio) ? $envio : null;
$baseFiles = $envio['arquivos'] ?? [];
$baseJson = $envio['json'] ?? [];
$baseTime = $envio ? (int) strtotime((string) $envio['criado']) : 0;

$serverFiles = list_files($server);
$local = fn(string $rel) => str_starts_with($rel, 'data/') ? $data . substr($rel, 4) : "$root/$rel";
// Pastas que só o servidor grava (reservas, pedidos: 'server_data' das extensões) ficam lá: são dados
// pessoais, e o .zip também não leva (tools/montar-zip.php).
$serverOnly = implode('|', array_map(fn($f) => preg_quote($f, '#'), Extensions::serverData()));
$ignore = '#^data/(sessions|cache|logs|import' . ($serverOnly !== '' ? "|$serverOnly" : '') . ')/|^data/(\.lock|index\.json|search\.json|envio\.json|atualizacao\.json)$|\.tmp$|^public/thumbs/|(^|/)(Thumbs\.db|\.DS_Store|desktop\.ini)$#i';
$isContent = fn(string $rel) => (bool) preg_match('#^(data/(?!\.htaccess$)|public/(wp-content/)?uploads/)#', $rel);

$rels = array_keys($serverFiles + $baseFiles);
// As revisões por último: dependem de o post continuar existindo.
usort($rels, fn($a, $b) => [str_starts_with($a, 'data/revisions/'), $a] <=> [str_starts_with($b, 'data/revisions/'), $b]);

$actions = [];    // caminho => ['op' => copy|write|delete, 'value' => ...]
$changes = [];    // grupo => [linhas]
$resolved = [];   // mudou dos dois lados, resolvido pela regra
$conflicts = [];  // para decidir à mão
$code = [];       // código que mudou no servidor
$onlyServer = []; // fora do envio, só no servidor
$missing = [];    // código do envio que não veio na pasta baixada
$kept = 0;        // mudou só aqui
$skipRevisions = [];

$group = function (string $rel): string {
    if (str_starts_with($rel, 'data/posts/')) {
        return 'Posts e páginas';
    }
    if (str_starts_with($rel, 'data/revisions/')) {
        return 'Versões anteriores dos posts';
    }
    return str_starts_with($rel, 'public/') ? 'Arquivos enviados (Mídia)' : 'Outros dados';
};
$postTitle = function (?string $file): string {
    $post = $file ? json_file($file)[1] : null;
    return is_array($post) ? (trim((string) ($post['title'] ?? '')) ?: '(sem título)') : '?';
};
$label = function (string $rel, string $from) use ($postTitle): string {
    return preg_match('#^data/posts/(\d+)\.json$#', $rel, $m) ? $postTitle($from) . " (id {$m[1]})" : $rel;
};
$take = function (string $rel, ?string $kind = null) use (&$actions, &$changes, &$conflicts, $serverFiles, $local, $group, $label): void {
    if (!isset($serverFiles[$rel])) {
        $actions[$rel] = ['op' => 'delete'];
        $changes[$group($rel)][] = 'apagado: ' . $label($rel, $local($rel));
        return;
    }
    if (str_ends_with($rel, '.json') && !json_file($serverFiles[$rel])[0]) {
        $conflicts[] = "$rel: o arquivo do servidor está quebrado (JSON inválido); ficou o daqui";
        return;
    }
    $actions[$rel] = ['op' => 'copy'];
    $changes[$group($rel)][] = ($kind ?? (is_file($local($rel)) ? 'alterado' : 'novo')) . ': ' . $label($rel, $serverFiles[$rel]);
};
$postWillExist = function (int $id) use (&$actions, $local): bool {
    $rel = "data/posts/$id.json";
    return isset($actions[$rel]) ? $actions[$rel]['op'] !== 'delete' : is_file($local($rel));
};

foreach ($rels as $rel) {
    if (preg_match($ignore, $rel)) {
        continue;
    }
    $hasS = isset($serverFiles[$rel]);
    $hB = $baseFiles[$rel] ?? null;

    // Código: só avisa.
    if (!$isContent($rel)) {
        if (!$hasS) {
            $missing[] = $rel;
        } elseif ($hB !== null) {
            if (envio_hash($serverFiles[$rel]) !== $hB) {
                $code[] = $rel;
            }
        } elseif (!is_file($local($rel))) {
            $onlyServer[] = $rel;
        } elseif ($envio && envio_hash($local($rel)) !== envio_hash($serverFiles[$rel])) {
            $onlyServer[] = "$rel (diferente do daqui)";
        }
        continue;
    }

    // Registro de 404: vem o do servidor.
    if ($rel === 'data/not-found.json') {
        if ($hasS && (!is_file($local($rel)) || envio_hash($local($rel)) !== envio_hash($serverFiles[$rel]))) {
            $take($rel, 'substituído pelo do servidor');
        }
        continue;
    }

    // JSON solto em data/: chave por chave.
    if (envio_is_keyed_json($rel)) {
        [$hasL, $localValue] = json_file($local($rel));
        [$okS, $serverValue] = json_file($serverFiles[$rel] ?? '');
        if ($hasS && !$okS) {
            $conflicts[] = "$rel: o arquivo do servidor está quebrado (JSON inválido); ficou o daqui";
            continue;
        }
        $name = substr($rel, 5);
        [$has, $value] = merge3($baseJson[$rel] ?? null, $hasL, $localValue, $hasS, $serverValue, $name, $conflicts, $envio === null);
        if ($has === $hasL && (!$has || envio_value_hash($value) === envio_value_hash($localValue))) {
            if ($hB !== null && $hasL && !in_array(envio_value_hash($localValue), [$hB, $hasS ? envio_value_hash($serverValue) : null], true)) {
                $kept++;
            }
            continue;
        }
        if (!$has) {
            $actions[$rel] = ['op' => 'delete'];
            $changes['Configurações e dados'][] = "apagado: $name";
            continue;
        }
        $keys = [];
        foreach (array_unique(array_merge(array_keys((array) $value), array_keys((array) $localValue)), SORT_REGULAR) as $key) {
            if (!is_array($localValue) || !is_array($value) || !array_key_exists($key, $localValue) || !array_key_exists($key, $value)
                || envio_value_hash($localValue[$key]) !== envio_value_hash($value[$key])) {
                $keys[] = $key;
            }
        }
        $shown = array_slice($keys, 0, 12);
        $actions[$rel] = ['op' => 'write', 'value' => $value];
        $changes['Configurações e dados'][] = "$name: " . implode(', ', $shown) . (count($keys) > 12 ? ' e mais ' . (count($keys) - 12) : '');
        continue;
    }

    // Revisões de post que não vai existir aqui (ou de outro post com o mesmo número): não vêm.
    if (preg_match('#^data/revisions/(\d+)/#', $rel, $m) && $hasS
        && (isset($skipRevisions[(int) $m[1]]) || !$postWillExist((int) $m[1]))) {
        continue;
    }

    // Arquivo por arquivo.
    $path = $local($rel);
    $hasL = is_file($path);
    if (!$hasL && $hB === null) {
        if (!$hasS) {
            continue;
        }
        // Post que não estava no último envio, mas é mais antigo que ele: sobra de envio antigo?
        if ($envio && preg_match('#^data/posts/(\d+)\.json$#', $rel, $m)) {
            $post = json_file($serverFiles[$rel])[1];
            if (is_array($post) && (int) strtotime((string) ($post['updated_at'] ?? '')) < $baseTime) {
                $skipRevisions[(int) $m[1]] = true;
                $conflicts[] = "$rel: \"" . ($post['title'] ?? '') . "\" está no servidor, não está aqui e é anterior ao último envio\n"
                    . "      (apagado aqui antes do envio, ou criado lá e não trazido?). Não veio; o arquivo está em " . short_path($serverFiles[$rel]);
                continue;
            }
        }
        $take($rel);
        continue;
    }
    $hS = $hasS ? envio_hash($serverFiles[$rel]) : null;
    $hL = $hasL ? envio_hash($path) : null;
    if ($hL === $hS || $hS === $hB) {
        if ($hL !== $hS) {
            $kept++;
        }
        continue;
    }
    if ($hL === $hB) {
        $take($rel);
        continue;
    }

    // Mudou dos dois lados.
    $where = $label($rel, $hasS ? $serverFiles[$rel] : $path);
    if (!$hasS) {
        $resolved[] = "$where: apagado no servidor, mas mudou aqui; ficou o daqui";
        continue;
    }
    if (!$hasL) {
        $take($rel, 'de volta');
        $resolved[] = "$where: apagado aqui, mas mudou no servidor; veio do servidor";
        continue;
    }
    if (preg_match('#^data/posts/(\d+)\.json$#', $rel, $m)) {
        $s = json_file($serverFiles[$rel])[1];
        $l = json_file($path)[1];
        if ($hB === null && ($s['created_at'] ?? '') !== ($l['created_at'] ?? '')) {
            $skipRevisions[(int) $m[1]] = true;
            $conflicts[] = "$rel: o número {$m[1]} foi usado para posts diferentes aqui (\"" . ($l['title'] ?? '') . '") e no servidor ("'
                . ($s['title'] ?? '') . "\").\n      Ficou o daqui; o do servidor precisa de outro número (arquivo em " . short_path($serverFiles[$rel]) . ")";
            continue;
        }
        $ts = (int) strtotime((string) ($s['updated_at'] ?? ''));
        $tl = (int) strtotime((string) ($l['updated_at'] ?? ''));
        if ($ts > $tl) {
            $take($rel);
        }
        $resolved[] = "$where: mudou aqui e no servidor; ficou a " . ($ts > $tl ? 'do servidor' : 'daqui')
            . ', salva por último (' . date('d/m/Y H:i', max($ts, $tl)) . ')';
        continue;
    }
    $conflicts[] = "$rel: mudou aqui e no servidor; ficou o daqui (o do servidor está em " . short_path($serverFiles[$rel]) . ")";
}

// ----------------------------------------------------------------- Relatório

echo 'Servidor: ' . short_path($server) . "\n";
echo $envio
    ? 'Base: o .zip montado em ' . date('d/m/Y H:i', $baseTime) . "\n"
    : "Sem data/envio.json no servidor (enviado com um .zip antigo): sem base, o que difere dos dois lados vira conflito.\n";

echo "\n" . ($write ? 'Trazido do servidor' : 'Vem do servidor') . ":\n";
if (!$changes) {
    echo "  nada\n";
}
foreach ($changes as $title => $lines) {
    if ($title === 'Versões anteriores dos posts') {
        echo "  $title: " . count($lines) . " arquivo(s)\n";
        continue;
    }
    echo "  $title (" . count($lines) . "):\n";
    foreach (array_slice($lines, 0, 25) as $line) {
        echo "    $line\n";
    }
    if (count($lines) > 25) {
        echo '    e mais ' . (count($lines) - 25) . "\n";
    }
}
if ($kept) {
    echo "\nMudaram só aqui e ficam como estão: $kept arquivo(s).\n";
}
if ($resolved) {
    echo "\nMudaram dos dois lados (resolvido pela regra):\n    " . implode("\n    ", $resolved) . "\n";
}
if ($conflicts) {
    echo "\nCONFLITOS para decidir à mão (" . count($conflicts) . "):\n    " . implode("\n    ", $conflicts) . "\n";
}
if ($code) {
    echo "\nCódigo que mudou no servidor (não vem; o próximo .zip sobrescreve):\n    " . implode("\n    ", $code) . "\n";
}
if ($onlyServer) {
    echo "\nSó no servidor, fora do que o .zip leva (não vem):\n";
    $groups = [];
    foreach ($onlyServer as $rel) {
        $parts = explode('/', $rel);
        $groups[count($parts) > 2 ? "$parts[0]/$parts[1]/" : $rel][] = $rel;
    }
    foreach (count($onlyServer) > 25 ? $groups : array_combine($onlyServer, array_map(fn($r) => [$r], $onlyServer)) as $name => $list) {
        echo "    $name" . (count($list) > 1 ? ' (' . count($list) . ' arquivos)' : '') . "\n";
    }
}
$logs = glob("$server/data/logs/*") ?: [];
if ($logs) {
    echo "\nLogs do servidor (erros, envios de e-mail):\n";
    foreach ($logs as $log) {
        printf("    %s (%.0f KB)\n", short_path($log), filesize($log) / 1024);
    }
}
if ($missing) {
    echo "\nFaltam na pasta baixada " . count($missing) . " arquivo(s) de código que o .zip levou, por exemplo:\n    "
        . implode("\n    ", array_slice($missing, 0, 5)) . "\n"
        . "    Parece que o download ficou pela metade: o que falta viraria \"apagado no servidor\".\n";
}

// ----------------------------------------------------------------- Gravação

$reminder = "\nDepois apague a pasta " . short_path($given) . ": ela tem usuários, denúncias e dados pessoais.\n";
if (!$write) {
    echo "\nNada foi gravado." . ($actions ? " Para trazer: php tools/trazer-do-servidor.php --gravar\n" : "\n");
    exit(0);
}
if ($missing && $envio) {
    fwrite(STDERR, "\nNada foi gravado: baixe de novo a pasta inteira do servidor.\n");
    exit(1);
}
if (!$actions) {
    echo "\nNada para trazer." . $reminder;
    exit(0);
}

Storage::lock(function () use ($actions, $serverFiles, $local): void {
    foreach ($actions as $rel => $action) {
        $target = $local($rel);
        $inData = str_starts_with($rel, 'data/') ? substr($rel, 5) : null;
        if ($action['op'] === 'delete') {
            $inData !== null ? Storage::delete($inData) : @unlink($target);
            if (str_starts_with($rel, 'data/revisions/')) {
                @rmdir(dirname($target)); // só se ficou vazia
            }
            continue;
        }
        if ($inData !== null && str_ends_with($rel, '.json')) {
            Storage::write($inData, $action['op'] === 'write' ? $action['value'] : json_file($serverFiles[$rel])[1]);
            continue;
        }
        $dir = dirname($target);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException("Não foi possível criar a pasta $dir.");
        }
        if (!@copy($serverFiles[$rel], $target)) {
            throw new RuntimeException("Não foi possível copiar $rel.");
        }
    }
});

// Posts mudaram: refaz índice e busca, sem reusar um número que o servidor já deu.
if (preg_grep('#^data/posts/#', array_keys($actions))) {
    $serverNext = (int) (json_file("$server/data/index.json")[1]['next_id'] ?? 0);
    $index = Storage::read('index.json', []);
    if ($serverNext > (int) ($index['next_id'] ?? 0)) {
        $index['next_id'] = $serverNext;
        Storage::write('index.json', $index, false);
    }
    Posts::rebuildIndex();
}

echo "\nPronto: " . count($actions) . " arquivo(s) trazido(s)." . ($conflicts ? ' Resolva os conflitos acima antes de montar o .zip.' : '') . "\n";
echo $reminder;
