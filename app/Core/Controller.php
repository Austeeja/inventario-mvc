<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Exceptions\HttpException;
use App\Core\Exceptions\ValidationException;
use App\Helpers\Validator;

/**
 * Controlador base: utilidades para responder vistas/JSON, validar y autorizar.
 */
abstract class Controller
{
    public function __construct(protected Request $request)
    {
    }

    protected function view(string $view, array $data = [], ?string $layout = 'layouts/main'): void
    {
        echo View::render($view, $data, $layout);
    }

    protected function json(mixed $data, int $status = 200): never
    {
        Response::json($data, $status);
    }

    protected function redirect(string $to): never
    {
        Response::redirect($to);
    }

    protected function authorize(string $permission): void
    {
        if (!Auth::can($permission)) {
            throw new HttpException(403, 'No tienes permiso para realizar esta acción.');
        }
    }

    /**
     * Valida datos y lanza ValidationException si hay errores.
     * @return array los datos validados (solo las llaves con reglas)
     */
    protected function validate(array $data, array $rules, array $labels = []): array
    {
        $validator = new Validator($data, $rules, $labels);
        if ($validator->fails()) {
            throw new ValidationException($validator->errors());
        }
        return $validator->validated();
    }

    /** Parámetros estándar de listados: búsqueda, página y registros por página (cookie de preferencia). */
    protected function listParams(): array
    {
        $perPage = $this->request->int('per_page', (int) \App\Helpers\Cookie::get('per_page', config('app.per_page', 10)));
        return [
            'q'        => $this->request->string('q'),
            'page'     => max(1, $this->request->int('page', 1)),
            'per_page' => in_array($perPage, [5, 10, 25, 50, 100], true) ? $perPage : 10,
        ];
    }
}
