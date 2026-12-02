<?php

declare(strict_types=1);

/**
 * Configuración central. Todos los valores sensibles provienen de variables de entorno (.env).
 */
return [
    'app' => [
        'name'     => env('APP_NAME', 'Inventario'),
        'env'      => env('APP_ENV', 'production'),
        'debug'    => (bool) env('APP_DEBUG', false),
        'url'      => rtrim((string) env('APP_URL', ''), '/'),
        'timezone' => env('APP_TIMEZONE', 'America/Mexico_City'),
        'per_page' => (int) env('APP_PER_PAGE', 10),
    ],

    'db' => [
        'host'     => env('DB_HOST', '127.0.0.1'),
        'port'     => (int) env('DB_PORT', 3306),
        'database' => env('DB_DATABASE', 'inventario_db'),
        'username' => env('DB_USERNAME', 'root'),
        'password' => env('DB_PASSWORD', ''),
        'charset'  => 'utf8mb4',
    ],

    'session' => [
        'name'     => env('SESSION_NAME', 'inventario_session'),
        'lifetime' => (int) env('SESSION_LIFETIME', 120), // minutos de inactividad
    ],

    'auth' => [
        'remember_days'       => (int) env('REMEMBER_DAYS', 30),
        'reset_token_minutes' => (int) env('RESET_TOKEN_MINUTES', 60),
        'max_attempts'        => (int) env('LOGIN_MAX_ATTEMPTS', 5),
        'lockout_minutes'     => (int) env('LOGIN_LOCKOUT_MINUTES', 10),
    ],

    'mail' => [
        'driver'       => env('MAIL_DRIVER', 'log'), // smtp | log
        'host'         => env('MAIL_HOST', 'smtp.gmail.com'),
        'port'         => (int) env('MAIL_PORT', 587),
        'username'     => env('MAIL_USERNAME', ''),
        'password'     => env('MAIL_PASSWORD', ''),
        'encryption'   => env('MAIL_ENCRYPTION', 'tls'), // tls | ssl | none
        'from_address' => env('MAIL_FROM_ADDRESS', 'no-reply@inventario.local'),
        'from_name'    => env('MAIL_FROM_NAME', 'Sistema de Inventario'),
    ],

    'ftp' => [
        'host'     => env('FTP_HOST', ''),
        'port'     => (int) env('FTP_PORT', 21),
        'username' => env('FTP_USERNAME', ''),
        'password' => env('FTP_PASSWORD', ''),
        'ssl'      => (bool) env('FTP_SSL', false),
        'passive'  => (bool) env('FTP_PASSIVE', true),
        'root'     => '/' . trim((string) env('FTP_ROOT', '/'), '/'),
        'timeout'  => (int) env('FTP_TIMEOUT', 20),
        'max_upload_mb' => (int) env('FTP_MAX_UPLOAD_MB', 10),
    ],
];
