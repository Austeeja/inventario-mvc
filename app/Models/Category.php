<?php

declare(strict_types=1);

namespace App\Models;

final class Category extends Entity
{
    public int $id = 0;
    public string $name = '';
    public ?string $description = null;
    public bool $active = true;
    public int $productsCount = 0;
    public ?string $createdAt = null;
}
