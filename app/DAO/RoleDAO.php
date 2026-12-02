<?php

declare(strict_types=1);

namespace App\DAO;

use App\Models\Role;

final class RoleDAO extends BaseDAO
{
    protected string $table = 'roles';
    protected string $entity = Role::class;
    protected array $fillable = ['name', 'description'];

    private const SELECT = 'r.id, r.name, r.description, r.is_system, r.created_at,
        (SELECT COUNT(*) FROM users u WHERE u.role_id = r.id) AS users_count,
        (SELECT COUNT(*) FROM role_permission rp WHERE rp.role_id = r.id) AS permissions_count';

    /** @return Role[] */
    public function all(): array
    {
        return $this->mapAll($this->fetchAll('SELECT ' . self::SELECT . ' FROM roles r ORDER BY r.name'));
    }

    public function search(string $q, int $page, int $perPage): array
    {
        $from = 'FROM roles r';
        $params = [];
        if ($q !== '') {
            $from .= ' WHERE r.name LIKE ? OR r.description LIKE ?';
            $params = [$this->like($q), $this->like($q)];
        }
        return $this->paginate(self::SELECT, $from, $params, 'r.is_system DESC, r.name ASC', $page, $perPage);
    }

    public function findById(int $id): ?Role
    {
        /** @var Role|null $role */
        $role = $this->map($this->fetchOne('SELECT ' . self::SELECT . ' FROM roles r WHERE r.id = ?', [$id]));
        if ($role) {
            $rows = $this->fetchAll('SELECT permission_id FROM role_permission WHERE role_id = ?', [$id]);
            $role->permissionIds = array_map('intval', array_column($rows, 'permission_id'));
        }
        return $role;
    }

    /** Reemplaza los permisos del rol (se ejecuta dentro de una transacción en el controlador). */
    public function syncPermissions(int $roleId, array $permissionIds): void
    {
        $this->execute('DELETE FROM role_permission WHERE role_id = ?', [$roleId]);
        $stmt = $this->db->prepare('INSERT INTO role_permission (role_id, permission_id) VALUES (?, ?)');
        foreach ($permissionIds as $permissionId) {
            $stmt->execute([$roleId, (int) $permissionId]);
        }
    }

    public function countUsers(int $roleId): int
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM users WHERE role_id = ?', [$roleId]);
    }
}
