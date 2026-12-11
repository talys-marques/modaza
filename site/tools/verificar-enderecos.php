<?php
/**
 * Confere se os endereços antigos continuam abrindo (direto ou por redirecionamento 301) num site
 * no ar. Use logo depois de publicar, contra o domínio de verdade:
 *
 *   php tools/verificar-enderecos.php https://seu-site.com.br
 *   php tools/verificar-enderecos.php http://localhost:8080 docs/enderecos-antigos.txt
 *
 * A lista (padrão: docs/enderecos-antigos.txt) tem um caminho por linha; linhas com # são ignoradas.
 * Uma linha também pode ser um endereço completo (URL final copiada do Google Ads, com ou sem www.):
 * ele é testado como está, com ?gclid=teste123 no fim, como chega o clique num anúncio.
 * Aponta como problema: erro (4xx/5xx), redirecionamento temporário (302/307), cadeia com mais de
 * 2 saltos, parâmetros de campanha (gclid, gbraid, utm_*...) perdidos no caminho e, em /.well-known/,
 * arquivo que não sai como JSON. Termina com código 1 se houver problema.
 */
require dirname(__DIR__) . '/app/bootstrap.php';

$base = rtrim($argv[1] ?? (string) setting('url'), '/');
$list = $argv[2] ?? ROOT_DIR . '/docs/enderecos-antigos.txt';
if (!preg_match('#^https?://#', $base) || !is_file($list)) {
    fwrite(STDERR, "Uso: php tools/verificar-enderecos.php https://seu-site.com.br [lista.txt]\n");
    exit(1);
}
$paths = array_values(array_filter(array_map('trim', file($list)), fn($l) => $l !== '' && ($l[0] === '/' || preg_match('#^https?://#', $l))));
$context = stream_context_create([
    'http' => ['method' => 'GET', 'follow_location' => 0, 'ignore_errors' => true, 'timeout' => 20,
        'user_agent' => 'Mozilla/5.0 (verificador de enderecos)'],
]);

/** [status, Location, Content-Type] de um GET sem seguir redirecionamento. */
$fetch = function (string $url) use ($context): array {
    $stream = @fopen($url, 'r', false, $context);
    $headers = $stream ? (stream_get_meta_data($stream)['wrapper_data'] ?? []) : [];
    if ($stream) {
        fclose($stream);
    }
    $status = 0;
    $location = '';
    $type = '';
    foreach ($headers as $header) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $header, $m)) {
            $status = (int) $m[1]; // o último vale (o PHP junta os cabeçalhos de respostas intermediárias)
            $location = '';
            $type = '';
        } elseif (stripos($header, 'Location:') === 0) {
            $location = trim(substr($header, 9));
        } elseif (stripos($header, 'Content-Type:') === 0) {
            $type = trim(substr($header, 13));
        }
    }
    return [$status, $location, $type];
};

$problems = [];
$counts = ['direto' => 0, 'redirecionado' => 0];
echo count($paths) . " endereços em $base\n";
foreach ($paths as $n => $path) {
    if (preg_match('#^https?://#', $path)) {
        // URL final de anúncio: o Google acrescenta o gclid no clique
        $path .= preg_match('#[?&]gclid=#', $path) ? '' : (str_contains($path, '?') ? '&' : '?') . 'gclid=teste123';
        $url = $path;
    } else {
        $url = $base . implode('/', array_map(fn($part) => rawurlencode(rawurldecode($part)), explode('/', strtok($path, '?'))))
            . (str_contains($path, '?') ? '?' . substr($path, strpos($path, '?') + 1) : '');
    }
    $hops = [];
    $temporary = false;
    for ($i = 0; $i < 6; $i++) {
        [$status, $location, $type] = $fetch($url);
        if ($status < 300 || $status >= 400 || $location === '') {
            break;
        }
        $temporary = $temporary || in_array($status, [302, 303, 307], true);
        $url = preg_match('#^https?://#', $location) ? $location : (preg_replace('#^(https?://[^/]+).*$#', '$1', $url) . $location);
        $hops[] = $url;
    }
    $final = $hops ? end($hops) : '';
    $issue = '';
    if ($status === 0) {
        $issue = 'sem resposta';
    } elseif ($status >= 400) {
        $issue = "erro $status";
    } elseif ($temporary) {
        $issue = 'redirecionamento temporário (deveria ser 301)';
    } elseif (count($hops) > 2) {
        $issue = count($hops) . ' redirecionamentos seguidos';
    } elseif (str_starts_with($path, '/.well-known/') && !str_contains($type, 'json')) {
        $issue = 'tipo ' . ($type ?: 'vazio') . ' (o app precisa de application/json)';
    } elseif (str_starts_with($path, '/.well-known/') && $hops) {
        $issue = 'redirecionado (o app exige o arquivo no endereço exato)';
    } elseif (preg_match_all('#(?:^|[?&])((?:gclid|gbraid|wbraid|gad_[a-z]+|dclid|msclkid|fbclid|ad|utm_[a-z]+)=[^&]*)#', (string) parse_url($path, PHP_URL_QUERY), $m)) {
        foreach ($m[1] as $param) {
            if ($hops && !str_contains($final, $param)) {
                $issue = "perdeu $param";
                break;
            }
        }
    }
    $hops ? $counts['redirecionado']++ : $counts['direto']++;
    if ($issue !== '') {
        $problems[] = "$path → " . ($final !== '' ? str_replace($base, '', $final) . ' ' : '') . "($issue)";
    }
    if (($n + 1) % 25 === 0) {
        echo "\r  " . ($n + 1) . ' de ' . count($paths);
    }
}
echo "\r  {$counts['direto']} abrem direto, {$counts['redirecionado']} por redirecionamento\n";
if (!$problems) {
    echo "Nenhum problema.\n";
    exit(0);
}
echo count($problems) . " com problema:\n  " . implode("\n  ", $problems) . "\n";
exit(1);
