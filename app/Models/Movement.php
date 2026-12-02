<?php

declare(strict_types=1);

namespace App\Models;

final class Movement extends Entity
{
    public const ENTRADA = 'ENTRADA';
    public const SALIDA = 'SALIDA';
    public const TRANSFERENCIA = 'TRANSFERENCIA';
    public const TYPES = [self::ENTRADA, self::SALIDA, self::TRANSFERENCIA];

    public const PREFIX = [
        self::ENTRADA       => 'ENT',
        self::SALIDA        => 'SAL',
        self::TRANSFERENCIA => 'TRA',
    ];

    public int $id = 0;
    public ?string $folio = null;
    public string $type = self::ENTRADA;
    public ?int $sourceWarehouseId = null;
    public ?string $sourceWarehouseName = null;
    public ?int $targetWarehouseId = null;
    public ?string $targetWarehouseName = null;
    public int $userId = 0;
    public ?string $userName = null;
    public ?string $reference = null;
    public ?string $notes = null;
    public string $status = 'APLICADO';
    public ?string $movementDate = null;
    public ?int $cancelledBy = null;
    public ?string $cancelledByName = null;
    public ?string $cancelledAt = null;
    public ?string $cancelReason = null;
    public ?string $createdAt = null;
    public int $itemsCount = 0;
    public float $totalQuantity = 0;
    public float $totalCost = 0;
    /** @var MovementDetail[] */
    public array $details = [];

    public function isCancelled(): bool
    {
        return $this->status === 'CANCELADO';
    }

    public function permission(): string
    {
        return 'movimientos.' . strtolower($this->type);
    }
}
