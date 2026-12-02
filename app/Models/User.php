<?php

declare(strict_types=1);

namespace App\Models;

final class User extends Entity
{
    protected array $hidden = ['passwordHash', 'hidden'];

    public int $id = 0;
    public int $roleId = 0;
    public ?string $roleName = null;
    public bool $isSystemRole = false;
    public string $name = '';
    public string $email = '';
    public string $passwordHash = '';
    public bool $active = true;
    public int $failedAttempts = 0;
    public ?string $lockedUntil = null;
    public ?string $lastLoginAt = null;
    public ?string $createdAt = null;
    /** @var string[] slugs de permisos del rol */
    public array $permissions = [];

    public function can(string $permission): bool
    {
        return $this->isSystemRole || in_array($permission, $this->permissions, true);
    }

    public function isLocked(): bool
    {
        return $this->lockedUntil !== null && strtotime($this->lockedUntil) > time();
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $initials = '';
        foreach (array_slice($parts, 0, 2) as $p) {
            $initials .= mb_strtoupper(mb_substr($p, 0, 1));
        }
        return $initials ?: '?';
    }
}
