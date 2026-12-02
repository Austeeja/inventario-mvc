<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Exceptions\HttpException;

/**
 * Enrutador: asocia método + URL a un controlador, con parámetros ({id}),
 * grupos con prefijo y middleware (auth, guest, can:permiso).
 */
final class Router
{
    /** @var array<int, array{method:string, path:string, regex:string, handler:mixed, middleware:array}> */
    private array $routes = [];
    private array $groupStack = [];

    public function get(string $path, mixed $handler, array $middleware = []): self
    {
        return $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, mixed $handler, array $middleware = []): self
    {
        return $this->add('POST', $path, $handler, $middleware);
    }

    public function put(string $path, mixed $handler, array $middleware = []): self
    {
        return $this->add('PUT', $path, $handler, $middleware);
    }

    public function delete(string $path, mixed $handler, array $middleware = []): self
    {
        return $this->add('DELETE', $path, $handler, $middleware);
    }

    public function group(array $attributes, callable $callback): void
    {
        $this->groupStack[] = $attributes;
        $callback($this);
        array_pop($this->groupStack);
    }

    public function add(string $method, string $path, mixed $handler, array $middleware = []): self
    {
        $prefix = '';
        $groupMiddleware = [];
        foreach ($this->groupStack as $group) {
            $prefix .= '/' . trim($group['prefix'] ?? '', '/');
            $groupMiddleware = array_merge($groupMiddleware, $group['middleware'] ?? []);
        }
        $full = '/' . trim(preg_replace('#/+#', '/', $prefix . '/' . trim($path, '/')), '/');

        $this->routes[] = [
            'method'     => strtoupper($method),
            'path'       => $full,
            'regex'      => self::compile($full),
            'handler'    => $handler,
            'middleware' => array_merge($groupMiddleware, $middleware),
        ];
        return $this;
    }

    /** Convierte /productos/{id:\d+} en una expresión regular con grupos nombrados. */
    public static function compile(string $path): string
    {
        $regex = preg_replace_callback(
            '#\{(\w+)(?::([^}]+))?\}#',
            static fn (array $m) => '(?P<' . $m[1] . '>' . ($m[2] ?? '[^/]+') . ')',
            $path
        );
        return '#^' . $regex . '$#u';
    }

    /**
     * @return array{route: array, params: array<string,string>}
     * @throws HttpException 404 si no existe la ruta, 405 si existe con otro método.
     */
    public function match(string $method, string $path): array
    {
        $allowed = [];
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $m)) {
                continue;
            }
            $routeMethod = $route['method'];
            if ($routeMethod === $method || ($method === 'HEAD' && $routeMethod === 'GET')) {
                $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
                return ['route' => $route, 'params' => $params];
            }
            $allowed[] = $routeMethod;
        }
        if ($allowed) {
            throw new HttpException(405, 'Método no permitido.');
        }
        throw new HttpException(404, 'La página solicitada no existe.');
    }

    public function dispatch(Request $request): void
    {
        ['route' => $route, 'params' => $params] = $this->match($request->method(), $request->path());
        $request->params = $params;

        foreach ($route['middleware'] as $middleware) {
            Middleware::run($middleware, $request);
        }

        $handler = $route['handler'];
        if (is_array($handler) && is_string($handler[0])) {
            [$class, $action] = $handler;
            $controller = new $class($request);
            $controller->{$action}(...array_values($params));
            return;
        }
        $handler($request, ...array_values($params));
    }

    public function routes(): array
    {
        return $this->routes;
    }
}
