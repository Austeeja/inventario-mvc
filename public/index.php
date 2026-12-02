<?php

declare(strict_types=1);

/**
 * Front Controller: todas las peticiones entran por aquí.
 */

// Con el servidor embebido de PHP (php -S), los archivos estáticos se sirven directamente.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file) && !str_ends_with($file, '.php')) {
        return false;
    }
}

$basePath = dirname(__DIR__);

if (!is_file($basePath . '/vendor/autoload.php')) {
    http_response_code(500);
    exit('Faltan las dependencias. Ejecuta: composer install');
}

require $basePath . '/vendor/autoload.php';

(new App\Core\App($basePath))->run();
