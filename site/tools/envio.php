<?php
/**
 * "Base do envio": a impressão digital de cada arquivo que o último .zip levou ao servidor.
 * tools/montar-zip.php grava esse retrato em data/envio.json dentro do .zip; ele fica no servidor
 * e volta quando a pasta do servidor é baixada. tools/trazer-do-servidor.php compara a base com
 * o servidor e com o projeto para saber de que lado cada coisa mudou.
 *
 * Só funções, usadas pelos dois scripts (não é para rodar sozinho).
 */
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    exit("Este arquivo só tem funções. Use tools/montar-zip.php ou tools/trazer-do-servidor.php.\n");
}

const ENVIO_FILE = 'data/envio.json';

/** Impressão digital de um valor JSON já lido. */
function envio_value_hash($value): string
{
    return md5(json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
}

/**
 * Impressão digital de um arquivo. JSON vale pelo conteúdo (espaços e quebras de linha não contam);
 * arquivos de texto sem "\r", porque o FTP no modo texto troca as quebras de linha.
 */
function envio_hash(string $file): string
{
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    if ($ext === 'json') {
        $raw = (string) file_get_contents($file);
        $data = json_decode($raw, true);
        return $data === null && json_last_error() !== JSON_ERROR_NONE ? md5($raw) : envio_value_hash($data);
    }
    if (in_array($ext, ['php', 'css', 'js', 'html', 'htm', 'txt', 'svg', 'xml', 'md', 'htaccess', 'ini', 'csv'], true)) {
        return md5(str_replace("\r", '', (string) file_get_contents($file)));
    }
    return (string) md5_file($file);
}

/** Objeto JSON (chave => valor). Listas, textos e números são comparados inteiros. */
function envio_is_object($value): bool
{
    return is_array($value) && ($value === [] || !array_is_list($value));
}

/**
 * Árvore de impressões de um JSON, para comparar chave por chave (configurações, usuários,
 * redirecionamentos...): objeto vira ['#' => impressão, 'k' => [chave => árvore]]; o resto, só a impressão.
 */
function envio_tree($value)
{
    if (!envio_is_object($value) || $value === []) {
        return envio_value_hash($value);
    }
    $tree = ['#' => envio_value_hash($value), 'k' => []];
    foreach ($value as $key => $child) {
        $tree['k'][$key] = envio_tree($child);
    }
    return $tree;
}

/** Arquivos JSON soltos em data/ que se juntam chave por chave (os outros, arquivo por arquivo). */
function envio_is_keyed_json(string $relative): bool
{
    return (bool) preg_match('#^data/[^/]+\.json$#', $relative)
        && !in_array($relative, [ENVIO_FILE, 'data/index.json', 'data/search.json', 'data/not-found.json'], true);
}

/** Monta o data/envio.json de uma lista [caminho relativo ao projeto => arquivo no disco]. */
function envio_manifest(array $files): string
{
    $manifest = ['criado' => date('c'), 'arquivos' => [], 'json' => []];
    foreach ($files as $relative => $path) {
        $manifest['arquivos'][$relative] = envio_hash($path);
        if (envio_is_keyed_json($relative)) {
            $manifest['json'][$relative] = envio_tree(json_decode((string) file_get_contents($path), true));
        }
    }
    return json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
}
