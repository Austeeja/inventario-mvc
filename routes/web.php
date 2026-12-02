<?php

declare(strict_types=1);

/**
 * Definición de rutas.
 *  - Rutas de página: devuelven HTML (vistas).
 *  - Rutas /api: devuelven JSON y se consumen con Fetch (carga asíncrona).
 *
 * @var App\Core\Router $router
 */

use App\Controllers\AuthController;
use App\Controllers\CategoryController;
use App\Controllers\CookieController;
use App\Controllers\DashboardController;
use App\Controllers\FileController;
use App\Controllers\MovementController;
use App\Controllers\ProductController;
use App\Controllers\ProfileController;
use App\Controllers\ReportController;
use App\Controllers\RoleController;
use App\Controllers\UserController;
use App\Controllers\WarehouseController;

// ---------------------------------------------------------------------
//  Visitantes: inicio de sesión y recuperación de contraseña
// ---------------------------------------------------------------------
$router->group(['middleware' => ['guest']], function ($r) {
    $r->get('/login', [AuthController::class, 'showLogin']);
    $r->post('/login', [AuthController::class, 'login']);
    $r->get('/recuperar', [AuthController::class, 'showForgot']);
    $r->post('/recuperar', [AuthController::class, 'sendReset']);
    $r->get('/restablecer/{token}', [AuthController::class, 'showReset']);
    $r->post('/restablecer', [AuthController::class, 'reset']);
});

