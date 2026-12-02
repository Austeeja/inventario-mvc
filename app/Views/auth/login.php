<?php /** @var string $lastEmail */ ?>
<form method="post" action="<?= url('login') ?>" novalidate>
    <?= csrf_field() ?>
    <div class="mb-3">
        <label for="email" class="form-label">Correo electrónico</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
            <input type="email" class="form-control" id="email" name="email" required autocomplete="username"
                   value="<?= e(old('email', $lastEmail)) ?>" <?= $lastEmail === '' ? 'autofocus' : '' ?>>
        </div>
        <?= App\Core\View::partial('partials/field_error', ['field' => 'email']) ?>
    </div>
    <div class="mb-3">
        <label for="password" class="form-label">Contraseña</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password" <?= $lastEmail !== '' ? 'autofocus' : '' ?>>
            <button class="btn btn-outline-secondary" type="button" data-toggle-password="password" aria-label="Mostrar contraseña"><i class="bi bi-eye"></i></button>
        </div>
        <?= App\Core\View::partial('partials/field_error', ['field' => 'password']) ?>
    </div>
    <div class="d-flex flex-wrap justify-content-between gap-2 mb-4">
        <div>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1">
                <label class="form-check-label small" for="remember">Mantener sesión iniciada</label>
            </div>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="remember_email" name="remember_email" value="1" <?= $lastEmail !== '' ? 'checked' : '' ?>>
                <label class="form-check-label small" for="remember_email">Recordar mi correo</label>
            </div>
        </div>
        <a href="<?= url('recuperar') ?>" class="small">¿Olvidaste tu contraseña?</a>
    </div>
    <button class="btn btn-primary w-100 py-2"><i class="bi bi-box-arrow-in-right me-1"></i> Iniciar sesión</button>
</form>
