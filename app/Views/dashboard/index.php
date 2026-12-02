<?php
/** @var array|null $stats */
/** @var App\Models\Product[] $lowStock */
/** @var App\Models\Movement[] $recent */
$user = auth_user();
?>
<div class="mb-4">
    <h2 class="h4 mb-1">Hola, <?= e(explode(' ', $user->name)[0]) ?> 👋</h2>
    <p class="text-body-secondary mb-0">Resumen del inventario al <?= date('d/m/Y H:i') ?>.</p>
</div>

<?php if (!isset($stats)): ?>
    <div class="alert alert-info">Tu rol no tiene acceso al tablero. Usa el menú para ir a los módulos permitidos.</div>
<?php else: ?>

<div class="row g-3 mb-4">
    <?php
    $cards = [
        ['Productos activos', format_qty($stats['products']), 'box-seam', 'primary', 'productos'],
        ['Almacenes', format_qty($stats['warehouses']), 'building', 'info', 'almacenes'],
        ['Existencia baja', format_qty($stats['lowStock']), 'exclamation-triangle', $stats['lowStock'] ? 'warning' : 'success', 'productos'],
        ['Movimientos hoy', format_qty($stats['today']), 'arrow-left-right', 'success', 'movimientos'],
        ['Valor del inventario', format_money($stats['value']), 'cash-stack', 'secondary', 'reportes'],
    ];
    foreach ($cards as [$label, $value, $icon, $color, $link]): ?>
        <div class="col-sm-6 col-xl">
            <a href="<?= url($link) ?>" class="card stat-card shadow-sm h-100 text-decoration-none">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-<?= $color ?>-subtle text-<?= $color ?>-emphasis"><i class="bi bi-<?= $icon ?>"></i></div>
                    <div class="min-w-0">
                        <div class="text-body-secondary small"><?= e($label) ?></div>
                        <div class="stat-value text-body text-truncate"><?= e($value) ?></div>
                    </div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<?php if (can('movimientos.entrada') || can('movimientos.salida') || can('movimientos.transferencia')): ?>
<div class="d-flex flex-wrap gap-2 mb-4">
    <?php if (can('movimientos.entrada')): ?><a href="<?= url('movimientos/nuevo/entrada') ?>" class="btn btn-success"><i class="bi bi-box-arrow-in-down me-1"></i>Registrar entrada</a><?php endif; ?>
    <?php if (can('movimientos.salida')): ?><a href="<?= url('movimientos/nuevo/salida') ?>" class="btn btn-danger"><i class="bi bi-box-arrow-up me-1"></i>Registrar salida</a><?php endif; ?>
    <?php if (can('movimientos.transferencia')): ?><a href="<?= url('movimientos/nuevo/transferencia') ?>" class="btn btn-info"><i class="bi bi-arrow-left-right me-1"></i>Transferencia</a><?php endif; ?>
</div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-xl-7">
        <div class="card shadow-sm h-100">
            <div class="card-header">Movimientos de los últimos 14 días</div>
            <div class="card-body"><canvas id="chart" height="260" aria-label="Gráfica de movimientos" role="img"></canvas></div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card shadow-sm h-100">
            <div class="card-header d-flex justify-content-between">
                <span><i class="bi bi-exclamation-triangle text-warning me-1"></i>Productos con existencia baja</span>
                <a href="<?= url('reportes') ?>" class="small">Ver reporte</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Producto</th><th class="text-end">Exist.</th><th class="text-end">Mín.</th></tr></thead>
                    <tbody>
                    <?php foreach ($lowStock as $p): ?>
                        <tr>
                            <td><span class="text-mono"><?= e($p->sku) ?></span> <?= e($p->name) ?></td>
                            <td class="text-end text-danger fw-semibold"><?= format_qty($p->stock) ?></td>
                            <td class="text-end"><?= format_qty($p->minStock) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$lowStock): ?>
                        <tr><td colspan="3" class="text-center text-success py-3"><i class="bi bi-check-circle me-1"></i>Todo en orden</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between">
                <span>Últimos movimientos</span>
                <?php if (can('movimientos.ver')): ?><a href="<?= url('movimientos') ?>" class="small">Ver todos</a><?php endif; ?>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Folio</th><th>Fecha</th><th>Tipo</th><th>Origen → Destino</th><th class="text-end">Unidades</th><th>Usuario</th><th>Estado</th></tr></thead>
                    <tbody>
                    <?php foreach ($recent as $m): ?>
                        <tr>
                            <td><?php if (can('movimientos.ver')): ?><a href="<?= url('movimientos/' . $m->id) ?>" class="text-mono"><?= e($m->folio) ?></a><?php else: ?><span class="text-mono"><?= e($m->folio) ?></span><?php endif; ?></td>
                            <td class="small"><?= format_date($m->movementDate) ?></td>
                            <td><span class="badge text-bg-<?= ['ENTRADA' => 'success', 'SALIDA' => 'danger', 'TRANSFERENCIA' => 'info'][$m->type] ?>"><?= e(ucfirst(strtolower($m->type))) ?></span></td>
                            <td class="small"><?= e($m->sourceWarehouseName ?? '—') ?> → <?= e($m->targetWarehouseName ?? '—') ?></td>
                            <td class="text-end"><?= format_qty($m->totalQuantity) ?></td>
                            <td class="small"><?= e($m->userName) ?></td>
                            <td><?= $m->isCancelled() ? '<span class="badge text-bg-secondary">Cancelado</span>' : '<span class="badge text-bg-light border">Aplicado</span>' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$recent): ?>
                        <tr><td colspan="7" class="text-center text-body-secondary py-3">Sin movimientos</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
App\Core\View::script('https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js');
App\Core\View::script('js/dashboard.js');
endif; ?>
