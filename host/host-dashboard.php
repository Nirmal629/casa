<?php

declare(strict_types=1);

// Compatibility entry point for Apache setups where .htaccess rewriting is
// unavailable. Keep the request on the normal MVC dashboard route.
$_SERVER['SCRIPT_NAME'] = '/index.php';
require_once __DIR__ . '/../app/app.php';
