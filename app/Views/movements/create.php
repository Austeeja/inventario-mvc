<?php
/** @var string $type ENTRADA|SALIDA|TRANSFERENCIA */
/** @var App\Models\Warehouse[] $warehouses */
$needsSource = $type !== 'ENTRADA';
$needsTarget = $type !== 'SALIDA';
$color = ['ENTRADA' => 'success', 'SALIDA' => 'danger', 'TRANSFERENCIA' => 'info'][$type];
$canUpload = can('archivos.subir') && config('ftp.host') !== '';
App\Core\View::script('js/movements.js');
?>
<form id="movementForm" novalidate data-type="<?= e($type) ?>" data-can-upload="<?= $canUpload ? '1' : '0' ?>">
    <div class="alert alert-danger d-none" data-form-alert></div>

    <div class="card shadow-sm mb-3 border-<?= $color ?> border-top border-3">
        <div class="card-body">
            <div class="row g-3">
                <?php if ($needsSource): ?>
                <div class="col-md-4">
                    <label class="form-label" for="source">Almacén origen *</label>
                    <select class="form-select" id="source" name="source_warehouse_id" required>
                        <option value="">Selecciona…</option>
                        <?php foreach ($warehouses as $w): ?><option value="<?= $w->id ?>"><?= e($w->code . ' – ' . $w->name) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <?php if ($needsTarget): ?>
                <div class="col-md-4">
                    <label class="form-label" for="target">Almacén destino *</label>
                    <select class="form-select" id="target" name="target_warehouse_id" required>
                        <option value="">Selecciona…</option>
                        <?php foreach ($warehouses as $w): ?><option value="<?= $w->id ?>"><?= e($w->code . ' – ' . $w->name) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <div class="col-md-4">
                    <label class="form-label" for="date">Fecha y hora</label>
                    <input type="datetime-local" class="form-control" id="date" name="movement_date" value="<?= date('Y-m-d\TH:i') ?>" max="<?= date('Y-m-d\TH:i', time() + 300) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="reference">Referencia</label>
                    <input class="form-control" id="reference" name="reference" maxlength="100"
                           placeholder="<?= $type === 'ENTRADA' ? 'Factura / orden de compra' : ($type === 'SALIDA' ? 'Requisición / remisión' : 'Orden de traspaso') ?>">
                </div>
                <div class="col-md-<?= $needsSource && $needsTarget ? '8' : '12' ?>">
                    <label class="form-label" for="notes">Observaciones</label>
                    <input class="form-control" id="notes" name="notes" maxlength="1000">
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-list-ol me-1"></i>Partidas</span>
            <button type="button" class="btn btn-sm btn-outline-primary" id="addItem"><i class="bi bi-plus-lg me-1"></i>Agregar producto</button>
        </div>
        <div class="table-responsive">
            <table class="table items-table mb-0">
                <thead>
                <tr>
                    <th style="width:40%">Producto</th>
                    <?php if ($needsSource): ?><th class="text-end">Disponible</th><?php endif; ?>
                    <th style="width:140px">Cantidad</th>
                    <th style="width:150px">Costo unitario</th>
                    <th class="text-end">Subtotal</th>
                    <th></th>
                </tr>
                </thead>
                <tbody id="items"></tbody>
                <tfoot>
                <tr class="fw-bold">
                    <td colspan="<?= $needsSource ? 2 : 1 ?>" class="text-end">Totales</td>
                    <td id="totalQty">0</td>
                    <td></td>
                    <td class="text-end" id="totalCost">$0.00</td>
                    <td></td>
                </tr>
                </tfoot>
            </table>
        </div>
        <div class="card-body pt-2" id="itemsHint">
            <small class="text-body-secondary"><?= $needsSource ? 'Selecciona primero el almacén origen para ver las existencias disponibles.' : 'Agrega los productos que ingresan al almacén.' ?></small>
        </div>
    </div>

    <?php if ($canUpload): ?>
    <div class="card shadow-sm mb-3">
        <div class="card-header"><i class="bi bi-paperclip me-1"></i>Evidencias <small class="text-body-secondary">(opcional · se suben al servidor FTP en la carpeta del folio)</small></div>
        <div class="card-body">
            <input type="file" class="form-control" id="evidence" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx,.xml,.zip,.txt,.csv">
        </div>
    </div>
    <?php endif; ?>

    <div class="d-flex justify-content-end gap-2">
        <a href="<?= url('movimientos') ?>" class="btn btn-outline-secondary">Cancelar</a>
        <button type="submit" class="btn btn-<?= $color ?>"><i class="bi bi-check2-circle me-1"></i>Registrar <?= e(strtolower($type)) ?></button>
    </div>
</form>
