<?php
/** @var string $content */
/** @var string|null $title */

use App\Core\Session;
use App\Helpers\Cookie;
use App\Helpers\Url;

$user = auth_user();
$theme = Cookie::get('theme', 'light') === 'dark' ? 'dark' : 'light';

$menu = [
    ['Principal', [
        ['/', 'speedometer2', 'Tablero', null],
    ]],
    ['Inventario', [
        ['/productos', 'box-seam', 'Productos', 'productos.ver'],
        ['/categorias', 'tags', 'Categorías', 'categorias.ver'],
        ['/almacenes', 'building', 'Almacenes', 'almacenes.ver'],
        ['/movimientos', 'arrow-left-right', 'Movimientos', 'movimientos.ver'],
    ]],
    ['Herramientas', [
        ['/reportes', 'file-earmark-bar-graph', 'Reportes', 'reportes.ver'],
        ['/archivos', 'hdd-network', 'Archivos FTP', 'archivos.ver'],
        ['/cookies', 'cookie', 'Cookies', 'cookies.gestionar'],
    ]],
    ['Seguridad', [
        ['/usuarios', 'people', 'Usuarios', 'usuarios.ver'],
        ['/roles', 'shield-lock', 'Roles y permisos', 'roles.ver'],
    ]],
];
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="<?= e($theme) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e(($title ?? '') !== '' ? $title . ' · ' : '') ?><?= e(config('app.name')) ?></title>
    <link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <script>
        window.APP = {
            baseUrl: <?= json_encode(rtrim(url('/'), '/')) ?>,
            csrf: <?= json_encode(csrf_token()) ?>,
            user: <?= json_encode($user ? ['id' => $user->id, 'name' => $user->name] : null, JSON_UNESCAPED_UNICODE) ?>
        };
    </script>
</head>
<body>
<div class="app-shell">
    <!-- Barra lateral (offcanvas en móviles) -->
    <aside class="offcanvas-lg offcanvas-start app-sidebar" tabindex="-1" id="sidebar" aria-labelledby="sidebarLabel">
        <div class="offcanvas-header border-bottom border-secondary-subtle">
            <a href="<?= url('/') ?>" class="app-brand" id="sidebarLabel">
                <i class="bi bi-box-seam-fill"></i> <span><?= e(config('app.name')) ?></span>
            </a>
            <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Cerrar"></button>
        </div>
        <div class="offcanvas-body flex-column p-0">
            <nav class="app-nav">
                <?php foreach ($menu as [$section, $items]): ?>
                    <?php $visible = array_filter($items, static fn ($i) => $i[3] === null || can($i[3])); ?>
                    <?php if (!$visible) continue; ?>
                    <div class="app-nav-section"><?= e($section) ?></div>
                    <?php foreach ($visible as [$href, $icon, $label]): ?>
                        <a href="<?= url($href) ?>" class="app-nav-link <?= Url::is($href) ? 'active' : '' ?>">
                            <i class="bi bi-<?= e($icon) ?>"></i> <span><?= e($label) ?></span>
                        </a>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </nav>
        </div>
    </aside>

    <div class="app-main">
        <header class="app-topbar">
            <button class="btn btn-link text-body d-lg-none px-1" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Menú">
                <i class="bi bi-list fs-4"></i>
            </button>
            <h1 class="app-title text-truncate"><?= e($title ?? '') ?></h1>
            <div class="ms-auto d-flex align-items-center gap-2">
                <button class="btn btn-outline-secondary btn-sm" id="themeToggle" type="button" title="Cambiar tema (se guarda en una cookie)">
                    <i class="bi <?= $theme === 'dark' ? 'bi-sun' : 'bi-moon-stars' ?>"></i>
                </button>
                <?php if ($user): ?>
                <div class="dropdown">
                    <button class="btn btn-sm d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="avatar"><?= e($user->initials()) ?></span>
                        <span class="d-none d-md-inline text-start lh-sm">
                            <span class="d-block fw-semibold"><?= e($user->name) ?></span>
                            <small class="text-body-secondary"><?= e($user->roleName) ?></small>
                        </span>
                        <i class="bi bi-chevron-down small"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <li><a class="dropdown-item" href="<?= url('perfil') ?>"><i class="bi bi-person-gear me-2"></i>Mi perfil</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="post" action="<?= url('logout') ?>">
                                <?= csrf_field() ?>
                                <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Cerrar sesión</button>
                            </form>
                        </li>
                    </ul>
                </div>
                <?php endif; ?>
            </div>
        </header>

        <main class="app-content">
            <?php foreach (Session::flashes() as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
                    <?= e($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            <?php endforeach; ?>
            <?php Session::forget('_old_input'); Session::forget('_errors'); ?>

            <?= $content ?>
        </main>

        <footer class="app-footer">
            <span>&copy; <?= date('Y') ?> <?= e(config('app.name')) ?></span>
            <span class="text-body-secondary">TecNM · Desarrollo de Plataformas Web</span>
        </footer>
    </div>
</div>

<!-- Contenedor de notificaciones -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toasts"></div>

<!-- Modal de confirmación reutilizable -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-exclamation-triangle text-warning me-2"></i><span data-title>Confirmar</span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" data-body></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger" data-confirm>Confirmar</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/app.js') ?>"></script>
<?php foreach (App\Core\View::scripts() as $script): ?>
    <script src="<?= str_starts_with($script, 'http') ? e($script) : asset($script) ?>"></script>
<?php endforeach; ?>
</body>
</html>
