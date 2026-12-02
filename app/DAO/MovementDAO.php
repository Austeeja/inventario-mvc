<?php

declare(strict_types=1);

namespace App\DAO;

use App\Models\Movement;
use App\Models\MovementDetail;

final class MovementDAO extends BaseDAO
{
    protected string $table = 'movements';
    protected string $entity = Movement::class;
    protected array $fillable = [
        'type', 'source_warehouse_id', 'target_warehouse_id', 'user_id', 'reference', 'notes', 'movement_date',
    ];

    private const SELECT = 'm.id, m.folio, m.type, m.source_warehouse_id, ws.name AS source_warehouse_name,
        m.target_warehouse_id, wt.name AS target_warehouse_name, m.user_id, u.name AS user_name,
        m.reference, m.notes, m.status, m.movement_date, m.cancelled_by, uc.name AS cancelled_by_name,
        m.cancelled_at, m.cancel_reason, m.created_at,
        (SELECT COUNT(*) FROM movement_details d WHERE d.movement_id = m.id) AS items_count,
        (SELECT COALESCE(SUM(d.quantity), 0) FROM movement_details d WHERE d.movement_id = m.id) AS total_quantity,
        (SELECT COALESCE(SUM(d.quantity * d.unit_cost), 0) FROM movement_details d WHERE d.movement_id = m.id) AS total_cost';

    private const FROM = 'FROM movements m
        LEFT JOIN warehouses ws ON ws.id = m.source_warehouse_id
        LEFT JOIN warehouses wt ON wt.id = m.target_warehouse_id
        JOIN users u ON u.id = m.user_id
        LEFT JOIN users uc ON uc.id = m.cancelled_by';

    /**
     * @param array{q?:string,type?:string,warehouse_id?:int,status?:string,date_from?:string,date_to?:string} $f
     */
    public function search(array $f, int $page, int $perPage): array
    {
        [$where, $params] = $this->where($f);
        return $this->paginate(self::SELECT, self::FROM . $where, $params, 'm.movement_date DESC, m.id DESC', $page, $perPage);
    }

    /** @return Movement[] sin paginar (para reportes) */
    public function listAll(array $f): array
    {
        [$where, $params] = $this->where($f);
        return $this->mapAll($this->fetchAll('SELECT ' . self::SELECT . ' ' . self::FROM . $where . ' ORDER BY m.movement_date DESC, m.id DESC', $params));
    }

    private function where(array $f): array
    {
        $where = ' WHERE 1 = 1';
        $params = [];
        if (!empty($f['q'])) {
            $where .= ' AND (m.folio LIKE ? OR m.reference LIKE ? OR m.notes LIKE ?)';
            array_push($params, $this->like($f['q']), $this->like($f['q']), $this->like($f['q']));
        }
        if (!empty($f['type']) && in_array($f['type'], Movement::TYPES, true)) {
            $where .= ' AND m.type = ?';
            $params[] = $f['type'];
        }
        if (!empty($f['status']) && in_array($f['status'], ['APLICADO', 'CANCELADO'], true)) {
            $where .= ' AND m.status = ?';
            $params[] = $f['status'];
        }
        if (!empty($f['warehouse_id'])) {
            $where .= ' AND (m.source_warehouse_id = ? OR m.target_warehouse_id = ?)';
            $params[] = (int) $f['warehouse_id'];
            $params[] = (int) $f['warehouse_id'];
        }
        if (!empty($f['date_from'])) {
            $where .= ' AND m.movement_date >= ?';
            $params[] = date('Y-m-d 00:00:00', strtotime((string) $f['date_from']));
        }
        if (!empty($f['date_to'])) {
            $where .= ' AND m.movement_date <= ?';
            $params[] = date('Y-m-d 23:59:59', strtotime((string) $f['date_to']));
        }
        return [$where, $params];
    }

    public function findById(int $id, bool $withDetails = true): ?Movement
    {
        /** @var Movement|null $movement */
        $movement = $this->map($this->fetchOne('SELECT ' . self::SELECT . ' ' . self::FROM . ' WHERE m.id = ?', [$id]));
        if ($movement && $withDetails) {
            $movement->details = $this->details($id);
        }
        return $movement;
    }

    /** @return MovementDetail[] */
    public function details(int $movementId): array
    {
        $rows = $this->fetchAll(
            'SELECT d.id, d.movement_id, d.product_id, p.sku, p.name AS product_name, p.unit, d.quantity, d.unit_cost
             FROM movement_details d JOIN products p ON p.id = d.product_id
             WHERE d.movement_id = ? ORDER BY d.id',
            [$movementId]
        );
        return array_map(static fn (array $r) => MovementDetail::fromArray($r), $rows);
    }

