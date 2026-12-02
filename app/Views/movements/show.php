<?php
/** @var App\Models\Movement $movement */
$m = $movement;
$color = ['ENTRADA' => 'success', 'SALIDA' => 'danger', 'TRANSFERENCIA' => 'info'][$m->type];
$evidencePath = 'movimientos/' . $m->folio;
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3 no-print">
    <a href="<?= url('movimientos') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Movimientos</a>
    <div class="d-flex gap-2">
        <?php if (can('archivos.ver')): ?>
            <a href="<?= url('archivos?path=' . rawurlencode($evidencePath)) ?>" class="btn btn-outline-primary"><i class="bi bi-paperclip me-1"></i>Evidencias</a>
        <?php endif; ?>
        <button class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Imprimir</button>
        <?php if (!$m->isCancelled() && can('movimientos.cancelar')): ?>
            <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelModal"><i class="bi bi-x-circle me-1"></i>Cancelar movimiento</button>
        <?php endif; ?>
    </div>
</div>

<?php if ($m->isCancelled()): ?>
    <div class="alert alert-secondary">
        <i class="bi bi-x-octagon me-1"></i><b>Movimiento cancelado</b> el <?= e(format_date($m->cancelledAt)) ?> por <?= e($m->cancelledByName) ?>.
        Motivo: <?= e($m->cancelReason) ?>
    </div>
<?php endif; ?>

<div class="card shadow-sm mb-3 border-<?= $color ?> border-top border-3">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between gap-3">
            <div>
                <div class="text-body-secondary small">Folio</div>
                <div class="h3 text-mono mb-1"><?= e($m->folio) ?></div>
                <span class="badge text-bg-<?= $color ?> fs-6"><?= e($m->type) ?></span>
            </div>
            <dl class="row mb-0 small flex-grow-1" style="max-width: 640px">
                <dt class="col-sm-4">Fecha</dt><dd class="col-sm-8"><?= e(format_date($m->movementDate)) ?></dd>
                <?php if ($m->sourceWarehouseName): ?><dt class="col-sm-4">Almacén origen</dt><dd class="col-sm-8"><?= e($m->sourceWarehouseName) ?></dd><?php endif; ?>
                <?php if ($m->targetWarehouseName): ?><dt class="col-sm-4">Almacén destino</dt><dd class="col-sm-8"><?= e($m->targetWarehouseName) ?></dd><?php endif; ?>
                <dt class="col-sm-4">Referencia</dt><dd class="col-sm-8"><?= e($m->reference ?: '—') ?></dd>
                <dt class="col-sm-4">Registró</dt><dd class="col-sm-8"><?= e($m->userName) ?> · <?= e(format_date($m->createdAt)) ?></dd>
                <?php if ($m->notes): ?><dt class="col-sm-4">Observaciones</dt><dd class="col-sm-8"><?= nl2br(e($m->notes)) ?></dd><?php endif; ?>
            </dl>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table mb-0">
            <thead><tr><th>#</th><th>SKU</th><th>Producto</th><th class="text-end">Cantidad</th><th>Unidad</th><th class="text-end">Costo unitario</th><th class="text-end">Subtotal</th></tr></thead>
            <tbody>
            <?php foreach ($m->details as $i => $d): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td class="text-mono"><?= e($d->sku) ?></td>
                    <td><?= e($d->productName) ?></td>
                    <td class="text-end"><?= format_qty($d->quantity) ?></td>
                    <td><?= e($d->unit) ?></td>
                    <td class="text-end"><?= format_money($d->unitCost) ?></td>
                    <td class="text-end"><?= format_money($d->subtotal()) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
            <tr class="fw-bold"><td colspan="3" class="text-end">Totales</td><td class="text-end"><?= format_qty($m->totalQuantity) ?></td><td colspan="2"></td><td class="text-end"><?= format_money($m->totalCost) ?></td></tr>
            </tfoot>
        </table>
    </div>
</div>

<?php if (!$m->isCancelled() && can('movimientos.cancelar')): ?>
<div class="modal fade" id="cancelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="cancelForm" novalidate>
            <div class="modal-header"><h5 class="modal-title">Cancelar <?= e($m->folio) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <div class="modal-body">
                <div class="alert alert-danger d-none" data-form-alert></div>
                <p class="small">Se aplicará el movimiento inverso a las existencias. Esta acción no se puede deshacer.</p>
                <label class="form-label" for="reason">Motivo *</label>
                <textarea class="form-control" id="reason" name="reason" rows="3" maxlength="255" required></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
                <button type="submit" class="btn btn-danger">Cancelar movimiento</button>
            </div>
        </form>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('cancelForm');
    form.addEventListener('submit', async e => {
        e.preventDefault();
        const btn = form.querySelector('[type="submit"]');
        App.setBusy(btn, true, 'Cancelando…');
        try {
            const res = await App.api('api/movimientos/<?= (int) $m->id ?>/cancelar', { method: 'POST', body: App.formToObject(form) });
            App.toast(res.message);
            setTimeout(() => window.location.reload(), 800);
        } catch (err) {
            App.setBusy(btn, false);
            App.showErrors(form, err.errors || {}, err.message);
        }
    });
});
</script>
<?php endif; ?>
