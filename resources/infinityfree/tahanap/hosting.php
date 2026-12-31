<?php

use Illuminate\Foundation\Application;

// Some setups end HTTPS before PHP, so links would otherwise start with http://.
if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' || str_contains($_SERVER['HTTP_CF_VISITOR'] ?? '', '"https"')) {
    $_SERVER['HTTPS'] = 'on';
}

require __DIR__.'/vendor/autoload.php';

/**
 * The public files are in htdocs itself instead of Laravel's usual "public" folder.
 */
function tahanap_application(string $publicFolder): Application
{
    /** @var Application $app */
    $app = require __DIR__.'/bootstrap/app.php';

    return $app->usePublicPath($publicFolder);
}
