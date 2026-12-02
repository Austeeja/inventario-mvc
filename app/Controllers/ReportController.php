<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Exceptions\HttpException;
use App\DAO\CategoryDAO;
use App\DAO\ProductDAO;
use App\DAO\WarehouseDAO;
use App\Helpers\Exporter;
use App\Services\ReportService;

final class ReportController extends Controller
{
    private const FILTER_KEYS = ['q', 'warehouse_id', 'category_id', 'product_id', 'type', 'status', 'date_from', 'date_to', 'low_stock', 'hide_zero'];

    public function index(): void
    {
        $this->view('reports/index', [
            'title'      => 'Reportes',
            'types'      => ReportService::TYPES,
            'warehouses' => (new WarehouseDAO())->all(),
            'categories' => (new CategoryDAO())->allActive(),
            'products'   => (new ProductDAO())->search([], 1, 100000)['data'],
        ]);
    }

    /** Vista previa en JSON (Fetch). */
    public function preview(string $type): void
    {
        $this->assertType($type);
        $report = (new ReportService())->build($type, $this->request->only(self::FILTER_KEYS));
        $this->json($report);
    }

    public function export(string $type, string $format): void
    {
        $this->assertType($type);
        $report = (new ReportService())->build($type, $this->request->only(self::FILTER_KEYS));
        Exporter::download($report, $format);
    }

    private function assertType(string $type): void
    {
        if (!array_key_exists($type, ReportService::TYPES)) {
            throw new HttpException(404, 'El reporte solicitado no existe.');
        }
    }
}
