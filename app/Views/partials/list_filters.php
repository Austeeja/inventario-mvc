<?php
/**
 * Búsqueda + registros por página (preferencia guardada en la cookie per_page).
 * @var string $placeholder
 * @var string $extra  campos de filtro adicionales (HTML)
 */
$perPage = (int) App\Helpers\Cookie::get('per_page', config('app.per_page', 10));
?>
<div class="input-group" style="max-width: 320px">
    <span class="input-group-text"><i class="bi bi-search"></i></span>
    <input type="search" class="form-control" name="q" placeholder="<?= e($placeholder ?? 'Buscar…') ?>" aria-label="Buscar">
</div>
<?= $extra ?? '' ?>
<select name="per_page" class="form-select w-auto" aria-label="Registros por página" title="Registros por página">
    <?php foreach ([5, 10, 25, 50, 100] as $n): ?>
        <option value="<?= $n ?>" <?= $n === $perPage ? 'selected' : '' ?>><?= $n ?> / pág.</option>
    <?php endforeach; ?>
</select>
