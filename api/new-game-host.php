<?php
declare(strict_types=1);

// Legacy compatibility endpoint. New callers should use /api/create-event.
require_once __DIR__ . '/_security.php';

requireApiUser(['Host', 'Trainer']);
requireApiPost();

$controller = new \App\Controllers\HostController();
$controller->createGame();
