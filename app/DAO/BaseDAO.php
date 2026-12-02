<?php

declare(strict_types=1);

namespace App\DAO;

use App\Core\Database;
use App\Models\Entity;
use PDO;

/**
 * Objeto de Acceso a Datos base. Todas las consultas usan sentencias preparadas;
 * los nombres de columnas para INSERT/UPDATE provienen de listas blancas ($fillable).
 */
abstract class BaseDAO
{
    protected PDO $db;
    protected string $table;
    /** @var class-string<Entity> */
    protected string $entity;
    /** Columnas que se pueden insertar/actualizar. */
    protected array $fillable = [];

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    protected function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    protected function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    protected function fetchValue(string $sql, array $params = []): mixed
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }

    protected function execute(string $sql, array $params = []): int
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /** @return Entity[] */
    protected function mapAll(array $rows): array
    {
        return array_map(fn (array $row) => ($this->entity)::fromArray($row), $rows);
    }

    protected function map(?array $row): ?Entity
    {
        return $row === null ? null : ($this->entity)::fromArray($row);
    }

    public function insert(array $data): int
    {
        $data = array_intersect_key($data, array_flip($this->fillable));
        $columns = array_keys($data);
        $sql = sprintf(
            'INSERT INTO `%s` (%s) VALUES (%s)',
            $this->table,
            implode(', ', array_map(static fn ($c) => "`{$c}`", $columns)),
            implode(', ', array_fill(0, count($columns), '?'))
        );
        $this->execute($sql, array_values($data));
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $data = array_intersect_key($data, array_flip($this->fillable));
        if ($data === []) {
            return false;
        }
        $set = implode(', ', array_map(static fn ($c) => "`{$c}` = ?", array_keys($data)));
        $params = array_values($data);
        $params[] = $id;
        $this->execute("UPDATE `{$this->table}` SET {$set} WHERE id = ?", $params);
        return true;
    }

    public function delete(int $id): bool
    {
        return $this->execute("DELETE FROM `{$this->table}` WHERE id = ?", [$id]) > 0;
    }

    public function exists(int $id): bool
    {
        return (bool) $this->fetchValue("SELECT COUNT(*) FROM `{$this->table}` WHERE id = ?", [$id]);
    }

    /**
     * Paginación genérica.
     * @param string $from  cláusula FROM + JOIN + WHERE (sin SELECT)
     * @return array{data: Entity[], total:int, page:int, per_page:int, last_page:int}
     */
    protected function paginate(string $select, string $from, array $params, string $orderBy, int $page, int $perPage): array
    {
        $total = (int) $this->fetchValue("SELECT COUNT(*) {$from}", $params);
        $perPage = max(1, $perPage);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $lastPage);
        $offset = ($page - 1) * $perPage;

        // LIMIT/OFFSET son enteros ya validados (no provienen directamente del usuario).
        $rows = $this->fetchAll("SELECT {$select} {$from} ORDER BY {$orderBy} LIMIT {$perPage} OFFSET {$offset}", $params);

        return [
            'data'      => $this->mapAll($rows),
            'total'     => $total,
            'page'      => $page,
            'per_page'  => $perPage,
            'last_page' => $lastPage,
        ];
    }

    /** Escapa comodines de LIKE en el término de búsqueda. */
    protected function like(string $term): string
    {
        return '%' . addcslashes($term, '%_\\') . '%';
    }
}
