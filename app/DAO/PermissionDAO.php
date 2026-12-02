<?php

declare(strict_types=1);

namespace App\DAO;

use App\Models\Permission;

final class PermissionDAO extends BaseDAO
{
    protected string $table = 'permissions';
    protected string $entity = Permission::class;

    /** @return Permission[] */
    public function all(): array
    {
        return $this->mapAll($this->fetchAll('SELECT id, slug, name, module FROM permissions ORDER BY id'));
    }

    /** @return array<string, Permission[]> permisos agrupados por módulo */
    public function groupedByModule(): array
    {
        $groups = [];
        foreach ($this->all() as $permission) {
            $groups[$permission->module][] = $permission;
        }
        return $groups;
    }

    /** @return string[] */
    public function slugsForRole(int $roleId): array
    {
        $rows = $this->fetchAll(
            'SELECT p.slug FROM permissions p JOIN role_permission rp ON rp.permission_id = p.id WHERE rp.role_id = ?',
            [$roleId]
        );
        return array_column($rows, 'slug');
    }

    /** @param int[] $ids @return int[] solo los ids que existen */
    public function filterExisting(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn ($i) => $i > 0)));
        if ($ids === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        return array_map('intval', array_column($this->fetchAll("SELECT id FROM permissions WHERE id IN ({$placeholders})", $ids), 'id'));
    }
}
