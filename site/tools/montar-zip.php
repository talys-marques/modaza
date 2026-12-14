<?php
/**
 * Monta o .zip para enviar o site ao servidor: só o que o site precisa, tudo dentro de uma pasta
 * com o nome da pasta do projeto (ex.: meu-site/).
 *
 *   php tools/montar-zip.php                      grava meu-site.zip ao lado da pasta do projeto
 *   php tools/montar-zip.php C:\Users\eu\x.zip    grava onde você escolher (nunca dentro do projeto,
 *                                                 senão a sincronização mandaria o .zip ao GitHub)
 *
 * Fica de fora: docs/, backup/, .git/, user.txt e o que só serve no computador; temas que não
 * estão ativos; a importação do WordPress; as miniaturas de public/thumbs/ (o servidor refaz); e,
 * em data/, sessões, cache, logs, a exportação do WordPress, o registro de 404 (aqui só tem os
 * dos testes) e as pastas que só o servidor grava, como as reservas ('server_data' das extensões).
 *
 * O .zip leva os usuários do painel e os dados das extensões: não encaminhe e apague do servidor
 * depois de extrair.
 *
 * Leva também data/envio.json, o retrato do que foi enviado (tools/envio.php). Ele fica no servidor
 * e é a base de tools/trazer-do-servidor.php, que traz para o projeto o que mudou lá antes do
 * próximo .zip. Site já no ar: rode aquele script antes deste, senão o .zip desfaz o que o time
 * mudou no painel (passo a passo no comentário daquele script).
 */
if (PHP_SAPI !== 'cli') {
    exit("Use pela linha de comando.\n");
}
require dirname(__DIR__) . '/app/bootstrap.php';
require __DIR__ . '/envio.php';
ini_set('memory_limit', '-1'); // Zip::create() lê um arquivo inteiro por vez (PDFs grandes)

// Pasta dentro do .zip e nome do .zip: o nome da pasta do projeto (Blog-system → blog-system).
define('FOLDER', slugify(basename(ROOT_DIR)) ?: 'site');

$root = str_replace('\\', '/', ROOT_DIR);
$target = str_replace('\\', '/', $argv[1] ?? dirname($root) . '/' . FOLDER . '.zip');
$targetDir = realpath(dirname($target));
if ($targetDir === false) {
    fwrite(STDERR, 'A pasta ' . dirname($target) . " não existe.\n");
    exit(1);
}
$inside = fn(string $path) => str_starts_with(strtolower(str_replace('\\', '/', $path) . '/'), strtolower($root) . '/');
if ($inside($targetDir)) {
    fwrite(STDERR, "Grave o .zip fora da pasta do projeto: lá dentro ele iria para o GitHub.\n");
    exit(1);
}

$theme = (string) setting('theme');
$include = ['.htaccess', 'config.php', 'app', 'theme', 'extensions', 'tools', 'public', 'data'];
if ($theme !== '' && $theme !== 'default') {
    $include[] = "themes/$theme";
}
$exclude = [
    '#^extensions/wordpress-import/#',
    '#^public/thumbs/(?!\.htaccess$)#', // miniaturas; a regra de segurança da pasta vai
    '#^data/(sessions|cache|logs|import)/#',
    '#^data/not-found\.json$#',
    '#^data/envio\.json$#', // o .zip leva um novo, feito agora
    '#^data/atualizacao\.json$#', // [Modaza] Ambiente em atualização: a versão nova chega com o painel destravado
    '#(^|/)(Thumbs\.db|\.DS_Store|desktop\.ini)$#i',
];
// O que só o servidor grava (reservas, pedidos: 'server_data' das extensões): o .zip não leva,
// senão a cópia daqui (dos testes) apagaria o que chegou no site.
foreach (Extensions::serverData() as $folder) {
    $exclude[] = '#^data/' . preg_quote($folder, '#') . '/#';
}

$files = [];
foreach ($include as $item) {
    $list = [];
    if (is_file("$root/$item")) {
        $list[] = $item;
    } else {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$item", FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $list[] = substr(str_replace('\\', '/', $file->getPathname()), strlen($root) + 1);
            }
        }
    }
    foreach ($list as $relative) {
        foreach ($exclude as $pattern) {
            if (preg_match($pattern, $relative)) {
                continue 2;
            }
        }
        $files[FOLDER . '/' . $relative] = "$root/$relative";
    }
}
ksort($files);

echo 'Tema: ' . ($theme ?: 'default') . '. Compactando ' . count($files) . " arquivos...\n";
$relative = [];
foreach ($files as $name => $path) {
    $relative[substr($name, strlen(FOLDER) + 1)] = $path;
}
$tmp = $target . '.parcial';
Zip::create($tmp, $files, [FOLDER . '/' . ENVIO_FILE => envio_manifest($relative)]);

// Confere antes de trocar o .zip antigo: o que não pode faltar e o CRC de cada arquivo.
$zip = new Zip($tmp);
$names = $zip->files();
$must = ['.htaccess', 'config.php', 'app/bootstrap.php', 'public/index.php', 'public/.htaccess',
    'data/settings.json', 'data/users.json', ENVIO_FILE];
if ($theme !== '' && $theme !== 'default') {
    $must[] = "themes/$theme/theme.json";
}
$missing = array_filter($must, fn($m) => !isset($names[FOLDER . "/$m"]));
try {
    foreach (array_keys($names) as $name) {
        $zip->read($name);
    }
} catch (RuntimeException $e) {
    $missing[] = $e->getMessage();
}
unset($zip);
if ($missing) {
    @unlink($tmp);
    fwrite(STDERR, "O .zip não ficou certo (o antigo, se havia, continua igual):\n  " . implode("\n  ", $missing) . "\n");
    exit(1);
}
if (!rename($tmp, $target)) {
    fwrite(STDERR, "Não foi possível gravar $target (aberto em outro programa?).\n");
    exit(1);
}

printf("Pronto: %s\n%d arquivos, %.0f MB, tudo dentro da pasta %s/.\n",
    str_replace('/', DIRECTORY_SEPARATOR, $target), count($names), filesize($target) / 1048576, FOLDER);
echo "Na hospedagem (ex.: Hostinger): envie para public_html, extraia, mova o conteúdo de " . FOLDER . "/ (com o .htaccess) para public_html e apague o .zip.\n";
