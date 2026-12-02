<?php

declare(strict_types=1);

namespace App\Core;

use App\DAO\TokenDAO;
use App\DAO\UserDAO;
use App\Helpers\Cookie;
use App\Models\User;

/**
 * Estado de autenticación: usuario en sesión, cookie "Recordarme" y verificación de permisos.
 */
final class Auth
{
    public const REMEMBER_COOKIE = 'remember_me';

    private static ?User $user = null;
    private static bool $resolved = false;

    public static function user(): ?User
    {
        if (!self::$resolved) {
            self::$resolved = true;
            $id = Session::get('user_id');
            if ($id) {
                $user = (new UserDAO())->findWithPermissions((int) $id);
                if ($user && $user->active) {
                    self::$user = $user;
                } else {
                    Session::forget('user_id');
                }
            }
            if (self::$user === null) {
                self::$user = self::loginFromRememberCookie();
            }
        }
        return self::$user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        return self::user()?->id;
    }

    public static function can(string $permission): bool
    {
        return self::user()?->can($permission) ?? false;
    }

    /** Inicia sesión: regenera el ID de sesión (evita fijación de sesión). */
    public static function login(User $user, bool $remember = false): void
    {
        Session::regenerate();
        Session::set('user_id', $user->id);
        Session::set('login_at', time());
        (new UserDAO())->registerLogin($user->id);
        if ($remember) {
            self::issueRememberToken($user->id);
        }
        self::$user = (new UserDAO())->findWithPermissions($user->id);
        self::$resolved = true;
    }

    public static function logout(): void
    {
        $cookie = (string) Cookie::get(self::REMEMBER_COOKIE, '');
        if (str_contains($cookie, ':')) {
            (new TokenDAO())->deleteRememberToken(explode(':', $cookie, 2)[0]);
        }
        Cookie::delete(self::REMEMBER_COOKIE);
        Session::destroy();
        self::$user = null;
        self::$resolved = true;
    }

    /** Cookie selector:validador (solo el hash del validador se guarda en la BD). */
    private static function issueRememberToken(int $userId): void
    {
        $days = (int) config('auth.remember_days', 30);
        $selector = bin2hex(random_bytes(12));
        $validator = bin2hex(random_bytes(32));
        (new TokenDAO())->createRememberToken($userId, $selector, hash('sha256', $validator), $days);
        Cookie::set(self::REMEMBER_COOKIE, $selector . ':' . $validator, $days * 86400);
    }

    private static function loginFromRememberCookie(): ?User
    {
        $cookie = (string) Cookie::get(self::REMEMBER_COOKIE, '');
        if (!preg_match('/^([a-f0-9]{24}):([a-f0-9]{64})$/', $cookie, $m)) {
            return null;
        }
        [, $selector, $validator] = $m;
        $tokens = new TokenDAO();
        $token = $tokens->findRememberToken($selector);

        if (!$token || !hash_equals($token['validator_hash'], hash('sha256', $validator))) {
            Cookie::delete(self::REMEMBER_COOKIE);
            return null;
        }
        $user = (new UserDAO())->findById((int) $token['user_id']);
        if (!$user || !$user->active) {
            $tokens->deleteRememberToken($selector);
            Cookie::delete(self::REMEMBER_COOKIE);
            return null;
        }
        // Rotación del token en cada uso.
        $tokens->deleteRememberToken($selector);
        self::login($user, true);
        return self::$user;
    }
}
