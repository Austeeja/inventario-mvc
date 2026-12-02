<?php

declare(strict_types=1);

namespace App\Models;

final class Permission extends Entity
{
    public int $id = 0;
    public string $slug = '';
    public string $name = '';
    public string $module = '';
}
