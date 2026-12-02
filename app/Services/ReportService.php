<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Exceptions\ValidationException;
use App\DAO\CategoryDAO;
use App\DAO\MovementDAO;
use App\DAO\ProductDAO;
use App\DAO\StockDAO;
use App\DAO\WarehouseDAO;

/**
 * Construye informes dinámicos (según filtros) con una estructura común
 * que se muestra en pantalla o se exporta a Excel, PDF y CSV.
 */
final class ReportService
{
    public const TYPES = [
        'existencias' => 'Existencias por almacén',
        'movimientos' => 'Movimientos de inventario',
        'kardex'      => 'Kárdex de producto',
        'productos'   => 'Catálogo de productos',
    ];

    public function build(string $type, array $filters): array
    {
        return match ($type) {
            'existencias' => $this->stock($filters),
            'movimientos' => $this->movements($filters),
            'kardex'      => $this->kardex($filters),
            'productos'   => $this->products($filters),
            default       => throw new ValidationException(['type' => 'Tipo de reporte no válido.']),
        };
    }

    private function stock(array $f): array
    {
        $rows = (new StockDAO())->report([
            'warehouse_id' => (int) ($f['warehouse_id'] ?? 0),
            'category_id'  => (int) ($f['category_id'] ?? 0),
            'q'            => trim((string) ($f['q'] ?? '')),
            'low_stock'    => !empty($f['low_stock']),
            'hide_zero'    => !empty($f['hide_zero']),
        ]);
        return [
            'title'   => self::TYPES['existencias'],
            'filters' => $this->describe($f),
            'columns' => [
                'warehouse' => ['Almacén', 'text'],
                'sku'       => ['SKU', 'text'],
                'product'   => ['Producto', 'text'],
                'category'  => ['Categoría', 'text'],
                'unit'      => ['Unidad', 'text'],
                'quantity'  => ['Existencia', 'number'],
                'min_stock' => ['Mínimo', 'number'],
                'cost'      => ['Costo', 'money'],
                'value'     => ['Valor', 'money'],
            ],
            'rows'   => $rows,
            'totals' => [
                'warehouse' => 'TOTAL',
                'quantity'  => array_sum(array_map('floatval', array_column($rows, 'quantity'))),
                'value'     => array_sum(array_map('floatval', array_column($rows, 'value'))),
            ],
        ];
    }

    private function movements(array $f): array
    {
        $list = (new MovementDAO())->listAll([
            'type'         => (string) ($f['type'] ?? ''),
            'status'       => (string) ($f['status'] ?? ''),
            'warehouse_id' => (int) ($f['warehouse_id'] ?? 0),
            'date_from'    => (string) ($f['date_from'] ?? ''),
            'date_to'      => (string) ($f['date_to'] ?? ''),
            'q'            => trim((string) ($f['q'] ?? '')),
        ]);
        $rows = array_map(static fn ($m) => [
            'folio'     => $m->folio,
            'date'      => $m->movementDate,
            'type'      => $m->type,
            'source'    => $m->sourceWarehouseName ?? '—',
            'target'    => $m->targetWarehouseName ?? '—',
            'reference' => $m->reference,
            'items'     => $m->itemsCount,
            'quantity'  => $m->totalQuantity,
            'total'     => $m->totalCost,
            'status'    => $m->status,
            'user'      => $m->userName,
        ], $list);

        return [
            'title'   => self::TYPES['movimientos'],
            'filters' => $this->describe($f),
            'columns' => [
                'folio'     => ['Folio', 'text'],
                'date'      => ['Fecha', 'date'],
                'type'      => ['Tipo', 'text'],
                'source'    => ['Origen', 'text'],
                'target'    => ['Destino', 'text'],
                'reference' => ['Referencia', 'text'],
                'quantity'  => ['Unidades', 'number'],
                'total'     => ['Importe', 'money'],
                'status'    => ['Estado', 'text'],
                'user'      => ['Usuario', 'text'],
            ],
            'rows'   => $rows,
            'totals' => [
                'folio'    => 'TOTAL (' . count($rows) . ')',
                'quantity' => array_sum(array_column($rows, 'quantity')),
                'total'    => array_sum(array_column($rows, 'total')),
            ],
        ];
    }

