<?php
/** Plantilla HTML que Dompdf convierte a PDF. */
/** @var array $report */
/** @var string $subtitle */
/** @var callable $format */
$numeric = static fn (string $type) => in_array($type, ['number', 'money'], true);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 70px 28px 40px 28px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9px; color: #222; }
        header { position: fixed; top: -55px; left: 0; right: 0; height: 50px; border-bottom: 2px solid #1F4E79; }
        header .app { font-size: 10px; color: #1F4E79; font-weight: bold; }
        header h1 { font-size: 15px; margin: 2px 0 0; }
        header .sub { font-size: 8px; color: #666; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #1F4E79; color: #fff; padding: 5px 4px; font-size: 8.5px; text-align: left; }
        td { padding: 4px; border-bottom: 1px solid #ddd; }
        tr:nth-child(even) td { background: #f4f7fb; }
        .num { text-align: right; white-space: nowrap; }
        tfoot td { font-weight: bold; border-top: 2px solid #1F4E79; background: #e9eef5 !important; }
        .empty { text-align: center; padding: 20px; color: #888; }
    </style>
</head>
<body>
<header>
    <div class="app"><?= e(config('app.name')) ?></div>
    <h1><?= e($report['title']) ?></h1>
    <div class="sub"><?= e($subtitle) ?></div>
</header>

<table>
    <thead>
    <tr>
        <?php foreach ($report['columns'] as [$label, $type]): ?>
            <th class="<?= $numeric($type) ? 'num' : '' ?>"><?= e($label) ?></th>
        <?php endforeach; ?>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($report['rows'] as $row): ?>
        <tr>
            <?php foreach ($report['columns'] as $key => [$label, $type]): ?>
                <td class="<?= $numeric($type) ? 'num' : '' ?>">
                    <?= e(($type === 'money' && is_numeric($row[$key] ?? null) ? '$' : '') . $format($row[$key] ?? '', $type)) ?>
                </td>
            <?php endforeach; ?>
        </tr>
    <?php endforeach; ?>
    <?php if (!$report['rows']): ?>
        <tr><td class="empty" colspan="<?= count($report['columns']) ?>">Sin resultados con los filtros seleccionados.</td></tr>
    <?php endif; ?>
    </tbody>
    <?php if (!empty($report['totals']) && $report['rows']): ?>
    <tfoot>
    <tr>
        <?php $i = 0; foreach ($report['columns'] as $key => [$label, $type]): ?>
            <?php $v = $report['totals'][$key] ?? ($i === 0 ? 'TOTAL' : ''); ?>
            <td class="<?= $numeric($type) ? 'num' : '' ?>"><?= e(is_numeric($v) && !is_string($v) ? (($type === 'money' ? '$' : '') . $format($v, $type)) : $v) ?></td>
        <?php $i++; endforeach; ?>
    </tr>
    </tfoot>
    <?php endif; ?>
</table>
</body>
</html>
