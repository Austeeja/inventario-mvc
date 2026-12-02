<?php use App\Core\View; ?>
<div class="page-toolbar">
    <form id="filters" class="filter-bar" role="search">
        <?= View::partial('partials/list_filters', ['placeholder' => 'Buscar almacén…']) ?>
    </form>
    <?php if (can('almacenes.crear')): ?>
        <button class="btn btn-primary" data-action="new"><i class="bi bi-plus-lg me-1"></i>Nuevo almacén</button>
    <?php endif; ?>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Clave</th><th>Nombre</th><th>Dirección</th><th>Responsable</th><th class="text-end">Productos</th><th class="text-end">Unidades</th><th>Estado</th><th class="table-actions">Acciones</th></tr></thead>
            <tbody id="rows"></tbody>
        </table>
    </div>
    <div class="card-footer bg-transparent" id="pagination"></div>
</div>

<div class="modal fade" id="formModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" novalidate>
            <div class="modal-header"><h5 class="modal-title">Almacén</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <div class="modal-body">
                <div class="alert alert-danger d-none" data-form-alert></div>
                <div class="row g-3">
                    <div class="col-sm-4">
                        <label class="form-label" for="w-code">Clave *</label>
                        <input class="form-control text-uppercase" id="w-code" name="code" maxlength="20" required placeholder="ALM-01">
                    </div>
                    <div class="col-sm-8">
                        <label class="form-label" for="w-name">Nombre *</label>
                        <input class="form-control" id="w-name" name="name" maxlength="100" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="w-address">Dirección</label>
                        <input class="form-control" id="w-address" name="address" maxlength="255">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="w-manager">Responsable</label>
                        <input class="form-control" id="w-manager" name="manager" maxlength="120">
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="w-active" name="active">
                            <label class="form-check-label" for="w-active">Activo</label>
                        </div>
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

<script>
document.addEventListener('DOMContentLoaded', () => {
    const canEdit = <?= json_encode(can('almacenes.editar')) ?>;
    const canDelete = <?= json_encode(can('almacenes.eliminar')) ?>;
    const h = App.escapeHtml;
    new App.CrudPage({
        endpoint: 'api/almacenes', tbody: '#rows', filters: '#filters', modal: '#formModal', columns: 8,
        titleNew: 'Nuevo almacén', titleEdit: 'Editar almacén',
        renderRow: w => `<tr>
            <td class="text-mono">${h(w.code)}</td>
            <td class="fw-semibold">${h(w.name)}</td>
            <td class="text-body-secondary small">${h(w.address || '')}</td>
            <td>${h(w.manager || '')}</td>
            <td class="text-end">${w.products_count}</td>
            <td class="text-end">${App.qty(w.total_units)}</td>
            <td>${App.activeBadge(w.active)}</td>
            <td class="table-actions">${App.rowActions(w.id, { edit: canEdit, remove: canDelete })}</td>
        </tr>`,
        deleteMessage: w => `¿Eliminar el almacén <b>${h(w.name)}</b>?`,
    });
});
</script>
