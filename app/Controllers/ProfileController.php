<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Helpers\Cookie;
use App\Services\AuthService;

final class ProfileController extends Controller
{
    public function index(): void
    {
        $this->view('profile/index', [
            'title'   => 'Mi perfil',
            'user'    => Auth::user(),
            'theme'   => Cookie::get('theme', 'light'),
            'perPage' => (int) Cookie::get('per_page', config('app.per_page', 10)),
        ]);
    }

    public function changePassword(): void
    {
        $data = $this->validate($this->request->all(), [
            'current_password' => 'required',
            'password'         => 'required|password|confirmed|max:72',
        ], ['current_password' => 'contraseña actual', 'password' => 'nueva contraseña']);

        (new AuthService())->changePassword(Auth::user(), $data['current_password'], $data['password']);
        flash('success', 'Contraseña actualizada. Te enviamos un aviso por correo.');
        $this->redirect('/perfil');
    }

    /** Preferencias del usuario guardadas en cookies (1 año). */
    public function preferences(): void
    {
        $data = $this->validate($this->request->all(), [
            'theme'    => 'required|in:light,dark',
            'per_page' => 'required|in:5,10,25,50,100',
        ], ['theme' => 'tema', 'per_page' => 'registros por página']);

        Cookie::set('theme', $data['theme'], 365 * 86400, false);
        Cookie::set('per_page', (string) $data['per_page'], 365 * 86400, false);
        flash('success', 'Preferencias guardadas en cookies.');
        $this->redirect('/perfil');
    }

    public function toggleTheme(): void
    {
        $theme = Cookie::get('theme', 'light') === 'dark' ? 'light' : 'dark';
        Cookie::set('theme', $theme, 365 * 86400, false);
        $this->json(['theme' => $theme]);
    }
}
