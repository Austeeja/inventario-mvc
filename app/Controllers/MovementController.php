<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Exceptions\HttpException;
use App\DAO\MovementDAO;
use App\DAO\ProductDAO;
use App\DAO\WarehouseDAO;
use App\Models\Movement;
use App\Services\MovementService;

final class MovementController extends Controller
{
    public function index(): void
    {
        $this->view('movements/index', [
            'title'      => 'Movimientos',
            'warehouses' => (new WarehouseDAO())->all(),
        ]);
    }

    public function list(): void
    {
        $p = $this->listParams();
        $filters = [
            'q'            => $p['q'],
            'type'         => $this->request->string('type'),
            'status'       => $this->request->string('status'),
            'warehouse_id' => $this->request->int('warehouse_id'),
            'date_from'    => $this->request->string('date_from'),
            'date_to'      => $this->request->string('date_to'),
        ];
        $this->json((new MovementDAO())->search($filters, $p['page'], $p['per_page']));
    }

    public function create(string $type): void
    {
        $type = strtoupper($type);
        $this->authorize('movimientos.' . strtolower($type));
        $this->view('movements/create', [
            'title'      => match ($type) {
                Movement::ENTRADA => 'Nueva entrada',
                Movement::SALIDA  => 'Nueva salida',
                default           => 'Nueva transferencia',
            },
            'type'       => $type,
            'warehouses' => (new WarehouseDAO())->allActive(),
        ]);
    }

    public function show(string $id): void
    {
        $movement = (new MovementDAO())->findById((int) $id);
        if (!$movement) {
            throw new HttpException(404, 'El movimiento no existe.');
        }
        $this->view('movements/show', ['title' => 'Movimiento ' . $movement->folio, 'movement' => $movement]);
    }

    /** Productos activos con existencia en el almacén indicado (para capturar partidas). */
    public function products(): void
    {
        if (!Auth::can('movimientos.entrada') && !Auth::can('movimientos.salida') && !Auth::can('movimientos.transferencia')) {
            throw new HttpException(403, 'No tienes permiso para registrar movimientos.');
        }
        $warehouseId = $this->request->int('warehouse_id') ?: null;
        $this->json(['data' => (new ProductDAO())->listForWarehouse($warehouseId)]);
    }

    public function store(): void
    {
        $type = strtoupper($this->request->string('type'));
        if (!in_array($type, Movement::TYPES, true)) {
            throw new HttpException(422, 'Tipo de movimiento no válido.');
        }
        $this->authorize('movimientos.' . strtolower($type));

        $items = $this->request->input('items', []);
        $movement = (new MovementService())->register(
            [
                'type'                => $type,
                'source_warehouse_id' => $this->request->int('source_warehouse_id'),
                'target_warehouse_id' => $this->request->int('target_warehouse_id'),
                'reference'           => $this->request->string('reference'),
                'notes'               => $this->request->string('notes'),
                'movement_date'       => $this->request->string('movement_date'),
            ],
            is_array($items) ? $items : [],
            (int) Auth::id()
        );

        flash('success', "Movimiento {$movement->folio} registrado correctamente.");
        $this->json([
            'message'  => "Movimiento {$movement->folio} registrado correctamente.",
            'data'     => $movement,
            'redirect' => url('movimientos/' . $movement->id),
        ], 201);
    }

    public function cancel(string $id): void
    {
        $movement = (new MovementService())->cancel((int) $id, (int) Auth::id(), $this->request->string('reason'));
        $this->json(['message' => "Movimiento {$movement->folio} cancelado; las existencias se revirtieron.", 'data' => $movement]);
    }
}
