<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// The repository root is the web root on Hostinger (Git deploy into public_html),
// so this file replaces Laravel's usual public/index.php.

if (! file_exists(__DIR__.'/vendor/autoload.php')) {
    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8"><title>Setting up</title>'
        .'<body style="font-family:system-ui,sans-serif;max-width:560px;margin:15vh auto;padding:0 20px;color:#17231d">'
        .'<h1 style="color:#0f3d2e">Website is being set up</h1>'
        .'<p>PHP dependencies are missing. Run <code>composer install --no-dev</code> in this folder '
        .'(Hostinger: hPanel &rarr; Advanced &rarr; Git &rarr; Deploy, or SSH).</p></body>';
    exit;
}

if (file_exists($maintenance = __DIR__.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__.'/vendor/autoload.php';

/** @var Application $app */
$app = require_once __DIR__.'/bootstrap/app.php';

$app->handleRequest(Request::capture());
