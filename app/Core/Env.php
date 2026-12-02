<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Cargador mínimo de variables de entorno desde un archivo .env
 * (las credenciales nunca se escriben en el código ni se suben a GitHub).
 */
final class Env
{
    private static array $vars = [];

    public static function load(string $file): void
    {
        if (!is_file($file)) {
            return;
        }
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            [$key, $value] = self::parseLine($line) ?? [null, null];
            if ($key === null) {
                continue;
            }
            // Las variables reales del servidor tienen prioridad sobre el archivo.
            $server = getenv($key);
            self::$vars[$key] = $server !== false ? $server : $value;
        }
    }

    /** @return array{0:string,1:string}|null */
    public static function parseLine(string $line): ?array
    {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            return null;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);

        if ($value !== '' && ($value[0] === '"' || $value[0] === "'")) {
            $quote = $value[0];
            $end = strrpos($value, $quote);
            $value = $end > 0 ? substr($value, 1, $end - 1) : substr($value, 1);
            if ($quote === '"') {
                $value = str_replace(['\\n', '\\"'], ["\n", '"'], $value);
            }
        } else {
            // Comentario al final de la línea: VALOR # comentario
            $hash = strpos($value, ' #');
            if ($hash !== false) {
                $value = rtrim(substr($value, 0, $hash));
            }
        }
        return [$key, $value];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::$vars[$key] ?? getenv($key);
        if ($value === false || $value === null) {
            return $default;
        }
        return match (strtolower((string) $value)) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'null', '(null)' => null,
            'empty', '(empty)' => '',
            default => $value,
        };
    }

    public static function set(string $key, string $value): void
    {
        self::$vars[$key] = $value;
    }
}
