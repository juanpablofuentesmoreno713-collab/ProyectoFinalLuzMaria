<?php

declare(strict_types=1);

namespace App\Services\Export;

use App\Core\Config;
use App\DTO\ReportExport;
use App\Exceptions\ServiceUnavailableException;
use App\Helpers\Logger;
use App\Helpers\SpreadsheetSanitizer;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

final class ExcelReportExporter implements ReportExporterInterface
{
    public function __construct(
        private readonly Config $config,
        private readonly Logger $logger,
        private readonly ReportValueFormatter $formatter
    ) {
    }

    public function export(array $dataset): ReportExport
    {
        if (!class_exists(Spreadsheet::class) || !class_exists(Xlsx::class)) {
            throw new ServiceUnavailableException(
                'PhpSpreadsheet no está instalado. Ejecuta composer install y habilita las extensiones requeridas.'
            );
        }

        $spreadsheet = null;
        $temporary = null;

        try {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Informe');
            $columns = is_array($dataset['columns'] ?? null) ? $dataset['columns'] : [];
            $lastColumn = Coordinate::stringFromColumnIndex(max(1, count($columns)));
            $sheet->mergeCells("A1:{$lastColumn}1");
            $sheet->setCellValueExplicit('A1', (string) ($dataset['title'] ?? 'Informe'), DataType::TYPE_STRING);
            $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray([
                'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E78']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $row = 2;
            $metadata = [
                ['Generado', (string) ($dataset['generated_at'] ?? '')],
                ['Registros', (string) ($dataset['total'] ?? 0)],
            ];

            foreach (($dataset['filters_applied'] ?? []) as $filter) {
                $metadata[] = ['Filtro', (string) $filter];
            }

            foreach ($metadata as [$label, $value]) {
                $sheet->setCellValueExplicit("A{$row}", $label, DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("B{$row}", SpreadsheetSanitizer::text($value), DataType::TYPE_STRING);
                $sheet->getStyle("A{$row}")->getFont()->setBold(true);
                $row++;
            }

            $row++;
            $headerRow = $row;

            foreach ($columns as $index => $column) {
                $coordinate = Coordinate::stringFromColumnIndex($index + 1) . $row;
                $sheet->setCellValueExplicit(
                    $coordinate,
                    SpreadsheetSanitizer::text($column['label'] ?? ''),
                    DataType::TYPE_STRING
                );
            }

            $sheet->getStyle("A{$headerRow}:{$lastColumn}{$headerRow}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4472C4']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D9E2F3']]],
            ]);
            $row++;
            $firstDataRow = $row;

            foreach (($dataset['rows'] ?? []) as $item) {
                foreach ($columns as $index => $column) {
                    $coordinate = Coordinate::stringFromColumnIndex($index + 1) . $row;
                    $key = (string) ($column['key'] ?? '');
                    $type = (string) ($column['type'] ?? 'text');
                    $value = is_array($item) ? ($item[$key] ?? null) : null;

                    if ($this->formatter->isNumeric($type) && is_numeric($value)) {
                        $sheet->setCellValue($coordinate, (float) $value);
                        $format = match ($type) {
                            'integer' => '#,##0',
                            'currency' => '$#,##0.00',
                            default => '#,##0.000;[Red]-#,##0.000',
                        };
                        $sheet->getStyle($coordinate)->getNumberFormat()->setFormatCode($format);
                    } else {
                        $sheet->setCellValueExplicit(
                            $coordinate,
                            SpreadsheetSanitizer::text($this->formatter->display($value, $type)),
                            DataType::TYPE_STRING
                        );
                    }
                }
                $row++;
            }

            $lastDataRow = max($headerRow, $row - 1);
            $sheet->setAutoFilter("A{$headerRow}:{$lastColumn}{$lastDataRow}");
            $sheet->freezePane('A' . ($headerRow + 1));
            $sheet->getStyle("A{$headerRow}:{$lastColumn}{$lastDataRow}")->getBorders()
                ->getAllBorders()->setBorderStyle(Border::BORDER_HAIR);
            $sheet->getStyle("A{$firstDataRow}:{$lastColumn}{$lastDataRow}")->getAlignment()
                ->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);
            $row += 2;
            $sheet->setCellValueExplicit("A{$row}", 'RESUMEN', DataType::TYPE_STRING);
            $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(12);
            $row++;

            foreach (($dataset['summary_definitions'] ?? []) as $definition) {
                $key = (string) ($definition['key'] ?? '');
                $type = (string) ($definition['type'] ?? 'text');
                $value = is_array($dataset['summary'] ?? null) ? ($dataset['summary'][$key] ?? null) : null;
                $sheet->setCellValueExplicit("A{$row}", (string) ($definition['label'] ?? $key), DataType::TYPE_STRING);
                $sheet->getStyle("A{$row}")->getFont()->setBold(true);

                if ($this->formatter->isNumeric($type) && is_numeric($value)) {
                    $sheet->setCellValue("B{$row}", (float) $value);
                    $sheet->getStyle("B{$row}")->getNumberFormat()->setFormatCode(match ($type) {
                        'integer' => '#,##0',
                        'currency' => '$#,##0.00',
                        default => '#,##0.000;[Red]-#,##0.000',
                    });
                } else {
                    $sheet->setCellValueExplicit("B{$row}", $this->formatter->display($value, $type), DataType::TYPE_STRING);
                }
                $row++;
            }

            foreach (range(1, max(1, count($columns))) as $index) {
                $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($index))->setAutoSize(true);
            }

            $sheet->getPageSetup()->setOrientation('landscape');
            $sheet->getPageSetup()->setFitToWidth(1)->setFitToHeight(0);
            $directory = $this->directory();
            $temporary = tempnam($directory, 'sigimo-xlsx-');

            if ($temporary === false) {
                throw new \RuntimeException('No fue posible crear el archivo XLSX temporal.');
            }

            (new Xlsx($spreadsheet))->save($temporary);
            $content = file_get_contents($temporary);

            if ($content === false) {
                throw new \RuntimeException('No fue posible leer el archivo XLSX generado.');
            }

            $filename = SpreadsheetSanitizer::filename((string) ($dataset['id'] ?? 'informe'))
                . '-' . date('Ymd-His') . '.xlsx';

            return new ReportExport(
                $content,
                $filename,
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            );
        } catch (ServiceUnavailableException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            $this->logger->error('No fue posible generar el informe XLSX.', [
                'report' => $dataset['id'] ?? null,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);
            throw new ServiceUnavailableException('No fue posible generar el archivo Excel.', [
                'export' => 'xlsx',
            ]);
        } finally {
            if (is_string($temporary) && is_file($temporary)) {
                @unlink($temporary);
            }
            if ($spreadsheet instanceof Spreadsheet) {
                $spreadsheet->disconnectWorksheets();
            }
        }
    }

    private function directory(): string
    {
        $directory = (string) $this->config->get('reports.export_directory', 'storage/exports');

        if (!str_starts_with($directory, '/') && preg_match('/^[A-Za-z]:[\\\\\/]/', $directory) !== 1) {
            $directory = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $directory);
        }

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('No fue posible crear el directorio temporal de exportaciones.');
        }

        if (!is_writable($directory)) {
            throw new \RuntimeException('El directorio temporal de exportaciones no tiene permisos de escritura.');
        }

        return $directory;
    }
}
