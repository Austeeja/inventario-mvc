<?php
/** @var bool $configured */
/** @var string $host */
/** @var string $root */
/** @var int $maxMb */
/** @var string[] $allowed */
/** @var string $path */
App\Core\View::script('js/files.js');
?>
<?php if (!$configured): ?>
    <div class="alert alert-warning">
        <h5 class="alert-heading"><i class="bi bi-plug me-1"></i>Servidor FTP no configurado</h5>
        Define <code>FTP_HOST</code>, <code>FTP_USERNAME</code>, <code>FTP_PASSWORD</code> y <code>FTP_ROOT</code> en el archivo <code>.env</code> para administrar las evidencias.
    </div>
<?php else: ?>

<div id="fileManager"
     data-path="<?= e($path) ?>"
     data-can-upload="<?= can('archivos.subir') ? '1' : '0' ?>"
     data-can-download="<?= can('archivos.descargar') ? '1' : '0' ?>"
     data-can-delete="<?= can('archivos.eliminar') ? '1' : '0' ?>"
     data-can-folders="<?= can('archivos.carpetas') ? '1' : '0' ?>"
     data-max-mb="<?= $maxMb ?>">

    <div class="page-toolbar">
        <nav aria-label="Ruta actual">
            <ol class="breadcrumb mb-0" id="breadcrumb"></ol>
        </nav>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-secondary" id="refresh" title="Actualizar"><i class="bi bi-arrow-clockwise"></i></button>
            <?php if (can('archivos.carpetas')): ?>
                <button class="btn btn-outline-primary" id="newFolder"><i class="bi bi-folder-plus me-1"></i>Nueva carpeta</button>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-3">
        <div class="<?= can('archivos.subir') ? 'col-lg-8' : 'col-12' ?>">
            <div class="card shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Nombre</th><th class="text-end">Tamaño</th><th>Modificado</th><th class="table-actions">Acciones</th></tr></thead>
                        <tbody id="fileRows"></tbody>
                    </table>
                </div>
                <div class="card-footer bg-transparent small text-body-secondary">
                    <i class="bi bi-hdd-network me-1"></i>Servidor: <span class="text-mono"><?= e($host) ?></span> · Raíz: <span class="text-mono"><?= e($root) ?></span>
                </div>
            </div>
        </div>

        <?php if (can('archivos.subir')): ?>
        <div class="col-lg-4">
            <div class="card shadow-sm">
                <div class="card-header"><i class="bi bi-cloud-upload me-1"></i>Subir archivos</div>
                <div class="card-body">
                    <form id="uploadForm">
                        <label class="dropzone d-block mb-3" id="dropzone" for="fileInput">
                            <i class="bi bi-cloud-arrow-up fs-1 d-block"></i>
                            Arrastra archivos aquí o <u>haz clic para elegir</u>
                            <input type="file" id="fileInput" name="files[]" multiple class="d-none"
                                   accept="<?= e(implode(',', array_map(static fn ($x) => '.' . $x, $allowed))) ?>">
                        </label>
                        <ul class="list-unstyled small mb-3" id="selectedFiles"></ul>
                        <div class="progress mb-3 d-none" id="uploadProgress" role="progressbar" aria-label="Progreso de carga">
                            <div class="progress-bar progress-bar-striped progress-bar-animated" style="width:0%"></div>
                        </div>
                        <button class="btn btn-primary w-100" type="submit" disabled><i class="bi bi-upload me-1"></i>Subir a la carpeta actual</button>
                    </form>
                    <div class="form-text mt-2">Máximo <?= $maxMb ?> MB por archivo. Tipos: <?= e(implode(', ', $allowed)) ?>.</div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php if (can('archivos.carpetas')): ?>
<div class="modal fade" id="folderModal" tabindex="-1" aria-labelledby="folderModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="folderForm" novalidate>
            <div class="modal-header">
                <h5 class="modal-title" id="folderModalTitle"><i class="bi bi-folder-plus me-1"></i>Nueva carpeta</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <label class="form-label" for="folderName">Nombre</label>
                <input type="text" class="form-control" id="folderName" name="name" maxlength="120" required autocomplete="off">
                <div class="form-text">Se creará dentro de <span class="text-mono" id="folderParent">/</span>.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Crear</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
<?php endif; ?>