    public function addDetail(int $movementId, int $productId, float $quantity, float $unitCost): void
    {
        $this->execute(
            'INSERT INTO movement_details (movement_id, product_id, quantity, unit_cost) VALUES (?, ?, ?, ?)',
            [$movementId, $productId, $quantity, $unitCost]
        );
    }

    public function assignFolio(int $id, string $folio): void
    {
        $this->execute('UPDATE movements SET folio = ? WHERE id = ?', [$folio, $id]);
    }

    /** Bloquea el movimiento para cancelarlo sin condiciones de carrera. */
    public function lockStatus(int $id): ?string
    {
        $status = $this->fetchValue('SELECT status FROM movements WHERE id = ? FOR UPDATE', [$id]);
        return $status === false ? null : (string) $status;
    }

    public function markCancelled(int $id, int $userId, string $reason): void
    {
        $this->execute(
            "UPDATE movements SET status = 'CANCELADO', cancelled_by = ?, cancelled_at = NOW(), cancel_reason = ? WHERE id = ?",
            [$userId, $reason, $id]
        );
    }

    // ---- Indicadores del tablero ----

    public function countToday(): int
    {
        return (int) $this->fetchValue("SELECT COUNT(*) FROM movements WHERE DATE(movement_date) = CURDATE() AND status = 'APLICADO'");
    }

    /** @return Movement[] */
    public function recent(int $limit = 8): array
    {
        $limit = max(1, $limit);
        return $this->mapAll($this->fetchAll('SELECT ' . self::SELECT . ' ' . self::FROM . " ORDER BY m.movement_date DESC, m.id DESC LIMIT {$limit}"));
    }

    /** Totales por tipo en los últimos N días (para la gráfica del tablero). */
    public function totalsByDay(int $days = 14): array
    {
        $days = max(1, $days);
        return $this->fetchAll(
            "SELECT DATE(m.movement_date) AS day, m.type, COUNT(*) AS total
             FROM movements m
             WHERE m.status = 'APLICADO' AND m.movement_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
             GROUP BY DATE(m.movement_date), m.type
             ORDER BY day",
            [$days - 1]
        );
    }

    /**
     * Kárdex: entradas y salidas de un producto (opcionalmente en un almacén).
     */
    public function kardex(int $productId, ?int $warehouseId, ?string $from, ?string $to): array
    {
        $sql = "SELECT m.id, m.folio, m.type, m.movement_date, m.reference, d.quantity, d.unit_cost,
                       ws.name AS source_name, wt.name AS target_name, m.source_warehouse_id, m.target_warehouse_id, u.name AS user_name
                FROM movement_details d
                JOIN movements m ON m.id = d.movement_id
                LEFT JOIN warehouses ws ON ws.id = m.source_warehouse_id
                LEFT JOIN warehouses wt ON wt.id = m.target_warehouse_id
                JOIN users u ON u.id = m.user_id
                WHERE d.product_id = ? AND m.status = 'APLICADO'";
        $params = [$productId];
        if ($warehouseId) {
            $sql .= ' AND (m.source_warehouse_id = ? OR m.target_warehouse_id = ?)';
            $params[] = $warehouseId;
            $params[] = $warehouseId;
        }
        if ($to) {
            $sql .= ' AND m.movement_date <= ?';
            $params[] = date('Y-m-d 23:59:59', strtotime($to));
        }
        $sql .= ' ORDER BY m.movement_date ASC, m.id ASC';
        $rows = $this->fetchAll($sql, $params);

        // Saldo acumulado; las filas anteriores a $from solo suman al saldo inicial.
        $balance = 0.0;
        $initial = 0.0;
        $result = [];
        $fromTs = $from ? strtotime(date('Y-m-d 00:00:00', strtotime($from))) : null;
        foreach ($rows as $r) {
            $qty = (float) $r['quantity'];
            $in = 0.0;
            $out = 0.0;
            if ($r['type'] === Movement::ENTRADA) {
                $in = $qty;
            } elseif ($r['type'] === Movement::SALIDA) {
                $out = $qty;
            } elseif ($warehouseId) {
                // Transferencia: entra o sale según el almacén consultado.
                (int) $r['target_warehouse_id'] === $warehouseId ? $in = $qty : $out = $qty;
            } else {
                // Sin almacén, una transferencia no cambia la existencia total.
                $in = $qty;
                $out = $qty;
            }
            $balance += $in - $out;
            if ($fromTs !== null && strtotime($r['movement_date']) < $fromTs) {
                $initial = $balance;
                continue;
            }
            $result[] = $r + ['in' => $in, 'out' => $out, 'balance' => $balance];
        }
        return ['initial' => $initial, 'rows' => $result, 'final' => $balance];
    }
}
