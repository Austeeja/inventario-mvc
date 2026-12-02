<?php

declare(strict_types=1);

namespace App\DAO;

use App\Models\Category;

final class CategoryDAO extends BaseDAO
{
    protected string $table = 'categories';
    protected string $entity = Category::class;
    protected array $fillable = ['name', 'description', 'active'];

    private const SELECT = 'c.id, c.name, c.description, c.active, c.created_at,
        (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS products_count';

    public function search(string $q, int $page, int $perPage): array
    {
        $from = 'FROM categories c';
        $params = [];
        if ($q !== '') {
            $from .= ' WHERE c.name LIKE ? OR c.description LIKE ?';
            $params = [$this->like($q), $this->like($q)];
        }
        return $this->paginate(self::SELECT, $from, $params, 'c.name ASC', $page, $perPage);
    }

    public function findById(int $id): ?Category
    {
        return $this->map($this->fetchOne('SELECT ' . self::SELECT . ' FROM categories c WHERE c.id = ?', [$id]));
    }

    /** @return Category[] */
    public function allActive(): array
    {
        return $this->mapAll($this->fetchAll('SELECT ' . self::SELECT . ' FROM categories c WHERE c.active = 1 ORDER BY c.name'));
    }

    public function hasProducts(int $id): bool
    {
        return (bool) $this->fetchValue('SELECT COUNT(*) FROM products WHERE category_id = ?', [$id]);
    }
}
