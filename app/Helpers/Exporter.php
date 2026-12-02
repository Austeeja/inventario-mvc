<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Core\Response;
use App\Core\View;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Exporta un informe tabular a CSV, Excel (.xlsx) o PDF.
 *
 * Estructura del informe:
 *   title, subtitle, filters (texto => valor), columns [key => [label, type]], rows, totals
 *   type: text | number | money | date
 */
final class Exporter
{
    public static function download(array $report, string $format): never
    {
        $filename = self::slug($report['title']) . '_' . date('Ymd_His');
        match ($format) {
            'csv'   => self::csv($report, $filename . '.csv'),
            'excel', 'xlsx' => self::excel($report, $filename . '.xlsx'),
            'pdf'   => self::pdf($report, $filename . '.pdf'),
            default => throw new \InvalidArgumentException('Formato no soportado.'),
        };
    }

    public static function csv(array $report, string $filename): never
    {
        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF"); // BOM: Excel reconoce acentos en UTF-8
        $headers = array_map(static fn ($c) => $c[0], $report['columns']);
        fputcsv($out, $headers, ',', '"', '\\');
        foreach ($report['rows'] as $row) {
            $line = [];
            foreach ($report['columns'] as $key => [$label, $type]) {
                $line[] = self::plain($row[$key] ?? '', $type);
            }
            fputcsv($out, $line, ',', '"', '\\');
        }
        if (!empty($report['totals'])) {
            $line = [];
            foreach (array_keys($report['columns']) as $i => $key) {
                $line[] = $report['totals'][$key] ?? ($i === 0 ? 'TOTAL' : '');
            }
            fputcsv($out, $line, ',', '"', '\\');
        }
        rewind($out);
        $content = (string) stream_get_contents($out);
        fclose($out);
        Response::download($content, $filename, 'text/csv; charset=utf-8');
    }

    public static function excel(array $report, string $filename): never
    {
        $book = new Spreadsheet();
        $book->getProperties()->setCreator((string) config('app.name'))->setTitle($report['title']);
        $sheet = $book->getActiveSheet();
        $sheet->setTitle(mb_substr(preg_replace('/[\\\\\/?*\[\]:]/', '', $report['title']) ?: 'Reporte', 0, 31));

        $columns = $report['columns'];
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($columns));

        // Encabezado del documento.
        $sheet->setCellValue('A1', $report['title']);
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->setCellValue('A2', self::subtitle($report));
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->getStyle('A2')->getFont()->setItalic(true)->getColor()->setRGB('555555');

        // Encabezados de columna.
        $rowNum = 4;
        $c = 1;
        foreach ($columns as [$label]) {
            $sheet->setCellValue([$c++, $rowNum], $label);
        }
        $headerRange = "A{$rowNum}:{$lastCol}{$rowNum}";
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E79']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // Datos.
        foreach ($report['rows'] as $row) {
            $rowNum++;
            $c = 1;
            foreach ($columns as $key => [$label, $type]) {
                $value = $row[$key] ?? '';
                if (in_array($type, ['number', 'money'], true) && is_numeric($value)) {
                    $sheet->setCellValue([$c, $rowNum], (float) $value);
                    $sheet->getStyle([$c, $rowNum])->getNumberFormat()->setFormatCode($type === 'money' ? '"$"#,##0.00' : '#,##0.##');
                } else {
                    $sheet->setCellValueExplicit([$c, $rowNum], self::plain($value, $type), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                }
                $c++;
            }
        }

        // Totales.
        if (!empty($report['totals'])) {
            $rowNum++;
            $c = 1;
            foreach ($columns as $key => [$label, $type]) {
                $value = $report['totals'][$key] ?? ($c === 1 ? 'TOTAL' : '');
                $sheet->setCellValue([$c, $rowNum], is_numeric($value) ? (float) $value : $value);
                if (is_numeric($value)) {
                    $sheet->getStyle([$c, $rowNum])->getNumberFormat()->setFormatCode($type === 'money' ? '"$"#,##0.00' : '#,##0.##');
                }
                $c++;
            }
            $sheet->getStyle("A{$rowNum}:{$lastCol}{$rowNum}")->getFont()->setBold(true);
        }

        $sheet->getStyle("A4:{$lastCol}{$rowNum}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('BBBBBB');
        foreach (range(1, count($columns)) as $i) {
            $sheet->getColumnDimensionByColumn($i)->setAutoSize(true);
        }
        $sheet->freezePane('A5');
        $sheet->setAutoFilter("A4:{$lastCol}" . max(4, $rowNum - (empty($report['totals']) ? 0 : 1)));

        $tmp = tempnam(sys_get_temp_dir(), 'xlsx_');
        (new Xlsx($book))->save($tmp);
        $book->disconnectWorksheets();
        Response::file($tmp, $filename, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', true);
    }

    public static function pdf(array $report, string $filename): never
    {
        $html = View::render('reports/pdf', [
            'report'   => $report,
            'subtitle' => self::subtitle($report),
            'format'   => [self::class, 'plain'],
        ], null);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->setChroot(base_path('public'));
        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('letter', count($report['columns']) > 6 ? 'landscape' : 'portrait');
        $pdf->render();
        $canvas = $pdf->getCanvas();
        $canvas->page_text($canvas->get_width() - 110, $canvas->get_height() - 24, 'Página {PAGE_NUM} de {PAGE_COUNT}', null, 8, [0.4, 0.4, 0.4]);
        Response::download((string) $pdf->output(), $filename, 'application/pdf');
    }

    /** Texto legible de un valor según su tipo. */
    public static function plain(mixed $value, string $type = 'text'): string
    {
        return match ($type) {
            'money'  => is_numeric($value) ? number_format((float) $value, 2, '.', ',') : (string) $value,
            'number' => is_numeric($value) ? format_qty($value) : (string) $value,
            'date'   => format_date(is_string($value) ? $value : null),
            default  => (string) $value,
        };
    }

    private static function subtitle(array $report): string
    {
        $parts = ['Generado: ' . date('d/m/Y H:i')];
        if ($user = auth_user()) {
            $parts[] = 'Por: ' . $user->name;
        }
        foreach ($report['filters'] ?? [] as $label => $value) {
            if ($value !== null && $value !== '') {
                $parts[] = "{$label}: {$value}";
            }
        }
        return implode('  |  ', $parts);
    }

    private static function slug(string $text): string
    {
        $text = strtr($text, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
            'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N']);
        return trim((string) preg_replace('/[^a-z0-9]+/i', '_', strtolower($text)), '_') ?: 'reporte';
    }
}
