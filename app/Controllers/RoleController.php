<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Exceptions\BusinessException;
use App\Core\Exceptions\HttpException;
use App\DAO\PermissionDAO;
use App\DAO\RoleDAO;
use App\Models\Role;

final class RoleController extends Controller
{
    private const LABELS = ['name' => 'nombre', 'description' => 'descripción'];

    public function index(): void
    {
        $this->view('roles/index', [
            'title'       => 'Roles y permisos',
            'permissions' => (new PermissionDAO())->groupedByModule(),
        ]);
    }

    public function list(): void
    {
        $p = $this->listParams();
        $this->json((new RoleDAO())->search($p['q'], $p['page'], $p['per_page']));
    }

    public function show(string $id): void
    {
        $this->json($this->find((int) $id));
    }

    public function store(): void
    {
        $data = $this->validate($this->request->all(), [
            'name'        => 'required|min:3|max:60|unique:roles,name',
            'description' => 'nullable|max:255',
        ], self::LABELS);
        $permissions = (new PermissionDAO())->filterExisting((array) $this->request->input('permissions', []));

        $id = Database::transaction(function ($pdo) use ($data, $permissions) {
            $roles = new RoleDAO($pdo);
            $id = $roles->insert($data);
            $roles->syncPermissions($id, $permissions);
            return $id;
        });
        $this->json(['message' => 'Rol creado correctamente.', 'data' => (new RoleDAO())->findById($id)], 201);
    }

    public function update(string $id): void
    {
        $role = $this->find((int) $id);
        $data = $this->validate($this->request->all(), [
            'name'        => "required|min:3|max:60|unique:roles,name,{$role->id}",
            'description' => 'nullable|max:255',
        ], self::LABELS);
        $permissions = (new PermissionDAO())->filterExisting((array) $this->request->input('permissions', []));

        Database::transaction(function ($pdo) use ($role, $data, $permissions) {
            $roles = new RoleDAO($pdo);
            $roles->update($role->id, $data);
            // El rol de sistema (Administrador) conserva siempre todos los permisos.
            if (!$role->isSystem) {
                $roles->syncPermissions($role->id, $permissions);
            }
        });
        $this->json(['message' => 'Rol actualizado correctamente.', 'data' => (new RoleDAO())->findById($role->id)]);
    }

    public function destroy(string $id): void
    {
        $role = $this->find((int) $id);
        if ($role->isSystem) {
            throw new BusinessException('El rol Administrador es del sistema y no se puede eliminar.');
        }
        if ($role->usersCount > 0) {
            throw new BusinessException("No se puede eliminar: {$role->usersCount} usuario(s) tienen este rol.");
        }
        (new RoleDAO())->delete($role->id);
        $this->json(['message' => 'Rol eliminado.']);
    }

    private function find(int $id): Role
    {
        $role = (new RoleDAO())->findById($id);
        if (!$role) {
            throw new HttpException(404, 'El rol no existe.');
        }
        return $role;
    }
}
