<?php
use App\Core\View;

/** @var App\Models\Role[] $roles */
ob_start(); ?>
<select name="role_id" class="form-select w-auto" aria-label="Rol">
    <option value="">Todos los roles</option>
    <?php foreach ($roles as $r): ?>
        <option value="<?= $r->id ?>"><?= e($r->name) ?></option>
    <?php endforeach; ?>
</select>
<?php $extra = ob_get_clean(); ?>

<div class="page-toolbar">
    <form id="filters" class="filter-bar" role="search">
        <?= View::partial('partials/list_filters', ['placeholder' => 'Nombre o correo…', 'extra' => $extra]) ?>
    </form>
    <?php if (can('usuarios.crear')): ?>
        <button class="btn btn-primary" data-action="new"><i class="bi bi-person-plus me-1"></i>Nuevo usuario</button>
    <?php endif; ?>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Usuario</th><th>Rol</th><th>Último acceso</th><th>Estado</th><th class="table-actions">Acciones</th></tr></thead>
            <tbody id="rows"></tbody>
        </table>
    </div>
    <div class="card-footer bg-transparent" id="pagination"></div>
</div>

<div class="modal fade" id="formModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" novalidate autocomplete="off">
            <div class="modal-header"><h5 class="modal-title">Usuario</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <div class="modal-body">
                <div class="alert alert-danger d-none" data-form-alert></div>
                <div class="mb-3">
                    <label class="form-label" for="u-name">Nombre completo *</label>
                    <input class="form-control" id="u-name" name="name" maxlength="120" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="u-email">Correo electrónico *</label>
                    <input class="form-control" id="u-email" name="email" type="email" maxlength="150" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="u-role">Rol *</label>
                    <select class="form-select" id="u-role" name="role_id" required>
                        <option value="">Selecciona…</option>
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= $r->id ?>"><?= e($r->name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-3 mb-1">
                    <div class="col-sm-6">
                        <label class="form-label" for="u-pass">Contraseña <span data-pass-required>*</span></label>
                        <input class="form-control" id="u-pass" name="password" type="password" autocomplete="new-password">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="u-pass2">Confirmar</label>
                        <input class="form-control" id="u-pass2" name="password_confirmation" type="password" autocomplete="new-password">
                    </div>
                </div>
                <div class="form-text mb-3" data-pass-help>Mínimo 8 caracteres, con mayúscula, minúscula y número.</div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="u-active" name="active">
                    <label class="form-check-label" for="u-active">Cuenta activa</label>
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
    const canEdit = <?= json_encode(can('usuarios.editar')) ?>;
    const canDelete = <?= json_encode(can('usuarios.eliminar')) ?>;
    const me = window.APP.user?.id;
    const h = App.escapeHtml;
    const modal = document.getElementById('formModal');

    new App.CrudPage({
        endpoint: 'api/usuarios', tbody: '#rows', filters: '#filters', modal: '#formModal', columns: 5,
        titleNew: 'Nuevo usuario', titleEdit: 'Editar usuario',
        onOpen: item => {
            modal.querySelector('[data-pass-required]').classList.toggle('d-none', !!item);
            modal.querySelector('[data-pass-help]').textContent = item
                ? 'Déjala en blanco para conservar la contraseña actual.'
                : 'Mínimo 8 caracteres, con mayúscula, minúscula y número.';
        },
        renderRow: u => `<tr>
            <td><div class="d-flex align-items-center gap-2">
                <span class="avatar">${h(u.name.split(/\s+/).slice(0, 2).map(p => p[0]).join('').toUpperCase())}</span>
                <div class="min-w-0"><div class="fw-semibold">${h(u.name)} ${u.id === me ? '<span class="badge text-bg-primary">Tú</span>' : ''}</div>
                <small class="text-body-secondary">${h(u.email)}</small></div></div></td>
            <td>${h(u.role_name)}</td>
            <td class="small">${u.last_login_at ? App.date(u.last_login_at) : '<span class="text-body-secondary">Nunca</span>'}</td>
            <td>${App.activeBadge(u.active)} ${u.locked_until && new Date(u.locked_until.replace(' ', 'T')) > new Date() ? App.badge('Bloqueado', 'warning') : ''}</td>
            <td class="table-actions">${App.rowActions(u.id, {
                edit: canEdit, remove: canDelete && u.id !== me,
                extra: canEdit ? `<button class="btn btn-outline-secondary" data-action="reset" data-id="${u.id}" title="Enviar enlace para restablecer contraseña"><i class="bi bi-envelope-arrow-up"></i></button>` : '',
            })}</td>
        </tr>`,
        deleteMessage: u => `¿Eliminar al usuario <b>${h(u.name)}</b> (${h(u.email)})?`,
        onAction: async (action, u) => {
            if (action !== 'reset') return;
            const ok = await App.confirmDialog(`Se enviará un enlace para restablecer la contraseña a <b>${h(u.email)}</b>.`, {
                title: 'Enviar enlace', confirmText: 'Enviar', variant: 'primary', html: true,
            });
            if (!ok) return;
            try {
                const res = await App.api(`api/usuarios/${u.id}/enlace`, { method: 'POST' });
                App.toast(res.message);
            } catch (e) {
                App.toast(e.message, 'danger');
            }
        },
    });
});
</script>
