<?php
/*
 * Toda requisição passa por aqui (ver .htaccess).
 */

// Servidor embutido do PHP (php -S): arquivos que existem são servidos direto.
// Menos .php (ex.: um que veio na cópia de wp-content/), que ele executaria.
if (PHP_SAPI === 'cli-server') {
    $file = realpath(__DIR__ . rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/'));
    // Só arquivos dentro de public/ (nada de /..\data\users.json)
    if ($file && $file !== realpath(__FILE__) && str_starts_with($file, realpath(__DIR__) . DIRECTORY_SEPARATOR) && is_file($file)
        && !preg_match('/\.(php\d?|phtml|phar)/i', $file)) {
        return false;
    }
}

require dirname(__DIR__) . '/app/bootstrap.php';

App::run();
