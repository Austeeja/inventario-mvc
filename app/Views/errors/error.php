<?php
/** Plantilla común de error. @var int $status @var string $message @var string $icon @var string $heading */
?>
<div class="text-center py-5">
    <div class="display-1 fw-bold text-body-tertiary"><?= (int) $status ?></div>
    <h2 class="h4"><i class="bi bi-<?= e($icon) ?> me-1"></i><?= e($heading) ?></h2>
    <p class="text-body-secondary"><?= e($message) ?></p>
    <a href="<?= url('/') ?>" class="btn btn-primary"><i class="bi bi-house me-1"></i>Ir al inicio</a>
    <button class="btn btn-outline-secondary" onclick="history.back()">Regresar</button>
</div>