    private function kardex(array $f): array
    {
        $productId = (int) ($f['product_id'] ?? 0);
        $product = $productId ? (new ProductDAO())->findById($productId) : null;
        if (!$product) {
            throw new ValidationException(['product_id' => 'Selecciona un producto para generar el kárdex.']);
        }
        $warehouseId = (int) ($f['warehouse_id'] ?? 0) ?: null;
        $data = (new MovementDAO())->kardex(
            $productId,
            $warehouseId,
            ($f['date_from'] ?? '') ?: null,
            ($f['date_to'] ?? '') ?: null
        );

        $rows = [[
            'date' => '', 'folio' => '', 'type' => 'SALDO INICIAL', 'detail' => '', 'reference' => '',
            'in' => '', 'out' => '', 'balance' => $data['initial'],
        ]];
        foreach ($data['rows'] as $r) {
            $detail = match ($r['type']) {
                'ENTRADA' => 'A ' . $r['target_name'],
                'SALIDA'  => 'De ' . $r['source_name'],
                default   => $r['source_name'] . ' → ' . $r['target_name'],
            };
            $rows[] = [
                'date'      => $r['movement_date'],
                'folio'     => $r['folio'],
                'type'      => $r['type'],
                'detail'    => $detail,
                'reference' => $r['reference'],
                'in'        => $r['in'],
                'out'       => $r['out'],
                'balance'   => $r['balance'],
            ];
        }

        return [
            'title'   => self::TYPES['kardex'] . ': ' . $product->sku . ' ' . $product->name,
            'filters' => $this->describe($f),
            'columns' => [
                'date'      => ['Fecha', 'date'],
                'folio'     => ['Folio', 'text'],
                'type'      => ['Tipo', 'text'],
                'detail'    => ['Almacén', 'text'],
                'reference' => ['Referencia', 'text'],
                'in'        => ['Entradas', 'number'],
                'out'       => ['Salidas', 'number'],
                'balance'   => ['Saldo', 'number'],
            ],
            'rows'   => $rows,
            'totals' => [
                'date'    => 'TOTALES',
                'in'      => array_sum(array_column($data['rows'], 'in')),
                'out'     => array_sum(array_column($data['rows'], 'out')),
                'balance' => $data['final'],
            ],
        ];
    }

    private function products(array $f): array
    {
        $result = (new ProductDAO())->search([
            'q'           => trim((string) ($f['q'] ?? '')),
            'category_id' => (int) ($f['category_id'] ?? 0),
            'low_stock'   => !empty($f['low_stock']),
        ], 1, 100000);
        $rows = array_map(static fn ($p) => [
            'sku'      => $p->sku,
            'name'     => $p->name,
            'category' => $p->categoryName,
            'unit'     => $p->unit,
            'cost'     => $p->cost,
            'price'    => $p->price,
            'min'      => $p->minStock,
            'stock'    => $p->stock,
            'status'   => $p->active ? 'Activo' : 'Inactivo',
        ], $result['data']);

        return [
            'title'   => self::TYPES['productos'],
            'filters' => $this->describe($f),
            'columns' => [
                'sku'      => ['SKU', 'text'],
                'name'     => ['Producto', 'text'],
                'category' => ['Categoría', 'text'],
                'unit'     => ['Unidad', 'text'],
                'cost'     => ['Costo', 'money'],
                'price'    => ['Precio', 'money'],
                'min'      => ['Mínimo', 'number'],
                'stock'    => ['Existencia', 'number'],
                'status'   => ['Estado', 'text'],
            ],
            'rows'   => $rows,
            'totals' => ['sku' => 'TOTAL (' . count($rows) . ')', 'stock' => array_sum(array_column($rows, 'stock'))],
        ];
    }

    /** Descripción legible de los filtros aplicados (aparece en el encabezado del informe). */
    private function describe(array $f): array
    {
        $out = [];
        if (!empty($f['warehouse_id'])) {
            $out['Almacén'] = (new WarehouseDAO())->findById((int) $f['warehouse_id'])?->name;
        }
        if (!empty($f['category_id'])) {
            $out['Categoría'] = (new CategoryDAO())->findById((int) $f['category_id'])?->name;
        }
        if (!empty($f['type'])) {
            $out['Tipo'] = $f['type'];
        }
        if (!empty($f['status'])) {
            $out['Estado'] = $f['status'];
        }
        if (!empty($f['date_from'])) {
            $out['Desde'] = format_date((string) $f['date_from'], false);
        }
        if (!empty($f['date_to'])) {
            $out['Hasta'] = format_date((string) $f['date_to'], false);
        }
        if (!empty($f['q'])) {
            $out['Búsqueda'] = $f['q'];
        }
        if (!empty($f['low_stock'])) {
            $out['Solo'] = 'existencia baja';
        }
        return $out;
    }
}
