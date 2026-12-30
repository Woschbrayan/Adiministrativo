<?php

// Para desenvolvimento: php -S localhost:8000 router.php. No Apache, o .htaccess faz este papel.

$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// Como no servidor real, somente os arquivos de assets são públicos.
if (preg_match('#^/app/adms/assets/.+\.(?!php)\w+$#', $path) && !str_contains($path, '..') && is_file(__DIR__ . $path)) {
    return false;
}

if ($path !== '/') {
    $_GET['url'] = ltrim($path, '/');
}
chdir(__DIR__);
require 'index.php';
