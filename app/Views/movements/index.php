<?php
/** @var App\Models\Warehouse[] $warehouses */
$perPage = (int) App\Helpers\Cookie::get('per_page', config('app.per_page', 10));
?>
<div class="d-flex flex-wrap gap-2 mb-3">
    <?php if (can('movimientos.entrada')): ?><a href="<?= url('movimientos/nuevo/entrada') ?>" class="btn btn-success"><i class="bi bi-box-arrow-in-down me-1"></i>Entrada</a><?php endif; ?>
    <?php if (can('movimientos.salida')): ?><a href="<?= url('movimientos/nuevo/salida') ?>" class="btn btn-danger"><i class="bi bi-box-arrow-up me-1"></i>Salida</a><?php endif; ?>
    <?php if (can('movimientos.transferencia')): ?><a href="<?= url('movimientos/nuevo/transferencia') ?>" class="btn btn-info"><i class="bi bi-arrow-left-right me-1"></i>Transferencia</a><?php endif; ?>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <form id="filters" class="row g-2 align-items-end" role="search">
            <div class="col-md-3">
                <label class="form-label small mb-1" for="f-q">Buscar</label>
                <input type="search" class="form-control" id="f-q" name="q" placeholder="Folio, referencia o nota…">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1" for="f-type">Tipo</label>
                <select class="form-select" id="f-type" name="type">
                    <option value="">Todos</option><option>ENTRADA</option><option>SALIDA</option><option>TRANSFERENCIA</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1" for="f-wh">Almacén</label>
                <select class="form-select" id="f-wh" name="warehouse_id">
                    <option value="">Todos</option>
                    <?php foreach ($warehouses as $w): ?><option value="<?= $w->id ?>"><?= e($w->name) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1" for="f-from">Desde</label>
                <input type="date" class="form-control" id="f-from" name="date_from">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1" for="f-to">Hasta</label>
                <input type="date" class="form-control" id="f-to" name="date_to">
            </div>
            <div class="col-6 col-md-1">
                <label class="form-label small mb-1" for="f-status">Estado</label>
                <select class="form-select" id="f-status" name="status">
                    <option value="">Todos</option><option value="APLICADO">Aplicado</option><option value="CANCELADO">Cancelado</option>
                </select>
            </div>
            <input type="hidden" name="per_page" value="<?= $perPage ?>">
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Folio</th><th>Fecha</th><th>Tipo</th><th>Origen</th><th>Destino</th><th>Referencia</th><th class="text-end">Partidas</th><th class="text-end">Importe</th><th>Estado</th><th class="table-actions"></th></tr></thead>
            <tbody id="rows"></tbody>
        </table>
    </div>
    <div class="card-footer bg-transparent" id="pagination"></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const h = App.escapeHtml;
    new App.CrudPage({
        endpoint: 'api/movimientos', tbody: '#rows', filters: '#filters', columns: 10,
        renderRow: m => `<tr class="${m.status === 'CANCELADO' ? 'text-decoration-line-through opacity-75' : ''}">
            <td><a href="${App.url('movimientos/' + m.id)}" class="text-mono">${h(m.folio)}</a></td>
            <td class="small">${App.date(m.movement_date)}</td>
            <td>${App.typeBadge(m.type)}</td>
            <td class="small">${h(m.source_warehouse_name || '—')}</td>
            <td class="small">${h(m.target_warehouse_name || '—')}</td>
            <td class="small">${h(m.reference || '')}</td>
            <td class="text-end">${m.items_count}</td>
            <td class="text-end">${App.money(m.total_cost)}</td>
            <td>${m.status === 'CANCELADO' ? App.badge('Cancelado', 'secondary') : App.badge('Aplicado', 'light border')}</td>
            <td class="table-actions"><a href="${App.url('movimientos/' + m.id)}" class="btn btn-sm btn-outline-primary" title="Ver detalle"><i class="bi bi-eye"></i></a></td>
        </tr>`,
    });
});
</script>
