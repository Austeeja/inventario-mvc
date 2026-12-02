<?php

declare(strict_types=1);

namespace App\DAO;

use App\Models\Entity;

/**
 * Existencias por producto/almacén. Los métodos de bloqueo deben llamarse
 * dentro de una transacción (SELECT ... FOR UPDATE).
 */
final class StockDAO extends BaseDAO
{
    protected string $table = 'stock';
    protected string $entity = Entity::class;

    /** Existencia actual bloqueando la fila hasta terminar la transacción. */
    public function quantityForUpdate(int $productId, int $warehouseId): float
    {
        $value = $this->fetchValue(
            'SELECT quantity FROM stock WHERE product_id = ? AND warehouse_id = ? FOR UPDATE',
            [$productId, $warehouseId]
        );
        return $value === false ? 0.0 : (float) $value;
    }

    public function increase(int $productId, int $warehouseId, float $quantity): void
    {
        $this->execute(
            'INSERT INTO stock (product_id, warehouse_id, quantity) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE quantity = quantity + ?',
            [$productId, $warehouseId, $quantity, $quantity]
        );
    }

    /** Disminuye solo si hay existencia suficiente; devuelve false en caso contrario. */
    public function decrease(int $productId, int $warehouseId, float $quantity): bool
    {
        return $this->execute(
            'UPDATE stock SET quantity = quantity - ? WHERE product_id = ? AND warehouse_id = ? AND quantity >= ?',
            [$quantity, $productId, $warehouseId, $quantity]
        ) > 0;
    }

    /** Existencias de un producto en cada almacén. */
    public function byProduct(int $productId): array
    {
        return $this->fetchAll(
            'SELECT w.id AS warehouse_id, w.code, w.name AS warehouse_name, COALESCE(s.quantity, 0) AS quantity
             FROM warehouses w
             LEFT JOIN stock s ON s.warehouse_id = w.id AND s.product_id = ?
             WHERE w.active = 1 OR s.quantity > 0
             ORDER BY w.name',
            [$productId]
        );
    }

    /**
     * Reporte de existencias por producto y almacén.
     * @param array{warehouse_id?:int, category_id?:int, q?:string, low_stock?:bool, hide_zero?:bool} $f
     */
    public function report(array $f): array
    {
        $sql = 'SELECT p.sku, p.name AS product, c.name AS category, w.code AS warehouse_code, w.name AS warehouse,
                       p.unit, s.quantity, p.min_stock, p.cost, (s.quantity * p.cost) AS value,
                       (SELECT COALESCE(SUM(s2.quantity), 0) FROM stock s2 WHERE s2.product_id = p.id) AS total_stock
                FROM stock s
                JOIN products p   ON p.id = s.product_id
                JOIN categories c ON c.id = p.category_id
                JOIN warehouses w ON w.id = s.warehouse_id
                WHERE 1 = 1';
        $params = [];
        if (!empty($f['warehouse_id'])) {
            $sql .= ' AND s.warehouse_id = ?';
            $params[] = (int) $f['warehouse_id'];
        }
        if (!empty($f['category_id'])) {
            $sql .= ' AND p.category_id = ?';
            $params[] = (int) $f['category_id'];
        }
        if (!empty($f['q'])) {
            $sql .= ' AND (p.sku LIKE ? OR p.name LIKE ?)';
            $params[] = $this->like((string) $f['q']);
            $params[] = $this->like((string) $f['q']);
        }
        if (!empty($f['hide_zero'])) {
            $sql .= ' AND s.quantity > 0';
        }
        if (!empty($f['low_stock'])) {
            $sql .= ' HAVING total_stock <= p.min_stock';
        }
        $sql .= ' ORDER BY w.name, p.name';
        return $this->fetchAll($sql, $params);
    }
}
