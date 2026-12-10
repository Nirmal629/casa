<?php

// Central Entry Point & Router for PHP Built-in Server / Web Server
require_once __DIR__ . '/app/Helpers/WebAccess.php';
$uri = $_SERVER['REQUEST_URI'] ?? '/';
$path = rawurldecode(parse_url($uri, PHP_URL_PATH) ?? '');
if (\App\Helpers\WebAccess::blocked($path)) {
    http_response_code(404);
    exit('Not Found');
}
$filePath = __DIR__ . $path;

// Normalize the front-controller script name. PHP's built-in server can set
// SCRIPT_NAME to the requested virtual path, while Apache rewrite uses
// /index.php. The application router must see the same value in both cases.
if (PHP_SAPI === 'cli-server') {
    $_SERVER['SCRIPT_NAME'] = '/index.php';
}

// host/ and player/ are virtual MVC route prefixes in every environment.
// Do not let a local server treat them as physical directories/files.
$isVirtualRoleRoute = str_starts_with($path, '/host/') || str_starts_with($path, '/player/');

// Serve physical assets and legacy API scripts directly when they are not
// virtual MVC routes.
if (!$isVirtualRoleRoute && $path !== '/' && $path !== '/index.php' && file_exists($filePath) && !is_dir($filePath)) {
    return false;
}

// Dispatch all virtual MVC routes to the Central Application Router
require_once __DIR__ . '/app/app.php';


