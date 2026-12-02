<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Exceptions\BusinessException;
use App\Core\Exceptions\HttpException;
use App\Core\Exceptions\ValidationException;
use App\Helpers\Csrf;
use Throwable;

/**
 * Núcleo de la aplicación (Front Controller): arranque, CSRF, despacho de rutas y manejo de errores.
 */
final class App
{
    private Router $router;

    public function __construct(private readonly string $basePath)
    {
        Env::load($basePath . '/.env');
        date_default_timezone_set((string) config('app.timezone', 'America/Mexico_City'));
        error_reporting(E_ALL);
        ini_set('display_errors', config('app.debug') ? '1' : '0');

        $this->router = new Router();
        $router = $this->router;
        require $basePath . '/routes/web.php';
    }

    public function run(): void
    {
        $request = Request::capture();
        try {
            Session::start();
            $this->securityHeaders();
            $this->verifyCsrf($request);
            $this->router->dispatch($request);
        } catch (Throwable $e) {
            $this->handle($e, $request);
        }
    }

    private function securityHeaders(): void
    {
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }

    private function verifyCsrf(Request $request): void
    {
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }
        $token = $request->header('X-CSRF-Token') ?? $request->input('_token');
        if (!Csrf::verify(is_string($token) ? $token : null)) {
            throw new HttpException(419, 'La página expiró por seguridad. Recarga e intenta de nuevo.');
        }
    }

    private function handle(Throwable $e, Request $request): void
    {
        if ($e instanceof ValidationException) {
            if ($request->wantsJson()) {
                Response::json(['message' => $e->getMessage(), 'errors' => $e->errors()], 422);
            }
            Session::set('_old_input', array_diff_key($request->all(), array_flip(['password', 'password_confirmation', 'current_password', '_token'])));
            Session::set('_errors', $e->errors());
            Session::flash('danger', $e->getMessage());
            Response::back();
        }

        if ($e instanceof BusinessException) {
            if ($request->wantsJson()) {
                Response::json(['message' => $e->getMessage()], 409);
            }
            Session::flash('danger', $e->getMessage());
            Response::back();
        }

        $status = $e instanceof HttpException ? $e->status() : 500;
        $message = $e instanceof HttpException ? $e->getMessage() : 'Ocurrió un error inesperado.';

        if ($status === 500) {
            $this->log($e);
            if (config('app.debug')) {
                $message = $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')';
            }
        }

        http_response_code($status);
        if ($request->wantsJson()) {
            Response::json(['message' => $message], $status);
        }

        $view = in_array($status, [403, 404, 419], true) ? "errors/{$status}" : 'errors/500';
        try {
            echo View::render($view, ['message' => $message, 'status' => $status], Session::has('user_id') && $status !== 500 ? 'layouts/main' : 'layouts/auth');
        } catch (Throwable) {
            echo '<h1>Error ' . $status . '</h1><p>' . e($message) . '</p>';
        }
    }

    private function log(Throwable $e): void
    {
        $dir = $this->basePath . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $line = sprintf(
            "[%s] %s: %s in %s:%d\n%s\n\n",
            date('Y-m-d H:i:s'),
            $e::class,
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $e->getTraceAsString()
        );
        @file_put_contents($dir . '/app.log', $line, FILE_APPEND);
    }
}
