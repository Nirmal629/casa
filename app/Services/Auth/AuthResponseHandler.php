<?php

declare(strict_types=1);

namespace App\Services\Auth;

/** HTTP responses for authentication failures and role redirects. */
class AuthResponseHandler
{
    public static function redirectByRole(string $userType, string $message = ''): void
    {
        if (!empty($message)) {
            $_SESSION['auth_error'] = $message;
        }

        $type = strtolower(trim($userType));
        $routes = [
            'host'    => appUrl('host/host-dashboard.php'),
            'trainer' => appUrl('host/host-dashboard.php'),
            'player'  => appUrl('player/hub')
        ];

        $location = $routes[$type] ?? appUrl('index.php');
        header("Location: {$location}");
        exit;
    }

    public static function denyUnauthorized(int $code, string $redirectUrl, string $message): void
    {
        if (self::isJsonRequest()) {
            self::sendJsonResponse($code, $message);
        }

        $_SESSION['login_error'] = $message;
        header("Location: {$redirectUrl}");
        exit;
    }

    public static function isJsonRequest(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $uri    = $_SERVER['REQUEST_URI'] ?? '';
        return str_contains($accept, 'application/json') || str_contains($uri, '/api/');
    }

    public static function sendJsonResponse(int $code, string $message): void
    {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode(['error' => $message]);
        exit;
    }
}

