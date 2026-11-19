<?php

declare(strict_types=1);

use App\Controllers\PlayerController;
use App\Middleware\AuthGuard;

/** @var App\Core\Router $router */

$playerGuard = [AuthGuard::class, 'Player'];

// Canonical player pages.
$router->get('/player/hub', [PlayerController::class, 'hub'], $playerGuard);
$router->get('/player/dashboard', [PlayerController::class, 'dashboard'], $playerGuard);

$router->get('/player/profile', [PlayerController::class, 'profile'], $playerGuard);

// Event API Routes
$participationGuard = [AuthGuard::class, ['Player', 'Host', 'Trainer']];

$router->post('/api/join-event', [PlayerController::class, 'joinEvent'], $participationGuard);
$router->post('/api/update-invite-join', [PlayerController::class, 'acceptInvite'], $participationGuard);

$router->post('/api/cancel-event', [PlayerController::class, 'cancelEvent'], $participationGuard);
$router->post('/api/player-pay-ledger', [PlayerController::class, 'fetchMonthlyLedger'], $participationGuard);
$router->post('/api/player-ledger-data', [PlayerController::class, 'fetchMonthlyLedgerData'], $participationGuard);
$router->post('/api/join-event-default', [PlayerController::class, 'handleDefaultEventAction'], $participationGuard);
$router->post('/api/cancel-event-default', [PlayerController::class, 'handleDefaultEventAction'], $participationGuard);

// Review API Routes
$router->post('/api/save-review', [PlayerController::class, 'saveReview'], $participationGuard);

// Tournament Player Payment Routes
$router->post('/api/player-payment', [PlayerController::class, 'submitTournamentPayment'], $participationGuard);

// Player Completed Games Filter Routes
$router->post('/api/player-filter-complete', [PlayerController::class, 'filterCompletedGames'], $participationGuard);
$router->get('/api/player-filter-complete', [PlayerController::class, 'filterCompletedGames'], $participationGuard);




