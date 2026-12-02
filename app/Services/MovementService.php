<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Exceptions\BusinessException;
use App\Core\Exceptions\ValidationException;
use App\DAO\MovementDAO;
use App\DAO\ProductDAO;
use App\DAO\StockDAO;
use App\DAO\WarehouseDAO;
use App\Models\Movement;
use PDO;

/**
 * Lógica de negocio de los movimientos de inventario con control de existencias.
 *
 *  ENTRADA        : suma al almacén destino.
 *  SALIDA         : resta del almacén origen (no permite existencias negativas).
 *  TRANSFERENCIA  : resta del origen y suma al destino.
 *
 * Todo ocurre en una transacción con bloqueo de filas (SELECT ... FOR UPDATE),
 * de modo que dos usuarios no puedan sacar la misma existencia al mismo tiempo.
 */
final class MovementService
{
    /**
     * @param array{type:string, source_warehouse_id?:int|null, target_warehouse_id?:int|null, reference?:string, notes?:string, movement_date?:string} $header
     * @param array<int, array{product_id:int, quantity:float|string, unit_cost?:float|string|null}> $items
     */
    public function register(array $header, array $items, int $userId): Movement
    {
        $type = (string) ($header['type'] ?? '');
        if (!in_array($type, Movement::TYPES, true)) {
            throw new ValidationException(['type' => 'Selecciona un tipo de movimiento válido.']);
        }
        $source = !empty($header['source_warehouse_id']) ? (int) $header['source_warehouse_id'] : null;
        $target = !empty($header['target_warehouse_id']) ? (int) $header['target_warehouse_id'] : null;

        // Reglas por tipo de movimiento.
        $errors = [];
        if ($type !== Movement::ENTRADA && !$source) {
            $errors['source_warehouse_id'] = 'Selecciona el almacén de origen.';
        }
        if ($type !== Movement::SALIDA && !$target) {
            $errors['target_warehouse_id'] = 'Selecciona el almacén de destino.';
        }
        if ($type === Movement::TRANSFERENCIA && $source && $source === $target) {
            $errors['target_warehouse_id'] = 'El almacén destino debe ser distinto del origen.';
        }
        if ($type === Movement::ENTRADA) {
            $source = null;
        }
        if ($type === Movement::SALIDA) {
            $target = null;
        }

        $warehouses = new WarehouseDAO();
        foreach (['source_warehouse_id' => $source, 'target_warehouse_id' => $target] as $field => $id) {
            if ($id && !isset($errors[$field]) && !$warehouses->isActive($id)) {
                $errors[$field] = 'El almacén seleccionado no existe o está inactivo.';
            }
        }

        $date = trim((string) ($header['movement_date'] ?? ''));
        $timestamp = $date === '' ? time() : strtotime($date);
        if ($timestamp === false) {
            $errors['movement_date'] = 'La fecha no es válida.';
        } elseif ($timestamp > time() + 300) {
            $errors['movement_date'] = 'La fecha del movimiento no puede ser futura.';
        }

        $lines = $this->normalizeItems($items, $errors);
        if ($errors) {
            throw new ValidationException($errors);
        }

        $movementId = Database::transaction(function (PDO $pdo) use ($type, $source, $target, $header, $lines, $userId, $timestamp) {
            $movements = new MovementDAO($pdo);
            $stock = new StockDAO($pdo);

            // 1) Verifica existencias con las filas bloqueadas.
            if ($source) {
                $shortages = [];
                foreach ($lines as $line) {
                    $available = $stock->quantityForUpdate($line['product_id'], $source);
                    if ($available < $line['quantity']) {
                        $shortages[] = sprintf('%s (disponible: %s, solicitado: %s)', $line['name'], format_qty($available), format_qty($line['quantity']));
                    }
                }
                if ($shortages) {
                    throw new BusinessException('Existencias insuficientes en el almacén origen: ' . implode('; ', $shortages) . '.');
                }
            }

            // 2) Encabezado y folio.
            $id = $movements->insert([
                'type'                => $type,
                'source_warehouse_id' => $source,
                'target_warehouse_id' => $target,
                'user_id'             => $userId,
                'reference'           => mb_substr(trim((string) ($header['reference'] ?? '')), 0, 100) ?: null,
                'notes'               => trim((string) ($header['notes'] ?? '')) ?: null,
                'movement_date'       => date('Y-m-d H:i:s', $timestamp),
            ]);
            $movements->assignFolio($id, sprintf('%s-%06d', Movement::PREFIX[$type], $id));

            // 3) Detalle y actualización de existencias.
            foreach ($lines as $line) {
                $movements->addDetail($id, $line['product_id'], $line['quantity'], $line['unit_cost']);
                if ($source && !$stock->decrease($line['product_id'], $source, $line['quantity'])) {
                    throw new BusinessException("Existencia insuficiente de {$line['name']}.");
                }
                if ($target) {
                    $stock->increase($line['product_id'], $target, $line['quantity']);
                }
            }
            return $id;
        });

        return (new MovementDAO())->findById($movementId);
    }

