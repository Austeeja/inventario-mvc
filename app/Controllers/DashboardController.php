<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\DAO\MovementDAO;
use App\DAO\ProductDAO;
use App\DAO\UserDAO;
use App\DAO\WarehouseDAO;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $data = ['title' => 'Tablero'];
        if (can('dashboard.ver')) {
            $products = new ProductDAO();
            $movements = new MovementDAO();
            $data += [
                'stats' => [
                    'products'   => $products->countActive(),
                    'warehouses' => (new WarehouseDAO())->countActive(),
                    'lowStock'   => $products->countLowStock(),
                    'today'      => $movements->countToday(),
                    'value'      => $products->inventoryValue(),
                    'users'      => (new UserDAO())->countActive(),
                ],
                'lowStock' => $products->lowStock(8),
                'recent'   => $movements->recent(8),
            ];
        }
        $this->view('dashboard/index', $data);
    }

    /** Datos de la gráfica de movimientos de los últimos 14 días (Fetch). */
    public function chart(): void
    {
        $days = 14;
        $labels = [];
        $series = ['ENTRADA' => [], 'SALIDA' => [], 'TRANSFERENCIA' => []];
        for ($i = $days - 1; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime("-{$i} days"));
            $labels[$day] = date('d/m', strtotime($day));
            foreach ($series as $type => $_) {
                $series[$type][$day] = 0;
            }
        }
        foreach ((new MovementDAO())->totalsByDay($days) as $row) {
            if (isset($series[$row['type']][$row['day']])) {
                $series[$row['type']][$row['day']] = (int) $row['total'];
            }
        }
        $this->json([
            'labels' => array_values($labels),
            'series' => array_map('array_values', $series),
        ]);
    }
}
