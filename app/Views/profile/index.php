<?php
/** @var App\Models\User $user */
/** @var string $theme */
/** @var int $perPage */
use App\Core\View;
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body text-center">
                <span class="avatar mx-auto mb-3" style="width:72px;height:72px;font-size:1.5rem"><?= e($user->initials()) ?></span>
                <h2 class="h5 mb-0"><?= e($user->name) ?></h2>
                <p class="text-body-secondary mb-2"><?= e($user->email) ?></p>
                <span class="badge text-bg-primary"><?= e($user->roleName) ?></span>
            </div>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item d-flex justify-content-between"><span>Último acceso</span><span><?= e(format_date($user->lastLoginAt)) ?></span></li>
                <li class="list-group-item d-flex justify-content-between"><span>Alta</span><span><?= e(format_date($user->createdAt, false)) ?></span></li>
                <li class="list-group-item">
                    <div class="mb-1">Permisos</div>
                    <?php if ($user->isSystemRole): ?>
                        <span class="badge text-bg-dark">Todos (rol de sistema)</span>
                    <?php else: ?>
                        <?php foreach ($user->permissions as $p): ?><span class="badge text-bg-light border me-1 mb-1"><?= e($p) ?></span><?php endforeach; ?>
                    <?php endif; ?>
                </li>
            </ul>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm mb-4">
            <div class="card-header"><i class="bi bi-key me-1"></i>Cambiar contraseña</div>
            <div class="card-body">
                <form method="post" action="<?= url('perfil/password') ?>" novalidate>
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="current_password">Contraseña actual</label>
                            <input type="password" class="form-control" id="current_password" name="current_password" required autocomplete="current-password">
                            <?= View::partial('partials/field_error', ['field' => 'current_password']) ?>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="password">Nueva contraseña</label>
                            <input type="password" class="form-control" id="password" name="password" required autocomplete="new-password">
                            <?= View::partial('partials/field_error', ['field' => 'password']) ?>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="password_confirmation">Confirmar</label>
                            <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
                        </div>
                    </div>
                    <div class="form-text mb-3">Mínimo 8 caracteres, con mayúscula, minúscula y número. Recibirás un correo de confirmación y se cerrarán las sesiones "recordadas" en otros equipos.</div>
                    <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Actualizar contraseña</button>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header"><i class="bi bi-sliders me-1"></i>Preferencias <small class="text-body-secondary">(se guardan en cookies)</small></div>
            <div class="card-body">
                <form method="post" action="<?= url('perfil/preferencias') ?>" class="row g-3 align-items-end">
                    <?= csrf_field() ?>
                    <div class="col-sm-5">
                        <label class="form-label" for="theme">Tema</label>
                        <select class="form-select" id="theme" name="theme">
                            <option value="light" <?= $theme === 'light' ? 'selected' : '' ?>>Claro</option>
                            <option value="dark" <?= $theme === 'dark' ? 'selected' : '' ?>>Oscuro</option>
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label" for="per_page">Registros por página</label>
                        <select class="form-select" id="per_page" name="per_page">
                            <?php foreach ([5, 10, 25, 50, 100] as $n): ?>
                                <option value="<?= $n ?>" <?= $n === $perPage ? 'selected' : '' ?>><?= $n ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-3">
                        <button class="btn btn-outline-primary w-100"><i class="bi bi-save me-1"></i>Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
