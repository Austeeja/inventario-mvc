<?php

declare(strict_types=1);

namespace App\DAO;

use App\Models\User;

final class UserDAO extends BaseDAO
{
    protected string $table = 'users';
    protected string $entity = User::class;
    protected array $fillable = ['role_id', 'name', 'email', 'password_hash', 'active'];

    private const SELECT = 'u.id, u.role_id, r.name AS role_name, r.is_system AS is_system_role, u.name, u.email,
        u.password_hash, u.active, u.failed_attempts, u.locked_until, u.last_login_at, u.created_at';

    public function findById(int $id): ?User
    {
        $row = $this->fetchOne('SELECT ' . self::SELECT . ' FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?', [$id]);
        return $this->map($row);
    }

    public function findByEmail(string $email): ?User
    {
        $row = $this->fetchOne('SELECT ' . self::SELECT . ' FROM users u JOIN roles r ON r.id = u.role_id WHERE u.email = ?', [$email]);
        return $this->map($row);
    }

    /** Usuario con la lista de permisos de su rol (para la sesión). */
    public function findWithPermissions(int $id): ?User
    {
        $user = $this->findById($id);
        if ($user) {
            $user->permissions = (new PermissionDAO($this->db))->slugsForRole($user->roleId);
        }
        return $user;
    }

    public function search(string $q, int $roleId, int $page, int $perPage): array
    {
        $from = 'FROM users u JOIN roles r ON r.id = u.role_id WHERE 1 = 1';
        $params = [];
        if ($q !== '') {
            $from .= ' AND (u.name LIKE ? OR u.email LIKE ?)';
            $params[] = $this->like($q);
            $params[] = $this->like($q);
        }
        if ($roleId > 0) {
            $from .= ' AND u.role_id = ?';
            $params[] = $roleId;
        }
        return $this->paginate(self::SELECT, $from, $params, 'u.name ASC', $page, $perPage);
    }

    public function updatePassword(int $id, string $hash): void
    {
        $this->execute('UPDATE users SET password_hash = ?, failed_attempts = 0, locked_until = NULL WHERE id = ?', [$hash, $id]);
    }

    public function registerFailedAttempt(int $id, int $maxAttempts, int $lockMinutes): void
    {
        $this->execute(
            'UPDATE users SET failed_attempts = failed_attempts + 1,
                locked_until = IF(failed_attempts >= ?, DATE_ADD(NOW(), INTERVAL ? MINUTE), locked_until)
             WHERE id = ?',
            [$maxAttempts, $lockMinutes, $id]
        );
    }

    public function registerLogin(int $id): void
    {
        $this->execute('UPDATE users SET failed_attempts = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?', [$id]);
    }

    public function hasMovements(int $id): bool
    {
        return (bool) $this->fetchValue('SELECT COUNT(*) FROM movements WHERE user_id = ? OR cancelled_by = ?', [$id, $id]);
    }

    public function countActive(): int
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM users WHERE active = 1');
    }
}
