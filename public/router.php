<?php

/**
 * Маршрутизатор для встроенного сервера PHP:
 *   cd public && php -S 127.0.0.1:8000 router.php
 * Путь задаётся относительно, поэтому работает и в папках с кириллицей.
 */
$publicPath = __DIR__;

$uri = urldecode(
    parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? ''
);

if ($uri !== '/' && is_file($publicPath.$uri)) {
    return false;
}

require_once $publicPath.'/index.php';
