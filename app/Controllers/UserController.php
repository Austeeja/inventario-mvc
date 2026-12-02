<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Exceptions\BusinessException;
use App\Core\Exceptions\HttpException;
use App\DAO\RoleDAO;
use App\DAO\TokenDAO;
use App\DAO\UserDAO;
use App\Services\AuthService;

final class UserController extends Controller
{
    private const LABELS = [
        'name' => 'nombre', 'email' => 'correo', 'role_id' => 'rol',
        'password' => 'contraseña', 'active' => 'activo',
    ];

    public function index(): void
    {
        $this->view('users/index', [
            'title' => 'Usuarios',
            'roles' => (new RoleDAO())->all(),
        ]);
    }

    public function list(): void
    {
        $p = $this->listParams();
        $this->json((new UserDAO())->search($p['q'], $this->request->int('role_id'), $p['page'], $p['per_page']));
    }

    public function show(string $id): void
    {
        $this->json($this->find((int) $id));
    }

    public function store(): void
    {
        $data = $this->validate($this->request->all(), [
            'name'     => 'required|min:3|max:120',
            'email'    => 'required|email|max:150|unique:users,email',
            'role_id'  => 'required|integer|exists:roles,id',
            'password' => 'required|password|confirmed|max:72',
            'active'   => 'nullable|boolean',
        ], self::LABELS);

        $id = (new UserDAO())->insert([
            'name'          => $data['name'],
            'email'         => mb_strtolower($data['email']),
            'role_id'       => (int) $data['role_id'],
            'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
            'active'        => $this->request->bool('active') ? 1 : 0,
        ]);
        $this->json(['message' => 'Usuario creado correctamente.', 'data' => (new UserDAO())->findById($id)], 201);
    }

    public function update(string $id): void
    {
        $user = $this->find((int) $id);
        $rules = [
            'name'    => 'required|min:3|max:120',
            'email'   => "required|email|max:150|unique:users,email,{$user->id}",
            'role_id' => 'required|integer|exists:roles,id',
        ];
        if ($this->request->string('password') !== '') {
            $rules['password'] = 'password|confirmed|max:72';
        }
        $data = $this->validate($this->request->all(), $rules, self::LABELS);
        $active = $this->request->bool('active');

        if ($user->id === Auth::id() && (!$active || (int) $data['role_id'] !== $user->roleId)) {
            throw new BusinessException('No puedes desactivar tu propia cuenta ni cambiar tu propio rol.');
        }

        $dao = new UserDAO();
        $dao->update($user->id, [
            'name'    => $data['name'],
            'email'   => mb_strtolower($data['email']),
            'role_id' => (int) $data['role_id'],
            'active'  => $active ? 1 : 0,
        ]);
        if (!empty($data['password'])) {
            $dao->updatePassword($user->id, password_hash($data['password'], PASSWORD_DEFAULT));
            (new TokenDAO())->deleteRememberTokensForUser($user->id);
        }
        if (!$active) {
            (new TokenDAO())->deleteRememberTokensForUser($user->id);
        }
        $this->json(['message' => 'Usuario actualizado correctamente.', 'data' => $dao->findById($user->id)]);
    }

    public function destroy(string $id): void
    {
        $user = $this->find((int) $id);
        if ($user->id === Auth::id()) {
            throw new BusinessException('No puedes eliminar tu propia cuenta.');
        }
        $dao = new UserDAO();
        if ($dao->hasMovements($user->id)) {
            throw new BusinessException('El usuario tiene movimientos registrados; desactívalo en lugar de eliminarlo.');
        }
        $dao->delete($user->id);
        $this->json(['message' => 'Usuario eliminado.']);
    }

    /** El administrador envía al usuario un enlace para establecer su contraseña. */
    public function sendResetLink(string $id): void
    {
        $user = $this->find((int) $id);
        try {
            (new AuthService())->sendResetLink($user->email);
        } catch (\RuntimeException $e) {
            throw new BusinessException($e->getMessage());
        }
        $this->json(['message' => "Se envió un enlace de restablecimiento a {$user->email}."]);
    }

    private function find(int $id): \App\Models\User
    {
        $user = (new UserDAO())->findById($id);
        if (!$user) {
            throw new HttpException(404, 'El usuario no existe.');
        }
        return $user;
    }
}
