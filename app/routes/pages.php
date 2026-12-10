<?php

declare(strict_types=1);

use App\Controllers\PublicPageController;

/** @var App\Core\Router $router */

$renderPublicPage = static function (string $view): void {
    require_once __DIR__ . '/../Views/pages/' . $view . '.php';
};

// Public pages routes
$router->get('/about-us', static function () use ($renderPublicPage): void { $renderPublicPage('company/about-us'); });
$router->get('/contact-us', static function () use ($renderPublicPage): void { $renderPublicPage('contact/contact-us'); });
$router->post('/contact-handler.php', static function () use ($renderPublicPage): void { $renderPublicPage('contact/contact-handler'); });
$router->get('/gallery', [PublicPageController::class, 'gallery']);
$router->get('/casa-clubs', static function () use ($renderPublicPage): void { $renderPublicPage('community/casa-clubs'); });
$router->get('/casa-trainers', static function () use ($renderPublicPage): void { $renderPublicPage('community/casa-trainers'); });
$router->get('/organiser', static function () use ($renderPublicPage): void { $renderPublicPage('community/organiser'); });
$router->get('/players', static function () use ($renderPublicPage): void { $renderPublicPage('community/players'); });
$router->get('/discover-games', [PublicPageController::class, 'discoverGames']);

// Legal pages routes
$router->get('/privacy-policy', static function () use ($renderPublicPage): void { $renderPublicPage('legal/privacy-policy'); });
$router->get('/terms-condition', static function () use ($renderPublicPage): void { $renderPublicPage('legal/termsCondition'); });
$router->get('/cancellation-policy', static function () use ($renderPublicPage): void { $renderPublicPage('legal/CancellationPolicy'); });
