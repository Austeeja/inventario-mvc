<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Exceptions\BusinessException;
use App\Core\Exceptions\HttpException;
use App\DAO\CategoryDAO;
use App\DAO\ProductDAO;
use App\DAO\StockDAO;
use App\Models\Product;

final class ProductController extends Controller
{
    public const UNITS = ['PZA' => 'Pieza', 'CJA' => 'Caja', 'PAQ' => 'Paquete', 'JGO' => 'Juego', 'KG' => 'Kilogramo', 'LT' => 'Litro', 'MT' => 'Metro'];

    private const LABELS = [
        'category_id' => 'categoría', 'sku' => 'SKU', 'name' => 'nombre', 'description' => 'descripción',
        'unit' => 'unidad', 'cost' => 'costo', 'price' => 'precio', 'min_stock' => 'existencia mínima',
    ];

    public function index(): void
    {
        $this->view('products/index', [
            'title'      => 'Productos',
            'categories' => (new CategoryDAO())->allActive(),
            'units'      => self::UNITS,
        ]);
    }

    public function list(): void
    {
        $p = $this->listParams();
        $filters = [
            'q'           => $p['q'],
            'category_id' => $this->request->int('category_id'),
            'low_stock'   => $this->request->bool('low_stock'),
            'active'      => $this->request->string('active'),
        ];
        $this->json((new ProductDAO())->search($filters, $p['page'], $p['per_page']));
    }

    public function show(string $id): void
    {
        $this->json($this->find((int) $id));
    }

    public function stock(string $id): void
    {
        $product = $this->find((int) $id);
        $this->json(['product' => $product, 'stock' => (new StockDAO())->byProduct($product->id)]);
    }

    public function store(): void
    {
        $data = $this->validate($this->request->all(), $this->rules(), self::LABELS);
        $data['sku'] = mb_strtoupper($data['sku']);
        $data['active'] = $this->request->bool('active') ? 1 : 0;

        $dao = new ProductDAO();
        $id = $dao->insert($data);
        $this->json(['message' => 'Producto creado correctamente.', 'data' => $dao->findById($id)], 201);
    }

    public function update(string $id): void
    {
        $product = $this->find((int) $id);
        $data = $this->validate($this->request->all(), $this->rules($product->id), self::LABELS);
        $data['sku'] = mb_strtoupper($data['sku']);
        $data['active'] = $this->request->bool('active') ? 1 : 0;

        $dao = new ProductDAO();
        $dao->update($product->id, $data);
        $this->json(['message' => 'Producto actualizado correctamente.', 'data' => $dao->findById($product->id)]);
    }

    public function destroy(string $id): void
    {
        $product = $this->find((int) $id);
        $dao = new ProductDAO();
        if ($dao->hasMovements($product->id)) {
            throw new BusinessException('No se puede eliminar: el producto tiene movimientos registrados. Puedes desactivarlo.');
        }
        $dao->delete($product->id);
        $this->json(['message' => 'Producto eliminado.']);
    }

    private function rules(?int $exceptId = null): array
    {
        return [
            'category_id' => 'required|integer|exists:categories,id',
            'sku'         => ['required', 'max:40', 'regex:/^[A-Za-z0-9\-_.]+$/', 'unique:products,sku' . ($exceptId ? ",{$exceptId}" : '')],
            'name'        => 'required|min:2|max:150',
            'description' => 'nullable|max:2000',
            'unit'        => 'required|in:' . implode(',', array_keys(self::UNITS)),
            'cost'        => 'required|numeric|gte:0',
            'price'       => 'required|numeric|gte:0',
            'min_stock'   => 'required|numeric|gte:0',
        ];
    }

    private function find(int $id): Product
    {
        $product = (new ProductDAO())->findById($id);
        if (!$product) {
            throw new HttpException(404, 'El producto no existe.');
        }
        return $product;
    }
}
