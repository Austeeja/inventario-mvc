<?php

declare(strict_types=1);

namespace App\Models;

final class Product extends Entity
{
    public int $id = 0;
    public int $categoryId = 0;
    public ?string $categoryName = null;
    public string $sku = '';
    public string $name = '';
    public ?string $description = null;
    public string $unit = 'PZA';
    public float $cost = 0;
    public float $price = 0;
    public float $minStock = 0;
    public bool $active = true;
    /** Existencia total (todos los almacenes) o del almacén consultado. */
    public float $stock = 0;
    public ?string $createdAt = null;

    public function isLowStock(): bool
    {
        return $this->stock <= $this->minStock;
    }
}
