<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Exceptions\BusinessException;
use App\Core\Exceptions\HttpException;
use App\DAO\WarehouseDAO;
use App\Models\Warehouse;

final class WarehouseController extends Controller
{
    private const LABELS = ['code' => 'clave', 'name' => 'nombre', 'address' => 'dirección', 'manager' => 'responsable'];

    public function index(): void
    {
        $this->view('warehouses/index', ['title' => 'Almacenes']);
    }

    public function list(): void
    {
        $p = $this->listParams();
        $this->json((new WarehouseDAO())->search($p['q'], $p['page'], $p['per_page']));
    }

    public function show(string $id): void
    {
        $this->json($this->find((int) $id));
    }

    public function store(): void
    {
        $data = $this->validate($this->request->all(), $this->rules(), self::LABELS);
        $data['code'] = mb_strtoupper($data['code']);
        $data['active'] = $this->request->bool('active') ? 1 : 0;

        $dao = new WarehouseDAO();
        $id = $dao->insert($data);
        $this->json(['message' => 'Almacén creado correctamente.', 'data' => $dao->findById($id)], 201);
    }

    public function update(string $id): void
    {
        $warehouse = $this->find((int) $id);
        $data = $this->validate($this->request->all(), $this->rules($warehouse->id), self::LABELS);
        $data['code'] = mb_strtoupper($data['code']);
        $data['active'] = $this->request->bool('active') ? 1 : 0;

        $dao = new WarehouseDAO();
        $dao->update($warehouse->id, $data);
        $this->json(['message' => 'Almacén actualizado correctamente.', 'data' => $dao->findById($warehouse->id)]);
    }

    public function destroy(string $id): void
    {
        $warehouse = $this->find((int) $id);
        $dao = new WarehouseDAO();
        if ($dao->isInUse($warehouse->id)) {
            throw new BusinessException('No se puede eliminar: el almacén tiene existencias o movimientos. Puedes desactivarlo.');
        }
        $dao->delete($warehouse->id);
        $this->json(['message' => 'Almacén eliminado.']);
    }

    private function rules(?int $exceptId = null): array
    {
        return [
            'code'    => ['required', 'max:20', 'regex:/^[A-Za-z0-9\-_]+$/', 'unique:warehouses,code' . ($exceptId ? ",{$exceptId}" : '')],
            'name'    => 'required|min:3|max:100',
            'address' => 'nullable|max:255',
            'manager' => 'nullable|max:120',
        ];
    }

    private function find(int $id): Warehouse
    {
        $warehouse = (new WarehouseDAO())->findById($id);
        if (!$warehouse) {
            throw new HttpException(404, 'El almacén no existe.');
        }
        return $warehouse;
    }
}
