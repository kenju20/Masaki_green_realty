<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

// On cPanel this file is copied into public_html, so public_html becomes Laravel's
// public folder while the code stays outside it (plan/docs/DEPLOYMENT.md §2.2).
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
