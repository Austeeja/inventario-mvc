<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Exceptions\HttpException;

/**
 * Filtros que se ejecutan antes del controlador:
 *  - auth           : requiere sesión iniciada
 *  - guest          : solo para visitantes (login, recuperar contraseña)
 *  - can:permiso    : requiere el permiso indicado (control de acceso por rol)
 */
final class Middleware
{
    public static function run(string $spec, Request $request): void
    {
        [$name, $argument] = array_pad(explode(':', $spec, 2), 2, null);

        match ($name) {
            'auth'  => self::auth($request),
            'guest' => self::guest(),
            'can'   => self::can((string) $argument),
            default => throw new \InvalidArgumentException("Middleware desconocido: {$name}"),
        };
    }

    private static function auth(Request $request): void
    {
        if (Auth::check()) {
            return;
        }
        if ($request->wantsJson()) {
            Response::json(['message' => 'Tu sesión expiró. Vuelve a iniciar sesión.'], 401);
        }
        if ($request->isMethod('GET')) {
            Session::set('_intended', $request->path());
        }
        Response::redirect('/login');
    }

    private static function guest(): void
    {
        if (Auth::check()) {
            Response::redirect('/');
        }
    }

    private static function can(string $permission): void
    {
        if (!Auth::can($permission)) {
            throw new HttpException(403, 'No tienes permiso para realizar esta acción.');
        }
    }
}
