<?php

declare(strict_types=1);

namespace App\DAO;

use App\Models\Product;

final class ProductDAO extends BaseDAO
{
    protected string $table = 'products';
    protected string $entity = Product::class;
    protected array $fillable = ['category_id', 'sku', 'name', 'description', 'unit', 'cost', 'price', 'min_stock', 'active'];

    private const SELECT = 'p.id, p.category_id, c.name AS category_name, p.sku, p.name, p.description, p.unit,
        p.cost, p.price, p.min_stock, p.active, p.created_at,
        (SELECT COALESCE(SUM(s.quantity), 0) FROM stock s WHERE s.product_id = p.id) AS stock';

    /**
     * @param array{q?:string, category_id?:int, low_stock?:bool, active?:int|null} $filters
     */
    public function search(array $filters, int $page, int $perPage): array
    {
        [$from, $params] = $this->filters($filters);
        return $this->paginate(self::SELECT, $from, $params, 'p.name ASC', $page, $perPage);
    }

    private function filters(array $filters): array
    {
        $from = 'FROM products p JOIN categories c ON c.id = p.category_id WHERE 1 = 1';
        $params = [];
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $from .= ' AND (p.sku LIKE ? OR p.name LIKE ? OR c.name LIKE ?)';
            array_push($params, $this->like($q), $this->like($q), $this->like($q));
        }
        if (!empty($filters['category_id'])) {
            $from .= ' AND p.category_id = ?';
            $params[] = (int) $filters['category_id'];
        }
        if (isset($filters['active']) && $filters['active'] !== null && $filters['active'] !== '') {
            $from .= ' AND p.active = ?';
            $params[] = (int) $filters['active'];
        }
        if (!empty($filters['low_stock'])) {
            $from .= ' AND (SELECT COALESCE(SUM(s.quantity), 0) FROM stock s WHERE s.product_id = p.id) <= p.min_stock';
        }
        return [$from, $params];
    }

    public function findById(int $id): ?Product
    {
        return $this->map($this->fetchOne('SELECT ' . self::SELECT . ' FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = ?', [$id]));
    }

    /**
     * Productos activos con la existencia en un almacén (para capturar movimientos).
     * @return Product[]
     */
    public function listForWarehouse(?int $warehouseId): array
    {
        $sql = 'SELECT p.id, p.category_id, c.name AS category_name, p.sku, p.name, p.unit, p.cost, p.price, p.min_stock, p.active,
                   COALESCE(s.quantity, 0) AS stock
                FROM products p
                JOIN categories c ON c.id = p.category_id
                LEFT JOIN stock s ON s.product_id = p.id AND s.warehouse_id = ?
                WHERE p.active = 1
                ORDER BY p.name';
        return $this->mapAll($this->fetchAll($sql, [$warehouseId ?? 0]));
    }

    /** @return Product[] productos activos con existencia total <= mínimo */
    public function lowStock(int $limit = 10): array
    {
        $limit = max(1, $limit);
        $sql = 'SELECT * FROM (SELECT ' . self::SELECT . ' FROM products p JOIN categories c ON c.id = p.category_id WHERE p.active = 1) t
                WHERE t.stock <= t.min_stock ORDER BY (t.stock - t.min_stock) ASC LIMIT ' . $limit;
        return $this->mapAll($this->fetchAll($sql));
    }

    public function countLowStock(): int
    {
        return (int) $this->fetchValue(
            'SELECT COUNT(*) FROM products p WHERE p.active = 1
               AND (SELECT COALESCE(SUM(s.quantity), 0) FROM stock s WHERE s.product_id = p.id) <= p.min_stock'
        );
    }

    public function countActive(): int
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM products WHERE active = 1');
    }

    public function inventoryValue(): float
    {
        return (float) $this->fetchValue('SELECT COALESCE(SUM(s.quantity * p.cost), 0) FROM stock s JOIN products p ON p.id = s.product_id');
    }

    public function hasMovements(int $id): bool
    {
        return (bool) $this->fetchValue('SELECT COUNT(*) FROM movement_details WHERE product_id = ?', [$id]);
    }

    /** @param int[] $ids @return array<int, array{id:int,name:string,active:int,cost:string}> */
    public function findManyBasic(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if ($ids === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $rows = $this->fetchAll("SELECT id, sku, name, active, cost FROM products WHERE id IN ({$placeholders})", $ids);
        return array_column($rows, null, 'id');
    }
}
