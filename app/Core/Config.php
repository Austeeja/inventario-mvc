<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Acceso a la configuración de la aplicación con notación de puntos: config('db.host').
 */
final class Config
{
    private static ?array $items = null;

    public static function load(array $items): void
    {
        self::$items = $items;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (self::$items === null) {
            self::$items = require base_path('app/Config/config.php');
        }
        $value = self::$items;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }
}
