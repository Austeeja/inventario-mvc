<?php
use App\Core\View;

/** @var App\Models\Category[] $categories */
/** @var array $units */
ob_start(); ?>
<select name="category_id" class="form-select w-auto" aria-label="Categoría">
    <option value="">Todas las categorías</option>
    <?php foreach ($categories as $c): ?>
        <option value="<?= $c->id ?>"><?= e($c->name) ?></option>
    <?php endforeach; ?>
</select>
<select name="active" class="form-select w-auto" aria-label="Estado">
    <option value="">Todos</option>
    <option value="1">Activos</option>
    <option value="0">Inactivos</option>
</select>
<div class="form-check form-switch ms-1 align-self-center">
    <input class="form-check-input" type="checkbox" role="switch" id="f-low" name="low_stock">
    <label class="form-check-label" for="f-low">Existencia baja</label>
</div>
<?php $extra = ob_get_clean(); ?>

<div class="page-toolbar">
    <form id="filters" class="filter-bar" role="search">
        <?= View::partial('partials/list_filters', ['placeholder' => 'SKU, nombre o categoría…', 'extra' => $extra]) ?>
    </form>
    <?php if (can('productos.crear')): ?>
        <button class="btn btn-primary" data-action="new"><i class="bi bi-plus-lg me-1"></i>Nuevo producto</button>
    <?php endif; ?>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>SKU</th><th>Producto</th><th>Categoría</th><th class="text-end">Costo</th><th class="text-end">Precio</th><th class="text-end">Existencia</th><th>Estado</th><th class="table-actions">Acciones</th></tr></thead>
            <tbody id="rows"></tbody>
        </table>
    </div>
    <div class="card-footer bg-transparent" id="pagination"></div>
</div>

<!-- Alta / edición -->
<div class="modal fade" id="formModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" novalidate>
            <div class="modal-header"><h5 class="modal-title">Producto</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <div class="modal-body">
                <div class="alert alert-danger d-none" data-form-alert></div>
                <div class="row g-3">
                    <div class="col-sm-4">
                        <label class="form-label" for="p-sku">SKU *</label>
                        <input class="form-control text-uppercase" id="p-sku" name="sku" maxlength="40" required>
                    </div>
                    <div class="col-sm-8">
                        <label class="form-label" for="p-name">Nombre *</label>
                        <input class="form-control" id="p-name" name="name" maxlength="150" required>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="p-cat">Categoría *</label>
                        <select class="form-select" id="p-cat" name="category_id" required>
                            <option value="">Selecciona…</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c->id ?>"><?= e($c->name) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="p-unit">Unidad *</label>
                        <select class="form-select" id="p-unit" name="unit" required>
                            <?php foreach ($units as $code => $label): ?>
                                <option value="<?= e($code) ?>"><?= e($code . ' - ' . $label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label" for="p-cost">Costo *</label>
                        <div class="input-group"><span class="input-group-text">$</span><input class="form-control" id="p-cost" name="cost" type="number" min="0" step="0.01" required></div>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label" for="p-price">Precio de venta *</label>
                        <div class="input-group"><span class="input-group-text">$</span><input class="form-control" id="p-price" name="price" type="number" min="0" step="0.01" required></div>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label" for="p-min">Existencia mínima *</label>
                        <input class="form-control" id="p-min" name="min_stock" type="number" min="0" step="0.01" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="p-desc">Descripción</label>
                        <textarea class="form-control" id="p-desc" name="description" rows="2"></textarea>
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="p-active" name="active">
                            <label class="form-check-label" for="p-active">Activo</label>
                        </div>
                        <div class="form-text">La existencia no se captura aquí: se modifica únicamente con movimientos (entradas, salidas y transferencias).</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Guardar</button>
            </div>
        </form>
    </div>
</div>

<!-- Existencias por almacén -->
<div class="modal fade" id="stockModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Existencias</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <div class="modal-body" id="stockBody"></div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const canEdit = <?= json_encode(can('productos.editar')) ?>;
    const canDelete = <?= json_encode(can('productos.eliminar')) ?>;
    const h = App.escapeHtml;
    const stockModal = new bootstrap.Modal('#stockModal');

    new App.CrudPage({
        endpoint: 'api/productos', tbody: '#rows', filters: '#filters', modal: '#formModal', columns: 8,
        titleNew: 'Nuevo producto', titleEdit: 'Editar producto',
        defaults: { active: true, unit: 'PZA', cost: 0, price: 0, min_stock: 0 },
        renderRow: p => {
            const low = Number(p.stock) <= Number(p.min_stock);
            return `<tr>
                <td class="text-mono">${h(p.sku)}</td>
                <td><div class="fw-semibold">${h(p.name)}</div><small class="text-body-secondary">${h(p.unit)}</small></td>
                <td>${h(p.category_name)}</td>
                <td class="text-end">${App.money(p.cost)}</td>
                <td class="text-end">${App.money(p.price)}</td>
                <td class="text-end">
                    <span class="${low ? 'text-danger fw-bold' : ''}" title="Mínimo: ${App.qty(p.min_stock)}">${App.qty(p.stock)}</span>
                    ${low ? '<i class="bi bi-exclamation-triangle-fill text-warning ms-1" title="Existencia baja"></i>' : ''}
                </td>
                <td>${App.activeBadge(p.active)}</td>
                <td class="table-actions">${App.rowActions(p.id, {
                    edit: canEdit, remove: canDelete,
                    extra: `<button class="btn btn-outline-secondary" data-action="stock" data-id="${p.id}" title="Existencias por almacén"><i class="bi bi-boxes"></i></button>`,
                })}</td>
            </tr>`;
        },
        deleteMessage: p => `¿Eliminar el producto <b>${h(p.sku)} – ${h(p.name)}</b>?`,
        onAction: async (action, item) => {
            if (action !== 'stock') return;
            const body = document.getElementById('stockBody');
            body.innerHTML = '<div class="text-center py-3"><span class="spinner-border"></span></div>';
            stockModal.show();
            try {
                const res = await App.api(`api/productos/${item.id}/existencias`);
                const total = res.stock.reduce((s, r) => s + Number(r.quantity), 0);
                body.innerHTML = `<p class="mb-2"><b>${h(res.product.sku)}</b> ${h(res.product.name)}</p>
                    <table class="table table-sm mb-0"><thead><tr><th>Almacén</th><th class="text-end">Existencia</th></tr></thead><tbody>
                    ${res.stock.map(r => `<tr><td>${h(r.code)} – ${h(r.warehouse_name)}</td><td class="text-end">${App.qty(r.quantity)} ${h(res.product.unit)}</td></tr>`).join('')}
                    </tbody><tfoot><tr class="fw-bold"><td>Total</td><td class="text-end">${App.qty(total)} ${h(res.product.unit)}</td></tr></tfoot></table>`;
            } catch (e) {
                body.innerHTML = `<div class="text-danger">${h(e.message)}</div>`;
            }
        },
    });
});
</script>
