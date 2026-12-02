<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Core\Session;

/**
 * Protección CSRF: un token por sesión enviado en formularios (_token)
 * o en la cabecera X-CSRF-Token de las peticiones Fetch.
 */
final class Csrf
{
    public static function token(): string
    {
        $token = Session::get('_csrf_token');
        if (!$token) {
            $token = bin2hex(random_bytes(32));
            Session::set('_csrf_token', $token);
        }
        return $token;
    }

    public static function verify(?string $token): bool
    {
        $expected = Session::get('_csrf_token');
        return is_string($token) && is_string($expected) && hash_equals($expected, $token);
    }
}
