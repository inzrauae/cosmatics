<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

/*
| Where the Laravel app lives. Checked in order:
|  1. one level up  — the domain's document root points at this "public" folder (recommended)
|  2. ~/cosmatics/backend — public files copied into public_html, app cloned from GitHub
|  3. ~/auraglow    — public files copied into public_html, app uploaded from the zip
*/
$appRoot = null;
foreach ([dirname(__DIR__), dirname(__DIR__).'/cosmatics/backend', dirname(__DIR__).'/auraglow'] as $candidate) {
    if (is_file($candidate.'/vendor/autoload.php')) {
        $appRoot = $candidate;
        break;
    }
}
if ($appRoot === null) {
    http_response_code(500);
    exit('Application not found: run composer install, or set the app folder in public/index.php.');
}

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = $appRoot.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require $appRoot.'/vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once $appRoot.'/bootstrap/app.php';

// The web root is always this folder (product image uploads are saved here).
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
