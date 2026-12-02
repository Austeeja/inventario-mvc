<h2 class="h5 mb-2">Recuperar contraseña</h2>
<p class="text-body-secondary small">Escribe el correo de tu cuenta y te enviaremos un enlace para crear una nueva contraseña.</p>
<form method="post" action="<?= url('recuperar') ?>" novalidate>
    <?= csrf_field() ?>
    <div class="mb-3">
        <label for="email" class="form-label">Correo electrónico</label>
        <input type="email" class="form-control" id="email" name="email" required autofocus value="<?= e(old('email')) ?>">
        <?= App\Core\View::partial('partials/field_error', ['field' => 'email']) ?>
    </div>
    <button class="btn btn-primary w-100 mb-3"><i class="bi bi-send me-1"></i> Enviar enlace</button>
    <div class="text-center"><a href="<?= url('login') ?>" class="small"><i class="bi bi-arrow-left"></i> Volver a iniciar sesión</a></div>
</form>
