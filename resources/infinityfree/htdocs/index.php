<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$folder = __DIR__.'/tahanap';

if (! is_file($folder.'/.env')) {
    if (is_file(__DIR__.'/install.php')) {
        header('Location: /install.php', true, 302);
    } else {
        http_response_code(503);
        echo 'Tahanap is not set up yet. Upload install.php and open it to finish the setup.';
    }

    exit;
}

require $folder.'/hosting.php';

// The installer adds this file only after it saw that HTTPS works here.
if (is_file($folder.'/storage/framework/https-only') && ($_SERVER['HTTPS'] ?? 'off') === 'off') {
    header('Location: https://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'], true, in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true) ? 302 : 307);

    exit;
}

if (is_file($maintenance = $folder.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

/** @var Application $app */
$app = tahanap_application(__DIR__);

$app->handleRequest(Request::capture());
