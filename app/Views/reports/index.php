<?php
/** @var array<string,string> $types */
/** @var App\Models\Warehouse[] $warehouses */
/** @var App\Models\Category[] $categories */
/** @var App\Models\Product[] $products */
App\Core\View::script('js/reports.js');
?>
<ul class="nav nav-pills mb-3 flex-wrap gap-1" id="reportTabs" role="tablist">
    <?php $first = true; foreach ($types as $key => $label): ?>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= $first ? 'active' : '' ?>" type="button" data-report="<?= e($key) ?>" role="tab"><?= e($label) ?></button>
        </li>
    <?php $first = false; endforeach; ?>
</ul>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <form id="reportFilters" class="row g-2 align-items-end">
            <div class="col-md-3" data-for="existencias movimientos productos">
                <label class="form-label small mb-1" for="r-q">Buscar</label>
                <input type="search" class="form-control" id="r-q" name="q" placeholder="SKU, nombre, folio…">
            </div>
            <div class="col-md-4" data-for="kardex">
                <label class="form-label small mb-1" for="r-product">Producto *</label>
                <select class="form-select" id="r-product" name="product_id">
                    <option value="">Selecciona un producto…</option>
                    <?php foreach ($products as $p): ?><option value="<?= $p->id ?>"><?= e($p->sku . ' – ' . $p->name) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2" data-for="existencias movimientos kardex">
                <label class="form-label small mb-1" for="r-wh">Almacén</label>
                <select class="form-select" id="r-wh" name="warehouse_id">
                    <option value="">Todos</option>
                    <?php foreach ($warehouses as $w): ?><option value="<?= $w->id ?>"><?= e($w->name) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2" data-for="existencias productos">
                <label class="form-label small mb-1" for="r-cat">Categoría</label>
                <select class="form-select" id="r-cat" name="category_id">
                    <option value="">Todas</option>
                    <?php foreach ($categories as $c): ?><option value="<?= $c->id ?>"><?= e($c->name) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2" data-for="movimientos">
                <label class="form-label small mb-1" for="r-type">Tipo</label>
                <select class="form-select" id="r-type" name="type">
                    <option value="">Todos</option><option>ENTRADA</option><option>SALIDA</option><option>TRANSFERENCIA</option>
                </select>
            </div>
            <div class="col-6 col-md-2" data-for="movimientos">
                <label class="form-label small mb-1" for="r-status">Estado</label>
                <select class="form-select" id="r-status" name="status">
                    <option value="">Todos</option><option value="APLICADO">Aplicado</option><option value="CANCELADO">Cancelado</option>
                </select>
            </div>
            <div class="col-6 col-md-2" data-for="movimientos kardex">
                <label class="form-label small mb-1" for="r-from">Desde</label>
                <input type="date" class="form-control" id="r-from" name="date_from">
            </div>
            <div class="col-6 col-md-2" data-for="movimientos kardex">
                <label class="form-label small mb-1" for="r-to">Hasta</label>
                <input type="date" class="form-control" id="r-to" name="date_to">
            </div>
            <div class="col-auto" data-for="existencias productos">
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" role="switch" id="r-low" name="low_stock">
                    <label class="form-check-label" for="r-low">Solo existencia baja</label>
                </div>
            </div>
            <div class="col-auto" data-for="existencias">
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" role="switch" id="r-zero" name="hide_zero">
                    <label class="form-check-label" for="r-zero">Ocultar en cero</label>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="min-w-0">
            <div id="reportTitle" class="fw-semibold">Reporte</div>
            <small class="text-body-secondary" id="reportMeta"></small>
        </div>
        <?php if (can('reportes.exportar')): ?>
        <div class="btn-group" role="group" aria-label="Exportar">
            <button class="btn btn-outline-success" data-export="excel"><i class="bi bi-file-earmark-excel me-1"></i>Excel</button>
            <button class="btn btn-outline-danger" data-export="pdf"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</button>
            <button class="btn btn-outline-secondary" data-export="csv"><i class="bi bi-filetype-csv me-1"></i>CSV</button>
        </div>
        <?php endif; ?>
    </div>
    <div class="table-responsive" style="max-height: 65vh">
        <table class="table table-sm table-striped table-hover mb-0">
            <thead class="sticky-top" id="reportHead"></thead>
            <tbody id="reportBody"></tbody>
            <tfoot id="reportFoot" class="fw-bold"></tfoot>
        </table>
    </div>
</div>
