<?php

declare(strict_types=1);

// Compatibility entry point for Apache setups where .htaccess rewriting is
// unavailable. Keep the request on the normal MVC dashboard route.
$entryScript = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/host/host-dashboard.php');
$deploymentPath = rtrim(dirname(dirname($entryScript)), '/.');
$_SERVER['SCRIPT_NAME'] = $deploymentPath . '/index.php';
require_once __DIR__ . '/../app/app.php';
