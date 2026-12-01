<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Request;
use App\DTO\ReportExport;
use App\Exceptions\ValidationException;
use App\Services\Export\CsvReportExporter;
use App\Services\Export\ExcelReportExporter;
use App\Services\Export\PdfReportExporter;

final class ReportExportService
{
    public function __construct(
        private readonly ReportService $reportService,
        private readonly CsvReportExporter $csvExporter,
        private readonly ExcelReportExporter $excelExporter,
        private readonly PdfReportExporter $pdfExporter,
        private readonly AuditService $auditService
    ) {
    }

    /** @param array<string,mixed> $filters */
    public function export(
        string $report,
        string $format,
        array $filters,
        int $actorId,
        Request $request
    ): ReportExport {
        $format = strtolower(trim($format));

        if (!in_array($format, ['csv', 'xlsx', 'pdf'], true)) {
            throw new ValidationException(['format' => ['El formato debe ser csv, xlsx o pdf.']]);
        }

        $dataset = $this->reportService->exportDataset($report, $filters);
        $export = match ($format) {
            'csv' => $this->csvExporter->export($dataset),
            'xlsx' => $this->excelExporter->export($dataset),
            'pdf' => $this->pdfExporter->export($dataset),
        };

        $this->auditService->record(
            $actorId,
            'reportes',
            'exportar',
            'informe',
            $report,
            "Se exportó el informe {$report} en formato {$format}.",
            [
                'report' => $report,
                'format' => $format,
                'rows' => $dataset['total'] ?? 0,
                'filters' => $dataset['filters'] ?? [],
                'filename' => $export->filename,
            ],
            $request
        );

        return $export;
    }
}
