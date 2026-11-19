<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\UserModel;
use App\Config\Database;
use Throwable;

/** Session and remember-token validation shared by authentication entry points. */
class AuthService
{
    public static function check(): bool
    {
        \App\Helpers\Session::start();

        if (!empty($_SESSION['user_id'])) {
            try {
                $user = (new UserModel(Database::getPdo()))->findAuthUserById((int) $_SESSION['user_id']);
                if (!$user) {
                    self::invalidateSession();
                    return false;
                }

                // Validate DB-backed security version on every authenticated request
                $expectedVersion = \App\Helpers\Session::computeSecurityVersion($user);
                $sessionVersion = (string) ($_SESSION['security_version'] ?? '');
                if ($sessionVersion !== '' && !hash_equals($expectedVersion, $sessionVersion)) {
                    self::invalidateSession();
                    return false;
                }
                if ($sessionVersion === '') {
                    $_SESSION['security_version'] = $expectedVersion;
                }

                $_SESSION['usertype'] = $user['USERTYPE'];
                $_SESSION['level'] = $user['LEVEL'] ?? '';
                $_SESSION['vlevel'] = $user['VERIFIED_LEVEL'] ?? '';
                return true;
            } catch (Throwable $e) {
                error_log('AuthGuard: account validation unavailable.');
                return false;
            }
        }

        return self::attemptRememberLogin();
    }

    public static function id(): ?int
    {
        if (self::check()) {
            return (int) $_SESSION['user_id'];
        }
        return null;
    }

    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }

        return [
            'id'           => $_SESSION['user_id'] ?? null,
            'name'         => $_SESSION['name'] ?? '',
            'username'     => $_SESSION['username'] ?? '',
            'usertype'     => $_SESSION['usertype'] ?? '',
            'gender'       => $_SESSION['gender'] ?? '',
            'vlevel'       => $_SESSION['vlevel'] ?? '',
            'level'        => $_SESSION['level'] ?? '',
            'country'      => $_SESSION['country'] ?? '',
            'province'     => $_SESSION['province'] ?? '',
            'city'         => $_SESSION['city'] ?? '',
            'games'        => $_SESSION['games'] ?? '',
            'profileImage' => $_SESSION['profileImage'] ?? '',
        ];
    }

    public static function clearRememberCookie(): void
    {
        \App\Helpers\RememberMe::clearCookie();
    }

    private static function invalidateSession(): void
    {
        $_SESSION = [];
        self::clearRememberCookie();
    }

    protected static function attemptRememberLogin(): bool
    {
        $userId = \App\Helpers\RememberMe::verify();
        if ($userId === null || $userId <= 0) {
            return false;
        }

        try {
            // Fetch authoritative user record from DB
            $db        = Database::getPdo();
            $userModel = new UserModel($db);
            $user      = $userModel->findAuthUserById($userId);

            if ($user && !empty($user['ID']) && $user['LOG_STATUS'] === 'Y' && $user['DEL_STATUS'] === 'N') {
                \App\Helpers\Session::establishUser($user);

                return true;
            }

            \App\Helpers\RememberMe::clearCookie();
        } catch (Throwable $e) {
            error_log("AuthGuard remember token error: " . $e->getMessage());
            \App\Helpers\RememberMe::clearCookie();
        }

        return false;
    }
}

