<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Respuestas HTTP comunes: HTML, JSON, redirecciones y descargas.
 */
final class Response
{
    public static function json(mixed $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
        exit;
    }

    public static function redirect(string $to, int $status = 302): never
    {
        $location = preg_match('#^https?://#', $to) ? $to : url($to);
        header('Location: ' . $location, true, $status);
        exit;
    }

    public static function back(string $fallback = '/'): never
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? '';
        $host = $_SERVER['HTTP_HOST'] ?? '';
        // Solo se regresa a páginas del mismo sitio.
        if ($ref !== '' && parse_url($ref, PHP_URL_HOST) === parse_url('http://' . $host, PHP_URL_HOST)) {
            header('Location: ' . $ref, true, 302);
            exit;
        }
        self::redirect($fallback);
    }

    /** Envía un contenido como archivo descargable. */
    public static function download(string $content, string $filename, string $mime): never
    {
        self::downloadHeaders($filename, $mime, strlen($content));
        echo $content;
        exit;
    }

    /** Envía un archivo del disco y opcionalmente lo elimina al terminar. */
    public static function file(string $path, string $filename, string $mime = 'application/octet-stream', bool $deleteAfter = false): never
    {
        self::downloadHeaders($filename, $mime, (int) filesize($path));
        readfile($path);
        if ($deleteAfter) {
            @unlink($path);
        }
        exit;
    }

    private static function downloadHeaders(string $filename, string $mime, int $length): void
    {
        // filename="" solo admite ASCII; el nombre real (con acentos) va en filename* (RFC 6266).
        $safe = preg_replace('/[^A-Za-z0-9._\- ()]+/', '_', $filename) ?: 'archivo';
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . $safe . '"; filename*=UTF-8\'\'' . rawurlencode($filename));
        header('Content-Length: ' . $length);
        header('Cache-Control: private, no-store, must-revalidate');
        header('X-Content-Type-Options: nosniff');
    }
}