    /**
     * Cancela un movimiento aplicando el movimiento inverso a las existencias.
     */
    public function cancel(int $movementId, int $userId, string $reason): Movement
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 5) {
            throw new ValidationException(['reason' => 'Indica el motivo de la cancelación (mínimo 5 caracteres).']);
        }

        Database::transaction(function (PDO $pdo) use ($movementId, $userId, $reason) {
            $movements = new MovementDAO($pdo);
            $stock = new StockDAO($pdo);

            $status = $movements->lockStatus($movementId);
            if ($status === null) {
                throw new BusinessException('El movimiento no existe.');
            }
            if ($status === 'CANCELADO') {
                throw new BusinessException('El movimiento ya estaba cancelado.');
            }
            $movement = $movements->findById($movementId);

            foreach ($movement->details as $d) {
                // Revertir: lo que entró al destino debe salir de él.
                if ($movement->targetWarehouseId) {
                    $stock->quantityForUpdate($d->productId, $movement->targetWarehouseId);
                    if (!$stock->decrease($d->productId, $movement->targetWarehouseId, $d->quantity)) {
                        throw new BusinessException(sprintf(
                            'No se puede cancelar: %s ya no tiene existencia suficiente en %s para revertir la entrada.',
                            $d->productName,
                            $movement->targetWarehouseName
                        ));
                    }
                }
                if ($movement->sourceWarehouseId) {
                    $stock->increase($d->productId, $movement->sourceWarehouseId, $d->quantity);
                }
            }
            $movements->markCancelled($movementId, $userId, mb_substr($reason, 0, 255));
        });

        return (new MovementDAO())->findById($movementId);
    }

    /** Valida y agrupa las partidas (un producto repetido se suma). */
    private function normalizeItems(array $items, array &$errors): array
    {
        if ($items === []) {
            $errors['items'] = 'Agrega al menos un producto.';
            return [];
        }
        $products = (new ProductDAO())->findManyBasic(array_column($items, 'product_id'));
        $lines = [];
        foreach (array_values($items) as $i => $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $qty = $item['quantity'] ?? null;
            $n = $i + 1;
            if (!isset($products[$productId])) {
                $errors["items.{$i}.product_id"] = "Partida {$n}: selecciona un producto válido.";
                continue;
            }
            if (!(int) $products[$productId]['active']) {
                $errors["items.{$i}.product_id"] = "Partida {$n}: el producto {$products[$productId]['name']} está inactivo.";
                continue;
            }
            if (!is_numeric($qty) || (float) $qty <= 0) {
                $errors["items.{$i}.quantity"] = "Partida {$n}: la cantidad debe ser mayor que cero.";
                continue;
            }
            $cost = $item['unit_cost'] ?? null;
            $cost = is_numeric($cost) && (float) $cost >= 0 ? (float) $cost : (float) $products[$productId]['cost'];

            if (isset($lines[$productId])) {
                $lines[$productId]['quantity'] += round((float) $qty, 2);
                continue;
            }
            $lines[$productId] = [
                'product_id' => $productId,
                'name'       => $products[$productId]['name'],
                'quantity'   => round((float) $qty, 2),
                'unit_cost'  => round($cost, 2),
            ];
        }
        if ($lines === [] && !isset($errors['items']) && !array_filter(array_keys($errors), static fn ($k) => str_starts_with($k, 'items.'))) {
            $errors['items'] = 'Agrega al menos un producto.';
        }
        return array_values($lines);
    }
}
