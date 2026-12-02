<?php

declare(strict_types=1);

namespace App\DAO;

use App\Models\Warehouse;

final class WarehouseDAO extends BaseDAO
{
    protected string $table = 'warehouses';
    protected string $entity = Warehouse::class;
    protected array $fillable = ['code', 'name', 'address', 'manager', 'active'];

    private const SELECT = 'w.id, w.code, w.name, w.address, w.manager, w.active, w.created_at,
        (SELECT COUNT(*) FROM stock s WHERE s.warehouse_id = w.id AND s.quantity > 0) AS products_count,
        (SELECT COALESCE(SUM(s.quantity), 0) FROM stock s WHERE s.warehouse_id = w.id) AS total_units';

    public function search(string $q, int $page, int $perPage): array
    {
        $from = 'FROM warehouses w';
        $params = [];
        if ($q !== '') {
            $from .= ' WHERE w.code LIKE ? OR w.name LIKE ? OR w.address LIKE ?';
            $params = [$this->like($q), $this->like($q), $this->like($q)];
        }
        return $this->paginate(self::SELECT, $from, $params, 'w.name ASC', $page, $perPage);
    }

    public function findById(int $id): ?Warehouse
    {
        return $this->map($this->fetchOne('SELECT ' . self::SELECT . ' FROM warehouses w WHERE w.id = ?', [$id]));
    }

    /** @return Warehouse[] */
    public function allActive(): array
    {
        return $this->mapAll($this->fetchAll('SELECT ' . self::SELECT . ' FROM warehouses w WHERE w.active = 1 ORDER BY w.name'));
    }

    /** @return Warehouse[] */
    public function all(): array
    {
        return $this->mapAll($this->fetchAll('SELECT ' . self::SELECT . ' FROM warehouses w ORDER BY w.name'));
    }

    public function isActive(int $id): bool
    {
        return (bool) $this->fetchValue('SELECT COUNT(*) FROM warehouses WHERE id = ? AND active = 1', [$id]);
    }

    public function isInUse(int $id): bool
    {
        return (bool) $this->fetchValue(
            'SELECT (SELECT COUNT(*) FROM movements WHERE source_warehouse_id = ? OR target_warehouse_id = ?)
                  + (SELECT COUNT(*) FROM stock WHERE warehouse_id = ? AND quantity > 0)',
            [$id, $id, $id]
        );
    }

    public function countActive(): int
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM warehouses WHERE active = 1');
    }
}
