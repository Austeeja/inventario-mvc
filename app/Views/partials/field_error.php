<?php
/** Muestra el error de validación de un campo enviado por formulario tradicional. */
/** @var string $field */
$errors = App\Core\Session::get('_errors', []);
if (!empty($errors[$field])): ?>
    <div class="invalid-feedback d-block"><?= e($errors[$field]) ?></div>
<?php endif; ?>
