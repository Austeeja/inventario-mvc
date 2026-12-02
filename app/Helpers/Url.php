<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Construcción de URLs relativas a la carpeta donde está instalada la aplicación
 * (funciona en la raíz de un dominio, en un subdirectorio de htdocs o con `php -S`).
 */
final class Url
{
    private static ?string $base = null;

    public static function basePath(): string
    {
        if (self::$base !== null) {
            return self::$base;
        }
        if (PHP_SAPI === 'cli' && !isset($_SERVER['REQUEST_URI'])) {
            return self::$base = (string) parse_url((string) config('app.url'), PHP_URL_PATH);
        }
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $scriptDir = rtrim($scriptDir, '/');
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

        if ($scriptDir !== '' && str_starts_with($uri, $scriptDir)) {
            self::$base = $scriptDir;
        } elseif (str_ends_with($scriptDir, '/public') && str_starts_with($uri, substr($scriptDir, 0, -7))) {
            // Petición reescrita desde la raíz del proyecto hacia /public (ver .htaccess raíz).
            self::$base = substr($scriptDir, 0, -7);
        } else {
            self::$base = '';
        }
        return self::$base;
    }

    public static function to(string $path = ''): string
    {
        return self::basePath() . '/' . ltrim($path, '/');
    }

    public static function asset(string $path): string
    {
        $file = base_path('public/assets/' . ltrim($path, '/'));
        $version = is_file($file) ? '?v=' . filemtime($file) : '';
        return self::to('assets/' . ltrim($path, '/')) . $version;
    }

    /** URL absoluta (para enlaces enviados por correo). */
    public static function absolute(string $path = ''): string
    {
        $configured = (string) config('app.url');
        if ($configured !== '') {
            return rtrim($configured, '/') . '/' . ltrim($path, '/');
        }
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return ($https ? 'https' : 'http') . '://' . $host . self::to($path);
    }

    /** Compara la ruta actual para marcar el menú activo. */
    public static function is(string $prefix): bool
    {
        $current = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $target = self::to($prefix);
        return $prefix === '/' ? rtrim($current, '/') === rtrim($target, '/') : str_starts_with($current, rtrim($target, '/'));
    }
}
