<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Gestión integral de cookies: establecer, leer, caducar (cambiar vencimiento) y eliminar.
 */
final class Cookie
{
    /** Cookies escritas en esta misma petición (setcookie no actualiza $_COOKIE). */
    private static array $pending = [];

    /**
     * Establece una cookie.
     * @param int $seconds duración en segundos; 0 = cookie de sesión (se borra al cerrar el navegador)
     */
    public static function set(string $name, string $value, int $seconds = 0, bool $httpOnly = true): bool
    {
        self::assertName($name);
        $expires = $seconds > 0 ? time() + $seconds : 0;
        $ok = self::write($name, $value, $expires, $httpOnly);
        if ($ok) {
            $_COOKIE[$name] = $value;
            self::$pending[$name] = ['value' => $value, 'expires' => $expires];
        }
        return $ok;
    }

    /** Lee una cookie (o el valor por defecto si no existe). */
    public static function get(string $name, mixed $default = null): mixed
    {
        return $_COOKIE[$name] ?? $default;
    }

    public static function has(string $name): bool
    {
        return isset($_COOKIE[$name]);
    }

    /** Todas las cookies que envió el navegador. */
    public static function all(): array
    {
        return $_COOKIE;
    }

    /**
     * Caduca una cookie: conserva su valor y le asigna un nuevo vencimiento
     * (p. ej. 60 segundos). Al llegar a esa hora, el navegador la descarta.
     */
    public static function expire(string $name, int $seconds, bool $httpOnly = true): bool
    {
        if (!self::has($name)) {
            return false;
        }
        return self::set($name, (string) self::get($name), max(1, $seconds), $httpOnly);
    }

    /** Elimina la cookie enviando una fecha de expiración en el pasado. */
    public static function delete(string $name): bool
    {
        self::assertName($name);
        unset($_COOKIE[$name], self::$pending[$name]);
        // Se borra con y sin HttpOnly: el atributo no forma parte de la identidad de la cookie.
        return self::write($name, '', time() - 3600, true);
    }

    /** Vencimiento conocido de una cookie escrita en esta petición (los navegadores no lo envían). */
    public static function pendingExpiry(string $name): ?int
    {
        return self::$pending[$name]['expires'] ?? null;
    }

    private static function write(string $name, string $value, int $expires, bool $httpOnly): bool
    {
        if (headers_sent()) {
            return false;
        }
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        return setcookie($name, $value, [
            'expires'  => $expires,
            'path'     => Url::basePath() === '' ? '/' : Url::basePath(),
            'secure'   => $https,
            'httponly' => $httpOnly,
            'samesite' => 'Lax',
        ]);
    }

    private static function assertName(string $name): void
    {
        if (!preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $name)) {
            throw new \InvalidArgumentException('Nombre de cookie inválido. Usa letras, números, guion o guion bajo.');
        }
    }
}
