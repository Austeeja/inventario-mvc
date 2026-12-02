<?php
/** @var string $content */

use App\Core\Session;
use App\Helpers\Cookie;

$theme = Cookie::get('theme', 'light') === 'dark' ? 'dark' : 'light';
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="<?= e($theme) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($title ?? '') !== '' ? $title . ' · ' : '') ?><?= e(config('app.name')) ?></title>
    <link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="auth-body">
<main class="auth-wrapper">
    <div class="auth-card card shadow-lg border-0">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <div class="auth-logo"><i class="bi bi-box-seam-fill"></i></div>
                <h1 class="h4 fw-bold mb-0"><?= e(config('app.name')) ?></h1>
                <small class="text-body-secondary">Gestión de inventario y movimientos</small>
            </div>

            <?php foreach (Session::flashes() as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> py-2 small" role="alert"><?= e($flash['message']) ?></div>
            <?php endforeach; ?>

            <?= $content ?>
            <?php Session::forget('_old_input'); Session::forget('_errors'); ?>
        </div>
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Mostrar/ocultar contraseña
    document.querySelectorAll('[data-toggle-password]').forEach(btn => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.dataset.togglePassword);
            input.type = input.type === 'password' ? 'text' : 'password';
            btn.querySelector('i').className = input.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
        });
    });
</script>
</body>
</html>
