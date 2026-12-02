<?php

declare(strict_types=1);

namespace App\Models;

final class Role extends Entity
{
    public int $id = 0;
    public string $name = '';
    public ?string $description = null;
    public bool $isSystem = false;
    public int $usersCount = 0;
    public int $permissionsCount = 0;
    /** @var int[] ids de permisos asignados */
    public array $permissionIds = [];
    public ?string $createdAt = null;
}
