<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Exceptions\BusinessException;
use App\Helpers\Cookie;

/**
 * Gestión integral de cookies: establecer, leer, caducar y eliminar.
 */
final class CookieController extends Controller
{
    /** Cookies que usa el sistema y que no se pueden modificar desde esta pantalla. */
    private function protectedNames(): array
    {
        return [(string) config('session.name'), Auth::REMEMBER_COOKIE];
    }

    /** Descripción de las cookies conocidas del sistema. */
    private const KNOWN = [
        'theme'       => 'Preferencia de tema claro/oscuro (1 año).',
        'per_page'    => 'Registros por página en los listados (1 año).',
        'last_email'  => 'Último correo usado al iniciar sesión (30 días).',
        'remember_me' => 'Token de "Recordarme" (selector:validador).',
    ];

    public function index(): void
    {
        $this->view('cookies/index', ['title' => 'Cookies']);
    }

    public function list(): void
    {
        $sessionName = (string) config('session.name');
        $rows = [];
        foreach (Cookie::all() as $name => $value) {
            $isProtected = in_array($name, $this->protectedNames(), true);
            $rows[] = [
                'name'        => $name,
                // Los valores sensibles se muestran parcialmente.
                'value'       => $isProtected ? mb_substr((string) $value, 0, 6) . '…' : (string) $value,
                'size'        => strlen((string) $value),
                'protected'   => $isProtected,
                'description' => $name === $sessionName ? 'Identificador de la sesión PHP.' : (self::KNOWN[$name] ?? 'Cookie personalizada.'),
            ];
        }
        usort($rows, static fn ($a, $b) => strcmp($a['name'], $b['name']));
        $this->json(['data' => $rows]);
    }

    public function read(string $name): void
    {
        if (!Cookie::has($name)) {
            $this->json(['message' => "La cookie '{$name}' no existe."], 404);
        }
        $value = in_array($name, $this->protectedNames(), true) ? '(oculto por seguridad)' : (string) Cookie::get($name);
        $this->json(['name' => $name, 'value' => $value]);
    }

    public function store(): void
    {
        $data = $this->validate($this->request->all(), [
            'name'     => ['required', 'max:64', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'value'    => 'required|max:2000',
            'duration' => 'required|integer|gte:0',
            'unit'     => 'required|in:seconds,minutes,hours,days',
        ], ['name' => 'nombre', 'value' => 'valor', 'duration' => 'duración', 'unit' => 'unidad']);

        $this->guard($data['name']);
        $seconds = (int) $data['duration'] * match ($data['unit']) {
            'minutes' => 60,
            'hours'   => 3600,
            'days'    => 86400,
            default   => 1,
        };
        Cookie::set($data['name'], $data['value'], $seconds, !$this->request->bool('js_visible'));

        $this->json([
            'message' => $seconds > 0
                ? "Cookie '{$data['name']}' establecida; expira el " . date('d/m/Y H:i:s', time() + $seconds) . '.'
                : "Cookie de sesión '{$data['name']}' establecida (se borra al cerrar el navegador).",
        ], 201);
    }

    public function expire(string $name): void
    {
        $this->guard($name);
        $seconds = max(1, $this->request->int('seconds', 60));
        // Las cookies de esta pantalla son visibles para JavaScript salvo que se pida HttpOnly.
        if (!Cookie::expire($name, $seconds, $this->request->bool('http_only'))) {
            throw new BusinessException("La cookie '{$name}' no existe.");
        }
        $this->json(['message' => "La cookie '{$name}' caducará en {$seconds} segundo(s) (" . date('H:i:s', time() + $seconds) . ').']);
    }

    public function destroy(string $name): void
    {
        $this->guard($name);
        if (!Cookie::has($name)) {
            throw new BusinessException("La cookie '{$name}' no existe.");
        }
        Cookie::delete($name);
        $this->json(['message' => "Cookie '{$name}' eliminada."]);
    }

    private function guard(string $name): void
    {
        if (in_array($name, $this->protectedNames(), true)) {
            throw new BusinessException('Esta cookie la administra el sistema (sesión / recordarme) y no se puede modificar aquí.');
        }
        if (!preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $name)) {
            throw new BusinessException('Nombre de cookie inválido.');
        }
    }
}
