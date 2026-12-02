<?php
use App\Core\View;

/** @var array<string, App\Models\Permission[]> $permissions */
?>
<div class="page-toolbar">
    <form id="filters" class="filter-bar" role="search">
        <?= View::partial('partials/list_filters', ['placeholder' => 'Buscar rol…']) ?>
    </form>
    <?php if (can('roles.crear')): ?>
        <button class="btn btn-primary" data-action="new"><i class="bi bi-plus-lg me-1"></i>Nuevo rol</button>
    <?php endif; ?>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Rol</th><th>Descripción</th><th class="text-center">Usuarios</th><th class="text-center">Permisos</th><th class="table-actions">Acciones</th></tr></thead>
            <tbody id="rows"></tbody>
        </table>
    </div>
    <div class="card-footer bg-transparent" id="pagination"></div>
</div>

<div class="modal fade" id="formModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <form class="modal-content" novalidate>
            <div class="modal-header"><h5 class="modal-title">Rol</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <div class="modal-body">
                <div class="alert alert-danger d-none" data-form-alert></div>
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label" for="r-name">Nombre *</label>
                        <input class="form-control" id="r-name" name="name" maxlength="60" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="r-desc">Descripción</label>
                        <input class="form-control" id="r-desc" name="description" maxlength="255">
                    </div>
                </div>
                <div class="alert alert-info py-2 small d-none" data-system-note>
                    <i class="bi bi-shield-check me-1"></i>Rol del sistema: siempre tiene todos los permisos.
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="mb-0">Permisos</h6>
                    <div class="btn-group btn-group-sm" data-perm-tools>
                        <button type="button" class="btn btn-outline-secondary" data-check="all">Marcar todos</button>
                        <button type="button" class="btn btn-outline-secondary" data-check="none">Ninguno</button>
                    </div>
                </div>
                <div class="row g-3" data-permissions>
                    <?php foreach ($permissions as $module => $list): ?>
                        <div class="col-sm-6 col-lg-4">
                            <div class="border rounded-3 p-3 h-100">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" data-module-toggle id="m-<?= e(md5($module)) ?>">
                                    <label class="form-check-label fw-semibold" for="m-<?= e(md5($module)) ?>"><?= e($module) ?></label>
                                </div>
                                <?php foreach ($list as $p): ?>
                                    <div class="form-check ms-2">
                                        <input class="form-check-input" type="checkbox" name="permissions[]" value="<?= $p->id ?>" id="perm-<?= $p->id ?>">
                                        <label class="form-check-label small" for="perm-<?= $p->id ?>" title="<?= e($p->slug) ?>"><?= e($p->name) ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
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
    const canEdit = <?= json_encode(can('roles.editar')) ?>;
    const canDelete = <?= json_encode(can('roles.eliminar')) ?>;
    const h = App.escapeHtml;
    const modal = document.getElementById('formModal');
    const perms = modal.querySelectorAll('input[name="permissions[]"]');

    const syncModules = () => modal.querySelectorAll('[data-module-toggle]').forEach(t => {
        const boxes = t.closest('.border').querySelectorAll('input[name="permissions[]"]');
        const checked = [...boxes].filter(b => b.checked).length;
        t.checked = checked === boxes.length;
        t.indeterminate = checked > 0 && checked < boxes.length;
    });
    modal.querySelectorAll('[data-module-toggle]').forEach(t => t.addEventListener('change', () => {
        t.closest('.border').querySelectorAll('input[name="permissions[]"]').forEach(b => (b.checked = t.checked));
    }));
    modal.querySelector('[data-permissions]').addEventListener('change', syncModules);
    modal.querySelectorAll('[data-check]').forEach(b => b.addEventListener('click', () => {
        perms.forEach(p => (p.checked = b.dataset.check === 'all'));
        syncModules();
    }));

    new App.CrudPage({
        endpoint: 'api/roles', tbody: '#rows', filters: '#filters', modal: '#formModal', columns: 5,
        titleNew: 'Nuevo rol', titleEdit: 'Editar rol',
        defaults: { permission_ids: [] },
        onOpen: role => {
            const system = !!role?.is_system;
            perms.forEach(p => {
                p.checked = system || (role?.permission_ids || []).map(String).includes(p.value);
                p.disabled = system;
            });
            modal.querySelectorAll('[data-module-toggle]').forEach(t => (t.disabled = system));
            modal.querySelector('[data-system-note]').classList.toggle('d-none', !system);
            modal.querySelector('[data-perm-tools]').classList.toggle('d-none', system);
            syncModules();
        },
        renderRow: r => `<tr>
            <td class="fw-semibold">${h(r.name)} ${r.is_system ? '<span class="badge text-bg-dark"><i class="bi bi-shield-lock"></i> Sistema</span>' : ''}</td>
            <td class="text-body-secondary">${h(r.description || '')}</td>
            <td class="text-center">${r.users_count}</td>
            <td class="text-center">${r.is_system ? 'Todos' : r.permissions_count}</td>
            <td class="table-actions">${App.rowActions(r.id, { edit: canEdit, remove: canDelete && !r.is_system })}</td>
        </tr>`,
        deleteMessage: r => `¿Eliminar el rol <b>${h(r.name)}</b>?`,
    });
});
</script>
