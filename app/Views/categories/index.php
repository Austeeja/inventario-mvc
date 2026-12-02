<?php use App\Core\View; ?>
<div class="page-toolbar">
    <form id="filters" class="filter-bar" role="search">
        <?= View::partial('partials/list_filters', ['placeholder' => 'Buscar categoría…']) ?>
    </form>
    <?php if (can('categorias.crear')): ?>
        <button class="btn btn-primary" data-action="new"><i class="bi bi-plus-lg me-1"></i>Nueva categoría</button>
    <?php endif; ?>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Nombre</th><th>Descripción</th><th class="text-center">Productos</th><th>Estado</th><th class="table-actions">Acciones</th></tr></thead>
            <tbody id="rows"></tbody>
        </table>
    </div>
    <div class="card-footer bg-transparent" id="pagination"></div>
</div>

<div class="modal fade" id="formModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" novalidate>
            <div class="modal-header"><h5 class="modal-title">Categoría</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <div class="modal-body">
                <div class="alert alert-danger d-none" data-form-alert></div>
                <div class="mb-3">
                    <label class="form-label" for="c-name">Nombre *</label>
                    <input class="form-control" id="c-name" name="name" maxlength="100" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="c-desc">Descripción</label>
                    <textarea class="form-control" id="c-desc" name="description" rows="2" maxlength="255"></textarea>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="c-active" name="active">
                    <label class="form-check-label" for="c-active">Activa</label>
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
    const canEdit = <?= json_encode(can('categorias.editar')) ?>;
    const canDelete = <?= json_encode(can('categorias.eliminar')) ?>;
    const h = App.escapeHtml;
    new App.CrudPage({
        endpoint: 'api/categorias', tbody: '#rows', filters: '#filters', modal: '#formModal', columns: 5,
        titleNew: 'Nueva categoría', titleEdit: 'Editar categoría',
        renderRow: c => `<tr>
            <td class="fw-semibold">${h(c.name)}</td>
            <td class="text-body-secondary">${h(c.description || '')}</td>
            <td class="text-center"><span class="badge text-bg-light border">${c.products_count}</span></td>
            <td>${App.activeBadge(c.active)}</td>
            <td class="table-actions">${App.rowActions(c.id, { edit: canEdit, remove: canDelete })}</td>
        </tr>`,
        deleteMessage: c => `¿Eliminar la categoría <b>${h(c.name)}</b>?`,
    });
});
</script>
