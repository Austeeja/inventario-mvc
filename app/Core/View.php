<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Motor de vistas en PHP plano: renderiza una plantilla dentro de un layout.
 */
final class View
{
    /** Scripts JS que una vista solicita cargar al final del layout. */
    private static array $scripts = [];

    public static function script(string $path): void
    {
        self::$scripts[$path] = $path;
    }

    public static function scripts(): array
    {
        return array_values(self::$scripts);
    }

    public static function render(string $view, array $data = [], ?string $layout = 'layouts/main'): string
    {
        $content = self::renderFile($view, $data);
        if ($layout === null) {
            return $content;
        }
        return self::renderFile($layout, array_merge($data, ['content' => $content]));
    }

    /** Incluye una vista parcial (fragmento reutilizable). */
    public static function partial(string $view, array $data = []): string
    {
        return self::renderFile($view, $data);
    }

    private static function renderFile(string $__view, array $__data): string
    {
        $__file = base_path('app/Views/' . $__view . '.php');
        if (!is_file($__file)) {
            throw new RuntimeException("Vista no encontrada: {$__view}");
        }
        extract($__data, EXTR_SKIP);
        ob_start();
        try {
            include $__file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }
}
