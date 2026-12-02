<?php

declare(strict_types=1);

/**
 * Funciones auxiliares globales (Helpers) disponibles en controladores y vistas.
 */

use App\Core\Auth;
use App\Core\Config;
use App\Core\Env;
use App\Core\Session;
use App\Helpers\Csrf;
use App\Helpers\Url;

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        return Env::get($key, $default);
    }
}

function config(string $key, mixed $default = null): mixed
{
    return Config::get($key, $default);
}

function base_path(string $path = ''): string
{
    return dirname(__DIR__, 2) . ($path !== '' ? DIRECTORY_SEPARATOR . ltrim($path, '/\\') : '');
}

function storage_path(string $path = ''): string
{
    return base_path('storage' . ($path !== '' ? '/' . ltrim($path, '/\\') : ''));
}

/** Escapa texto para imprimirlo de forma segura en HTML. */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return Url::to($path);
}

function asset(string $path): string
{
    return Url::asset($path);
}

function csrf_token(): string
{
    return Csrf::token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

/** Valor capturado previamente en un formulario (tras un error de validación). */
function old(string $key, mixed $default = ''): string
{
    $old = Session::get('_old_input', []);
    return (string) ($old[$key] ?? $default);
}

function auth_user(): ?App\Models\User
{
    return Auth::user();
}

function can(string $permission): bool
{
    return Auth::can($permission);
}

function flash(string $type, string $message): void
{
    Session::flash($type, $message);
}

function format_qty(mixed $value): string
{
    $n = (float) $value;
    return floor($n) == $n ? number_format($n, 0, '.', ',') : number_format($n, 2, '.', ',');
}

function format_money(mixed $value): string
{
    return '$' . number_format((float) $value, 2, '.', ',');
}

function format_date(?string $value, bool $withTime = true): string
{
    if (!$value) {
        return '';
    }
    $ts = strtotime($value);
    return $ts ? date($withTime ? 'd/m/Y H:i' : 'd/m/Y', $ts) : $value;
}

function format_bytes(int|float $bytes): string
{
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $i = 0;
    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }
    return round($bytes, $i === 0 ? 0 : 1) . ' ' . $units[$i];
}
