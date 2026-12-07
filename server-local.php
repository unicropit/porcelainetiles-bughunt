<?php

// Local testing only: `php -S 127.0.0.1:8000 server-local.php`.
// Serves real files (CSS, JS, images) directly and sends everything else to Laravel.
$path = __DIR__.parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($_SERVER['REQUEST_URI'] !== '/' && is_file($path) && ! str_ends_with($path, '.php')) {
    return false;
}

require __DIR__.'/index.php';