// ---------------------------------------------------------------------
//  Usuarios autenticados
// ---------------------------------------------------------------------
$router->group(['middleware' => ['auth']], function ($r) {
    $r->post('/logout', [AuthController::class, 'logout']);

    $r->get('/', [DashboardController::class, 'index']);
    $r->get('/api/dashboard/grafica', [DashboardController::class, 'chart'], ['can:dashboard.ver']);

    // Perfil, cambio de contraseña y preferencias (cookies)
    $r->get('/perfil', [ProfileController::class, 'index']);
    $r->post('/perfil/password', [ProfileController::class, 'changePassword']);
    $r->post('/perfil/preferencias', [ProfileController::class, 'preferences']);
    $r->post('/api/preferencias/tema', [ProfileController::class, 'toggleTheme']);

    // Usuarios
    $r->get('/usuarios', [UserController::class, 'index'], ['can:usuarios.ver']);
    $r->get('/api/usuarios', [UserController::class, 'list'], ['can:usuarios.ver']);
    $r->get('/api/usuarios/{id:\d+}', [UserController::class, 'show'], ['can:usuarios.ver']);
    $r->post('/api/usuarios', [UserController::class, 'store'], ['can:usuarios.crear']);
    $r->put('/api/usuarios/{id:\d+}', [UserController::class, 'update'], ['can:usuarios.editar']);
    $r->delete('/api/usuarios/{id:\d+}', [UserController::class, 'destroy'], ['can:usuarios.eliminar']);
    $r->post('/api/usuarios/{id:\d+}/enlace', [UserController::class, 'sendResetLink'], ['can:usuarios.editar']);

    // Roles y permisos
    $r->get('/roles', [RoleController::class, 'index'], ['can:roles.ver']);
    $r->get('/api/roles', [RoleController::class, 'list'], ['can:roles.ver']);
    $r->get('/api/roles/{id:\d+}', [RoleController::class, 'show'], ['can:roles.ver']);
    $r->post('/api/roles', [RoleController::class, 'store'], ['can:roles.crear']);
    $r->put('/api/roles/{id:\d+}', [RoleController::class, 'update'], ['can:roles.editar']);
    $r->delete('/api/roles/{id:\d+}', [RoleController::class, 'destroy'], ['can:roles.eliminar']);

    // Catálogo: categorías
    $r->get('/categorias', [CategoryController::class, 'index'], ['can:categorias.ver']);
    $r->get('/api/categorias', [CategoryController::class, 'list'], ['can:categorias.ver']);
    $r->get('/api/categorias/{id:\d+}', [CategoryController::class, 'show'], ['can:categorias.ver']);
    $r->post('/api/categorias', [CategoryController::class, 'store'], ['can:categorias.crear']);
    $r->put('/api/categorias/{id:\d+}', [CategoryController::class, 'update'], ['can:categorias.editar']);
    $r->delete('/api/categorias/{id:\d+}', [CategoryController::class, 'destroy'], ['can:categorias.eliminar']);

    // Catálogo: almacenes
    $r->get('/almacenes', [WarehouseController::class, 'index'], ['can:almacenes.ver']);
    $r->get('/api/almacenes', [WarehouseController::class, 'list'], ['can:almacenes.ver']);
    $r->get('/api/almacenes/{id:\d+}', [WarehouseController::class, 'show'], ['can:almacenes.ver']);
    $r->post('/api/almacenes', [WarehouseController::class, 'store'], ['can:almacenes.crear']);
    $r->put('/api/almacenes/{id:\d+}', [WarehouseController::class, 'update'], ['can:almacenes.editar']);
    $r->delete('/api/almacenes/{id:\d+}', [WarehouseController::class, 'destroy'], ['can:almacenes.eliminar']);

    // Catálogo: productos
    $r->get('/productos', [ProductController::class, 'index'], ['can:productos.ver']);
    $r->get('/api/productos', [ProductController::class, 'list'], ['can:productos.ver']);
    $r->get('/api/productos/{id:\d+}', [ProductController::class, 'show'], ['can:productos.ver']);
    $r->get('/api/productos/{id:\d+}/existencias', [ProductController::class, 'stock'], ['can:productos.ver']);
    $r->post('/api/productos', [ProductController::class, 'store'], ['can:productos.crear']);
    $r->put('/api/productos/{id:\d+}', [ProductController::class, 'update'], ['can:productos.editar']);
    $r->delete('/api/productos/{id:\d+}', [ProductController::class, 'destroy'], ['can:productos.eliminar']);

    // Movimientos: entradas, salidas y transferencias
    $r->get('/movimientos', [MovementController::class, 'index'], ['can:movimientos.ver']);
    $r->get('/movimientos/nuevo/{type:entrada|salida|transferencia}', [MovementController::class, 'create']);
    $r->get('/movimientos/{id:\d+}', [MovementController::class, 'show'], ['can:movimientos.ver']);
    $r->get('/api/movimientos', [MovementController::class, 'list'], ['can:movimientos.ver']);
    $r->get('/api/movimientos/productos', [MovementController::class, 'products']);
    $r->post('/api/movimientos', [MovementController::class, 'store']);
    $r->post('/api/movimientos/{id:\d+}/cancelar', [MovementController::class, 'cancel'], ['can:movimientos.cancelar']);

    // Archivos / evidencias vía FTP
    $r->get('/archivos', [FileController::class, 'index'], ['can:archivos.ver']);
    $r->get('/api/archivos', [FileController::class, 'list'], ['can:archivos.ver']);
    $r->post('/api/archivos/subir', [FileController::class, 'upload'], ['can:archivos.subir']);
    $r->get('/archivos/descargar', [FileController::class, 'download'], ['can:archivos.descargar']);
    $r->delete('/api/archivos', [FileController::class, 'deleteFile'], ['can:archivos.eliminar']);
    $r->post('/api/archivos/carpeta', [FileController::class, 'makeDirectory'], ['can:archivos.carpetas']);
    $r->delete('/api/archivos/carpeta', [FileController::class, 'removeDirectory'], ['can:archivos.carpetas']);

    // Reportes dinámicos y exportación
    $r->get('/reportes', [ReportController::class, 'index'], ['can:reportes.ver']);
    $r->get('/api/reportes/{type:[a-z]+}', [ReportController::class, 'preview'], ['can:reportes.ver']);
    $r->get('/reportes/{type:[a-z]+}/exportar/{format:excel|pdf|csv}', [ReportController::class, 'export'], ['can:reportes.exportar']);

    // Cookies: establecer, leer, caducar y eliminar
    $r->get('/cookies', [CookieController::class, 'index'], ['can:cookies.gestionar']);
    $r->get('/api/cookies', [CookieController::class, 'list'], ['can:cookies.gestionar']);
    $r->get('/api/cookies/{name}', [CookieController::class, 'read'], ['can:cookies.gestionar']);
    $r->post('/api/cookies', [CookieController::class, 'store'], ['can:cookies.gestionar']);
    $r->post('/api/cookies/{name}/caducar', [CookieController::class, 'expire'], ['can:cookies.gestionar']);
    $r->delete('/api/cookies/{name}', [CookieController::class, 'destroy'], ['can:cookies.gestionar']);
});
