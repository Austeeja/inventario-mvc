<?php /** @var string $token */ ?>
<h2 class="h5 mb-2">Crea una nueva contraseña</h2>
<p class="text-body-secondary small">Mínimo 8 caracteres, con al menos una mayúscula, una minúscula y un número.</p>
<form method="post" action="<?= url('restablecer') ?>" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <div class="mb-3">
        <label for="password" class="form-label">Nueva contraseña</label>
        <div class="input-group">
            <input type="password" class="form-control" id="password" name="password" required autofocus autocomplete="new-password">
            <button class="btn btn-outline-secondary" type="button" data-toggle-password="password" aria-label="Mostrar contraseña"><i class="bi bi-eye"></i></button>
        </div>
        <?= App\Core\View::partial('partials/field_error', ['field' => 'password']) ?>
    </div>
    <div class="mb-4">
        <label for="password_confirmation" class="form-label">Confirmar contraseña</label>
        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
    </div>
    <button class="btn btn-primary w-100"><i class="bi bi-check2-circle me-1"></i> Guardar contraseña</button>
</form>
