<?php

declare(strict_types=1);

namespace App\Services\Export;

use App\DTO\ReportExport;
use App\Exceptions\ServiceUnavailableException;
use App\Helpers\Logger;
use App\Helpers\SpreadsheetSanitizer;
use Dompdf\Dompdf;
use Dompdf\Options;
use Throwable;

final class PdfReportExporter implements ReportExporterInterface
{
    public function __construct(
        private readonly Logger $logger,
        private readonly ReportValueFormatter $formatter
    ) {
    }

    public function export(array $dataset): ReportExport
    {
        if (!class_exists(Dompdf::class) || !class_exists(Options::class)) {
            throw new ServiceUnavailableException(
                'Dompdf no está instalado. Ejecuta composer install y habilita ext-dom y ext-mbstring.'
            );
        }

        try {
            $options = new Options();
            $options->set('isRemoteEnabled', false);
            $options->set('isPhpEnabled', false);
            $options->set('defaultFont', 'DejaVu Sans');
            $dompdf = new Dompdf($options);
            $dompdf->loadHtml($this->html($dataset), 'UTF-8');
            $dompdf->setPaper('A4', 'landscape');
            $dompdf->render();
            $content = $dompdf->output();
            $filename = SpreadsheetSanitizer::filename((string) ($dataset['id'] ?? 'informe'))
                . '-' . date('Ymd-His') . '.pdf';

            return new ReportExport($content, $filename, 'application/pdf');
        } catch (ServiceUnavailableException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            $this->logger->error('No fue posible generar el informe PDF.', [
                'report' => $dataset['id'] ?? null,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);
            throw new ServiceUnavailableException('No fue posible generar el archivo PDF.', [
                'export' => 'pdf',
            ]);
        }
    }

    /** @param array<string,mixed> $dataset */
    private function html(array $dataset): string
    {
        $e = static fn (mixed $value): string => htmlspecialchars(
            (string) $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
        $columns = is_array($dataset['columns'] ?? null) ? $dataset['columns'] : [];
        $head = '';

        foreach ($columns as $column) {
            $head .= '<th>' . $e($column['label'] ?? '') . '</th>';
        }

        $body = '';

        foreach (($dataset['rows'] ?? []) as $item) {
            $body .= '<tr>';
            foreach ($columns as $column) {
                $key = (string) ($column['key'] ?? '');
                $type = (string) ($column['type'] ?? 'text');
                $value = is_array($item) ? ($item[$key] ?? null) : null;
                $class = $this->formatter->isNumeric($type) ? ' class="numeric"' : '';
                $body .= '<td' . $class . '>' . $e($this->formatter->display($value, $type)) . '</td>';
            }
            $body .= '</tr>';
        }

        if ($body === '') {
            $body = '<tr><td colspan="' . max(1, count($columns)) . '">Sin registros para los filtros aplicados.</td></tr>';
        }

        $filters = '';
        foreach (($dataset['filters_applied'] ?? []) as $filter) {
            $filters .= '<li>' . $e($filter) . '</li>';
        }

        $summary = '';
        foreach (($dataset['summary_definitions'] ?? []) as $definition) {
            $key = (string) ($definition['key'] ?? '');
            $type = (string) ($definition['type'] ?? 'text');
            $value = is_array($dataset['summary'] ?? null) ? ($dataset['summary'][$key] ?? null) : null;
            $summary .= '<div><strong>' . $e($definition['label'] ?? $key) . ':</strong> '
                . $e($this->formatter->display($value, $type)) . '</div>';
        }

        return '<!doctype html><html lang="es"><head><meta charset="utf-8"><style>'
            . '@page{margin:24px 26px 30px}body{font-family:"DejaVu Sans",sans-serif;color:#1f2937;font-size:8px}'
            . 'h1{font-size:17px;margin:0 0 4px;color:#1f4e78}.muted{color:#64748b}.meta{margin:8px 0 12px}'
            . '.meta ul{margin:3px 0 0;padding-left:18px}.summary{display:flex;gap:14px;flex-wrap:wrap;margin:10px 0}'
            . 'table{width:100%;border-collapse:collapse;table-layout:auto}th{background:#1f4e78;color:#fff;font-weight:bold}'
            . 'th,td{border:1px solid #cbd5e1;padding:4px;vertical-align:top;word-break:break-word}tr:nth-child(even) td{background:#f8fafc}'
            . '.numeric{text-align:right;white-space:nowrap}.footer{position:fixed;bottom:-18px;left:0;right:0;text-align:center;color:#64748b}'
            . '</style></head><body>'
            . '<h1>' . $e($dataset['title'] ?? 'Informe') . '</h1>'
            . '<div class="muted">' . $e($dataset['description'] ?? '') . '</div>'
            . '<div class="meta"><strong>Generado:</strong> ' . $e($dataset['generated_at'] ?? '')
            . ' · <strong>Registros:</strong> ' . $e($dataset['total'] ?? 0)
            . '<ul>' . $filters . '</ul></div>'
            . '<div class="summary">' . $summary . '</div>'
            . '<table><thead><tr>' . $head . '</tr></thead><tbody>' . $body . '</tbody></table>'
            . '<div class="footer">SIGIMO · Informe generado automáticamente</div>'
            . '</body></html>';
    }
}
