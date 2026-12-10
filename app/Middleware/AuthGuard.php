<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Services\Auth\AuthService;
use App\Services\Auth\AuthResponseHandler;

class AuthGuard
{
    /**
     * Check if user is currently logged in or auto-logged in via remember cookie.
     */
    public static function check(): bool
    {
        return AuthService::check();
    }

    /**
     * Get logged-in user ID or null.
     */
    public static function id(): ?int
    {
        return AuthService::id();
    }

    /**
     * Get currently logged-in user details array from session.
     */
    public static function user(): ?array
    {
        return AuthService::user();
    }

    /**
     * Require authenticated session. Redirects or returns 401 if unauthenticated.
     */
    public static function authenticate(string $redirectUrl = '/'): array
    {
        // user() performs the same validation; avoid querying the account twice.
        $user = self::user();
        if ($user === null) {
            AuthResponseHandler::denyUnauthorized(401, $redirectUrl, 'Authentication required.');
        }

        return $user;
    }

    /**
     * Require authorized role(s). Redirects or returns 403 if role mismatch.
     */
    public static function authorize(string|array $allowedRoles, string $redirectUrl = '/'): array
    {
        $user = self::authenticate($redirectUrl);
        $userType = trim($user['usertype'] ?? '');

        $rolesArray = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
        $normalizedRoles = array_map('strtolower', array_map('trim', $rolesArray));

        if (!in_array(strtolower($userType), $normalizedRoles, true)) {
            if (AuthResponseHandler::isJsonRequest()) {
                AuthResponseHandler::sendJsonResponse(403, 'Forbidden access. Insufficient permissions.');
            }
            AuthResponseHandler::redirectByRole($userType, 'Unauthorized access.');
        }

        return $user;
    }

    /**
     * Guest guard: Ensures user is NOT logged in.
     */
    public static function guest(string $redirectUrl = ''): void
    {
        $user = self::user();
        if ($user !== null) {
            $userType = trim($user['usertype'] ?? '');
            AuthResponseHandler::redirectByRole($userType);
        }
    }

    /**
     * Middleware handler entry point for routing.
     */
    public static function handle(string|array $roles = []): bool
    {
        if (empty($roles)) {
            self::authenticate();
        } else {
            self::authorize($roles);
        }
        return true;
    }

    /**
     * Clear invalid/expired remember token cookie.
     */
    public static function clearRememberCookie(): void
    {
        AuthService::clearRememberCookie();
    }
}
