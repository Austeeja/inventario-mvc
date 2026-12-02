<?php

declare(strict_types=1);

namespace App\Models;

final class Warehouse extends Entity
{
    public int $id = 0;
    public string $code = '';
    public string $name = '';
    public ?string $address = null;
    public ?string $manager = null;
    public bool $active = true;
    public int $productsCount = 0;
    public float $totalUnits = 0;
    public ?string $createdAt = null;
}
