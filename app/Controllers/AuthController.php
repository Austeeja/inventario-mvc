<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Exceptions\BusinessException;
use App\Core\Session;
use App\Helpers\Cookie;
use App\Services\AuthService;

final class AuthController extends Controller
{
    /** Cookie que recuerda el último correo usado para iniciar sesión. */
    private const LAST_EMAIL_COOKIE = 'last_email';

    public function showLogin(): void
    {
        $this->view('auth/login', [
            'title'     => 'Iniciar sesión',
            'lastEmail' => (string) Cookie::get(self::LAST_EMAIL_COOKIE, ''),
        ], 'layouts/auth');
    }

    public function login(): void
    {
        $data = $this->validate($this->request->all(), [
            'email'    => 'required|email|max:150',
            'password' => 'required|max:255',
        ], ['email' => 'correo', 'password' => 'contraseña']);

        try {
            $user = (new AuthService())->attempt($data['email'], $data['password'], $this->request->bool('remember'));
        } catch (BusinessException $e) {
            Session::set('_old_input', ['email' => $data['email']]);
            flash('danger', $e->getMessage());
            $this->redirect('/login');
        }

        // Cookie "recordar mi correo" (30 días) o se elimina si el usuario no la quiere.
        $this->request->bool('remember_email')
            ? Cookie::set(self::LAST_EMAIL_COOKIE, $user->email, 30 * 86400)
            : Cookie::delete(self::LAST_EMAIL_COOKIE);

        flash('success', "¡Bienvenido, {$user->name}!");
        $this->redirect((string) Session::pull('_intended', '/'));
    }

    public function logout(): void
    {
        Auth::logout();
        \App\Core\Session::start();
        flash('info', 'Cerraste sesión correctamente.');
        $this->redirect('/login');
    }

    public function showForgot(): void
    {
        $this->view('auth/forgot', ['title' => 'Recuperar contraseña'], 'layouts/auth');
    }

    public function sendReset(): void
    {
        $data = $this->validate($this->request->all(), ['email' => 'required|email|max:150'], ['email' => 'correo']);

        // Límite simple: un envío cada 60 segundos por sesión.
        $last = (int) Session::get('_reset_sent_at', 0);
        if (time() - $last < 60) {
            flash('warning', 'Espera un minuto antes de solicitar otro enlace.');
            $this->redirect('/recuperar');
        }
        try {
            (new AuthService())->sendResetLink($data['email']);
        } catch (\RuntimeException $e) {
            flash('danger', 'No fue posible enviar el correo. Intenta más tarde o contacta al administrador.');
            $this->redirect('/recuperar');
        }
        Session::set('_reset_sent_at', time());
        flash('success', 'Si el correo está registrado, recibirás un enlace para restablecer tu contraseña. Revisa también tu carpeta de spam.');
        $this->redirect('/login');
    }

    public function showReset(string $token): void
    {
        if (!(new AuthService())->isValidResetToken($token)) {
            flash('danger', 'El enlace de recuperación no es válido o ya expiró. Solicita uno nuevo.');
            $this->redirect('/recuperar');
        }
        $this->view('auth/reset', ['title' => 'Nueva contraseña', 'token' => $token], 'layouts/auth');
    }

    public function reset(): void
    {
        $data = $this->validate($this->request->all(), [
            'token'    => 'required',
            'password' => 'required|password|confirmed|max:72',
        ], ['password' => 'contraseña']);

        try {
            (new AuthService())->resetPassword($data['token'], $data['password']);
        } catch (BusinessException $e) {
            flash('danger', $e->getMessage());
            $this->redirect('/recuperar');
        }
        flash('success', 'Tu contraseña se actualizó. Ya puedes iniciar sesión.');
        $this->redirect('/login');
    }
}
