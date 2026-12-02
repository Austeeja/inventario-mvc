<?php

declare(strict_types=1);

namespace App\Models;

final class MovementDetail extends Entity
{
    public int $id = 0;
    public int $movementId = 0;
    public int $productId = 0;
    public ?string $sku = null;
    public ?string $productName = null;
    public ?string $unit = null;
    public float $quantity = 0;
    public float $unitCost = 0;

    public function subtotal(): float
    {
        return round($this->quantity * $this->unitCost, 2);
    }

    public function toArray(): array
    {
        return parent::toArray() + ['subtotal' => $this->subtotal()];
    }
}
