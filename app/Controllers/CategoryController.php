<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Exceptions\BusinessException;
use App\Core\Exceptions\HttpException;
use App\DAO\CategoryDAO;
use App\Models\Category;

final class CategoryController extends Controller
{
    private const LABELS = ['name' => 'nombre', 'description' => 'descripción'];

    public function index(): void
    {
        $this->view('categories/index', ['title' => 'Categorías']);
    }

    public function list(): void
    {
        $p = $this->listParams();
        $this->json((new CategoryDAO())->search($p['q'], $p['page'], $p['per_page']));
    }

    public function show(string $id): void
    {
        $this->json($this->find((int) $id));
    }

    public function store(): void
    {
        $data = $this->validate($this->request->all(), [
            'name'        => 'required|min:2|max:100|unique:categories,name',
            'description' => 'nullable|max:255',
        ], self::LABELS);
        $data['active'] = $this->request->bool('active') ? 1 : 0;

        $dao = new CategoryDAO();
        $id = $dao->insert($data);
        $this->json(['message' => 'Categoría creada correctamente.', 'data' => $dao->findById($id)], 201);
    }

    public function update(string $id): void
    {
        $category = $this->find((int) $id);
        $data = $this->validate($this->request->all(), [
            'name'        => "required|min:2|max:100|unique:categories,name,{$category->id}",
            'description' => 'nullable|max:255',
        ], self::LABELS);
        $data['active'] = $this->request->bool('active') ? 1 : 0;

        $dao = new CategoryDAO();
        $dao->update($category->id, $data);
        $this->json(['message' => 'Categoría actualizada correctamente.', 'data' => $dao->findById($category->id)]);
    }

    public function destroy(string $id): void
    {
        $category = $this->find((int) $id);
        $dao = new CategoryDAO();
        if ($dao->hasProducts($category->id)) {
            throw new BusinessException('No se puede eliminar: la categoría tiene productos. Puedes desactivarla.');
        }
        $dao->delete($category->id);
        $this->json(['message' => 'Categoría eliminada.']);
    }

    private function find(int $id): Category
    {
        $category = (new CategoryDAO())->findById($id);
        if (!$category) {
            throw new HttpException(404, 'La categoría no existe.');
        }
        return $category;
    }
}
