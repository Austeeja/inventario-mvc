<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Representa la petición HTTP actual (método, ruta, parámetros, cuerpo JSON y archivos).
 */
final class Request
{
    private array $json = [];
    public array $params = [];

    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly array $query,
        private readonly array $post,
        private readonly array $files,
        private readonly array $server,
        string $rawBody = ''
    ) {
        if ($rawBody !== '' && str_contains($this->header('Content-Type', ''), 'application/json')) {
            $decoded = json_decode($rawBody, true);
            $this->json = is_array($decoded) ? $decoded : [];
        }
    }

    public static function capture(): self
    {
        $uriPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
        $base = \App\Helpers\Url::basePath();
        if ($base !== '' && str_starts_with($uriPath, $base)) {
            $uriPath = substr($uriPath, strlen($base));
        }
        $path = '/' . trim($uriPath, '/');
        if (str_starts_with($path, '/index.php')) {
            $path = '/' . ltrim(substr($path, 10), '/');
        }

        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        // Los formularios HTML solo envían GET/POST: se permite _method para PUT/DELETE.
        if ($method === 'POST' && isset($_POST['_method'])) {
            $override = strtoupper((string) $_POST['_method']);
            if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
                $method = $override;
            }
        }

        $raw = in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            ? (string) file_get_contents('php://input')
            : '';

        return new self($method, $path, $_GET, $_POST, $_FILES, $_SERVER, $raw);
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function isMethod(string $method): bool
    {
        return $this->method === strtoupper($method);
    }

    /** Valor de query string, formulario o JSON (en ese orden de prioridad inversa). */
    public function input(string $key, mixed $default = null): mixed
    {
        return $this->json[$key] ?? $this->post[$key] ?? $this->query[$key] ?? $default;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function all(): array
    {
        return array_merge($this->query, $this->post, $this->json);
    }

    /** Solo los campos indicados, con trim aplicado a los textos. */
    public function only(array $keys): array
    {
        $data = [];
        foreach ($keys as $key) {
            $value = $this->input($key);
            $data[$key] = is_string($value) ? trim($value) : $value;
        }
        return $data;
    }

    public function string(string $key, string $default = ''): string
    {
        $value = $this->input($key, $default);
        return is_scalar($value) ? trim((string) $value) : $default;
    }

    public function int(string $key, int $default = 0): int
    {
        $value = $this->input($key);
        return is_numeric($value) ? (int) $value : $default;
    }

    public function bool(string $key): bool
    {
        return filter_var($this->input($key, false), FILTER_VALIDATE_BOOLEAN);
    }

    public function file(string $key): ?array
    {
        return $this->files[$key] ?? null;
    }

    /** Normaliza <input type="file" multiple> a una lista de archivos. */
    public function files(string $key): array
    {
        $f = $this->files[$key] ?? null;
        if (!$f) {
            return [];
        }
        if (!is_array($f['name'])) {
            return [$f];
        }
        $list = [];
        foreach ($f['name'] as $i => $name) {
            $list[] = [
                'name'     => $name,
                'type'     => $f['type'][$i],
                'tmp_name' => $f['tmp_name'][$i],
                'error'    => $f['error'][$i],
                'size'     => $f['size'][$i],
            ];
        }
        return $list;
    }

    public function header(string $name, mixed $default = null): mixed
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        if (isset($this->server[$key])) {
            return $this->server[$key];
        }
        $plain = strtoupper(str_replace('-', '_', $name));
        return $this->server[$plain] ?? $default;
    }

    public function wantsJson(): bool
    {
        return str_starts_with($this->path, '/api/')
            || str_contains((string) $this->header('Accept', ''), 'application/json')
            || $this->header('X-Requested-With') === 'XMLHttpRequest';
    }

    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public function param(string $key, mixed $default = null): mixed
    {
        return $this->params[$key] ?? $default;
    }
}
